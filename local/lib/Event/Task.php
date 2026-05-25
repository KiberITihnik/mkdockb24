<?php

namespace Lib\Event;

use Bitrix\Main\Loader;
use Bitrix\Pull\Event as PullEvent;
use Lib\Handler;
use Bitrix\Main\Mail\Event;
use Local\Integrations\Tools;
use Bitrix\Tasks\Internals\TaskTable;

class Task
{
    const tag = 'ЗНИ';
    protected const groupsName = 'ЛК ЮЛ';
    protected const autoResponce = 'autoanswer';
    protected const sourceInternet = 'Интернет-приёмная';
    private static $svViber;

    public static function OnTaskUpdateHandler($taskId, $arFields, $arTaskCopy)
    {
        if (isset($arFields["DEADLINE"])
            && $arFields['DEADLINE'] != $arTaskCopy['DEADLINE']
            && in_array(self::tag, $arTaskCopy['TAGS'])
            && $arTaskCopy['UF_CRM_TASK']
            && !isset($arFields['OLD'])) {
            \Bitrix\Main\UI\Extension::load("ui.forms");

            self::showModalWindow($taskId, $arFields["DEADLINE"], $arTaskCopy['DEADLINE'], $arTaskCopy['UF_CRM_TASK']);
        }
    }

    /**
     * Всплывающее окно комментария при смене срока авто задачи
     * @param int $idTask
     * @param string $deadline
     * @param string $deadlineOld
     * @param array $ufTaskCrm
     * @throws \Bitrix\Main\LoaderException
     */
    private static function showModalWindow(int $idTask, string $deadline, string $deadlineOld, array $ufTaskCrm): void
    {
        Loader::includeModule('pull');
        $userID = \Bitrix\Main\Engine\CurrentUser::get()->getId();
        $result = PullEvent::add($userID, [
            'module_id' => 'tasks',
            'command' => 'editDeadlineTaskModalComment',
            'params' => ['deadline' => $deadline, 'task' => $idTask, 'deadlineOld' => $deadlineOld, 'ufTaskCrm' => $ufTaskCrm],
        ]);
    }

    public static function userCustomAccessTask($id, &$arFields)
    {
        if (Loader::IncludeModule('tasks')) {
            $task = TaskTable::getById($id)->Fetch();

            if (!\Bitrix\Main\Engine\CurrentUser::get()->isAdmin()) {
                if (isset($arFields['CLOSED_BY'])) {
                    if ($task['CREATED_BY'] == $arFields['CLOSED_BY']) {

                    } elseif ($task['RESPONSIBLE_ID'] != $arFields['CLOSED_BY'] && $arFields['STATUS'] == '5' && $task['RESPONSIBLE_ID'] == 3073) {
                        global $APPLICATION;
                        $APPLICATION->ThrowException('Вы не можете закрыть задачу другого человека!');
                        $arFields['RESULT_MESSAGE'] = 'Вы не можете закрыть задачу другого человека!';
                        return false;
                    }
                }
            }
        }
        return true;
    }

    public static function OnTaskUpdate(&$arFields): void
    {
        try {
            if (!\Bitrix\Main\Loader::includeModule('tasks')) {
                return;
            }
        } catch (\Bitrix\Main\LoaderException) {
            return;
        }
        try {
            $task = \Bitrix\Tasks\TaskTable::getList(['filter' => ['ID' => $arFields], 'select' => ['UF_CRM_TASK', 'STATUS']])->fetch();
        } catch (\Bitrix\Main\ObjectPropertyException|\Bitrix\Main\ArgumentException|\Bitrix\Main\SystemException) {
            return;
        }
        if (!empty($task['UF_CRM_TASK']) && $task['STATUS'] === '5') {
            try {
                if (!\Bitrix\Main\Loader::includeModule('crm')) {
                    return;
                }
            } catch (\Bitrix\Main\LoaderException) {
                return;
            }
            $dealFactory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
            if (empty($dealFactory)) {
                return;
            }
            foreach ($task['UF_CRM_TASK'] as $entityId) {
                if (str_starts_with($entityId, 'D_')) {
                    $dealItem = $dealFactory->getItem(str_replace('D_', '', $entityId));
                    if (empty($dealItem)) {
                        continue;
                    }
                    try {
                        $dealItem->set('UF_CRM_1615483913161', (new \Bitrix\Main\Type\DateTime()));
                    } catch (\Bitrix\Main\ArgumentException) {
                        return;
                    }
                    $dealFactory->getUpdateOperation($dealItem)
                        ->disableCheckAccess()
                        ->disableBizProc()
                        ->disableCheckFields()
                        ->launch();
                }
            }
        }
    }

    /**
     * Нужен для Бэкофиса, проставляет дату создания задачи в обращении
     * в поле UF_CRM_1616697860109
     * Идет в стандартные отчеты и выводится в списке обращений
     * @param $arFields
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function onTaskAddNew(&$arFields)
    {
        // Не читаем БД здесь! Просто регистрируем агент на проверку через 2 секунды.
        \CAgent::AddAgent(
            "Lib\Agent\TaskController::updateDealFieldAgent($arFields);",
            "", "N", 0, "", "Y",
            \Bitrix\Main\Type\DateTime::createFromTimestamp(time() + 2)
        );

        self::OnTaskAddResponsible($arFields);
    }

    /**
     * Для ЗНИ 825855 (Denis Volodko <ues@wm76.ru>)
     * @param $arFields
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function OnTaskAddResponsible($arFields)
    {
        \Bitrix\Main\Loader::includeModule('tasks');
        $fields = \Bitrix\Tasks\Internals\TaskTable::getById($arFields)->fetch();
        //  baclog($task, 'OnTaskAddResponsible');
        file_put_contents($_SERVER["DOCUMENT_ROOT"] . '/local/send-massenger-nodocs/param/responsible_' . $fields['ID'] . '.ini', $fields['RESPONSIBLE_ID']);
        chmod($_SERVER["DOCUMENT_ROOT"] . '/local/send-massenger-nodocs/param/responsible_' . $fields['ID'] . '.ini', 0777);

    }

    public static function OnTaskUpdateVariantOtveta($taskId, $arFields, $arTaskCopy)
    {
        if (isset($arFields['STATUS']) && isset($arFields['CLOSED_BY']) &&
            !empty($arTaskCopy['UF_CRM_TASK']) &&
            ($arTaskCopy['PARENT_ID'] == 0 || empty($arTaskCopy['PARENT_ID'])) &&
            $arFields['STATUS'] == \CTasks::STATE_COMPLETED &&
            empty($arTaskCopy['UF_VARIANT_OTVETA']))
        {
            $dealId = Handler::getDealUfCrmTask($arTaskCopy['UF_CRM_TASK']);

            if($dealId > 0){
                Loader::includeModule('crm');
                $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
                $deal = $factory->getItem($dealId);
                if($deal->getCategoryId() == 0){
                    $element = \Bitrix\Iblock\ElementTable::getList([
                        'select' => ['ID', 'NAME'],
                        'filter' => ['ID' => $deal->getUfCrmGroupTheme()],
                        'cache' => [
                            'ttl' => 36000,
                        ],
                    ])->fetch();
                    if($element['NAME'] !== self::groupsName){
                        Loader::includeModule('pull');

                        $enum = new \CUserFieldEnum();
                        $enumRes = $enum->GetList([], ['USER_FIELD_NAME' => 'UF_VARIANT_OTVETA']);

                        $listSelect = [];
                        while ($enumEl = $enumRes->Fetch()) {
                            $listSelect[$enumEl['ID']] = $enumEl['VALUE'];
                        }

                        PullEvent::add($arFields['CLOSED_BY'], [
                            'module_id' => 'tasks',
                            'command' => 'closeTaskModalVarianOtveta',
                            'params' => ['task' => $arTaskCopy['ID'], 'listSelect' => $listSelect],
                        ]);
                    }
                }
            }
        }

        //Изменение поле Способ ответа в Обращении
        if (!empty($arTaskCopy['UF_CRM_TASK']) &&
            ($arTaskCopy['PARENT_ID'] == 0 || empty($arTaskCopy['PARENT_ID'])) &&
            !empty($arFields['UF_VARIANT_OTVETA']))
        {
            $enum = new \CUserFieldEnum();
            $enumRes = $enum->GetList([], ['ID' => $arFields['UF_VARIANT_OTVETA'], 'USER_FIELD_NAME' => 'UF_VARIANT_OTVETA']);
            if($enumEl = $enumRes->Fetch()){
                $dealId = Handler::getDealUfCrmTask($arTaskCopy['UF_CRM_TASK']);
                Loader::includeModule('crm');
                $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
                $deal = $factory->getItem($dealId);
                $deal->set('UF_RESPONSE_METHOD', $enumEl['VALUE']);
                $operation = $factory->getUpdateOperation($deal);
                $operation->disableCheckAccess();
                $operation->launch();

                //Проверяем, является ли Способ ответа Автоответ.
                if($enumEl['XML_ID'] == self::autoResponce){
                    $messageAuto = Handler::getMessageAuto($arTaskCopy['ID'], $arTaskCopy['FORUM_TOPIC_ID']);
                    if($messageAuto){
                        $flatStatuses = \CCrmStatus::GetStatusList('SOURCE');

                        if(array_search(self::sourceInternet, $flatStatuses) == $deal->getSourceId()){
                            $email = $deal->getUfCrm_1635254420();
                        }else{
                            $email = $deal->getUfCrm_1616747432915();
                        }
                        $phone = $deal->getUfCrm_1616509023760();
                        if($email && check_email($email)){
                            Event::send(array(
                                "EVENT_NAME" => "ANSWERING_MACHINE",
                                "LID" => 's1',
                                "C_FIELDS" => array(
                                    "USER_MAIL" => $email,
                                    "MESSAGE" => $messageAuto,
                                    'ID' => $dealId,
                                    'TASK_ID' => $arTaskCopy['ID'],
                                    'PHONE' => $deal->getUfCrm_1616509023760()
                                ),
                            ));
                        }/*else{
                            if($phone){
                                self::$svViber = new Tools\Messengers\ViberService();
                                $start = self::$svViber->sendOneViberMessage($phone, str_replace('#MESSAGE#', $messageAuto, Handler::messageViber));
                                Handler::checkStatusViber($start['items'][0]['uuid'], $arTaskCopy['ID'], self::$svViber);
                            }
                        }*/
                    }

                }
            }

        }
    }

}
