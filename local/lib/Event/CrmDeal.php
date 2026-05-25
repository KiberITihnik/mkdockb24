<?php
namespace Lib\Event;
use Bitrix\Crm\Service\Container;
use Bitrix\Iblock\Iblock;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectException;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Loader;
use Exception;
use Lib\Handler;
use Local\Integrations\Tools\HighloadBlock;
use \Bitrix\Crm\DealTable;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\SystemException;
use Local\Integrations\Tools\Loggers\LogToFile;
use Local\Integrations\Tools\Users\UserService;
use Local\Integrations\LKUL2;
use Local\Tools\Logger;

class CrmDeal
{
    const listEndStage = ['C1:WON', 'C1:LOSE', 'C1:APOLOGY'];
    const CHECKLIST_TASK = 'Cheklistautotask';
    const UF_DATA_PLAN_FINISH = 'UF_DATA_PLAN_FINISH';
    const UF_DATA_PLAN = 'UF_DATA_PLAN';
    const INITIATOR_ZNI = 'UF_CRM_1614328010';
    const ASSIGNED_ZNI = 'ASSIGNED_BY_ID';
    const NAME_ZNI = 'UF_CRM_1613722228802';
    const MESSAGE_DATE_PLAN_FINISH = 'Автоматический перерасчет даты';
    const url_file = "/home/bitrix/www/local/log/logDeal.log";


    public static function OnAfterCrmDealUpdateHandler(&$arFields)
    {  // \Bitrix\Main\Diag\Debug::writeToFile("Событие nAfterCrmDealUpdateHandler сработало", "", "events_log.txt");

        $logger = self::getLogger("CrmDeal.log");
        //$logger->logData('функция OnAfterCrmDealUpdateHandler', [], true);
       // file_put_contents('/home/bitrix/www/local/log/logDealEventFields.log', print_r($arFields, true), FILE_APPEND );

        try {
            Loader::includeModule('crm');
        } catch (LoaderException $e) {
            $logger->logData($e->getMessage());
            return;
        }

        if (!isset($arFields['CATEGORY_ID'])) {
            try {
                $dealData = DealTable::getRow([
                    'filter' => [
                        '=ID' => $arFields['ID']
                    ],
                    'select' => ['CATEGORY_ID']
                ]);
            } catch (ObjectPropertyException|SystemException|ArgumentException $e) {
                $logger->logData($e->getMessage());
                return;
            }
            $categoryId = !empty($dealData['CATEGORY_ID']) ? $dealData['CATEGORY_ID'] : null;
        } else {
            $categoryId = $arFields['CATEGORY_ID'];
        }

        if ($categoryId != 1) return;

        if (!empty($arFields['STAGE_ID']) && str_contains($arFields['STAGE_ID'], 'C1') && /*!empty($GLOBALS['OLD_DEAL_DATA']['STAGE_ID']) &&*/ $GLOBALS['OLD_DEAL_DATA']['STAGE_ID'] !== $arFields['STAGE_ID']) {
            try {
                Loader::includeModule('iblock');
            } catch (LoaderException $e) {
                $logger->logData($e->getMessage());
                return;
            }
            if($arFields['STAGE_ID'] == 'C1:3' && $arFields['UF_CRM_1639476509195'] == 581)
                return;

            try {
                $elements = Iblock::wakeUp(88)->getEntityDataClass()::getList([
                    'order' => ['ID' => 'DESC'],
                    'select' => ['ID'],
                    'filter' => ['ID_ZNI.VALUE' => $arFields['ID']],
                    'limit' => 1
                ])->fetchAll();
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $logger->logData($e->getMessage());
            }
            $currentDate = (new DateTime())->format(\Bitrix\Main\Type\Date::getFormat());
            $firstElement = array_shift($elements);
            if($firstElement){
                \CIBlockElement::SetPropertyValuesEx($firstElement['ID'], false, array('FAKTICHESKAYA_DATA_ZAVERSHENIYA' => $currentDate));
            }

            $dealList = [];
            try {
                $listPlanDays = Handler::getListPlan();
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции Handler::getListPlan(): ', [$e->getMessage()], true);
                return;
            }
            // получаем инфу, требуется ли создать задачу
            $needAddTask = Handler::getListParamsTask($arFields['STAGE_ID'], $arFields['ID']);
           // file_put_contents('/home/bitrix/www/local/log/logNeedAddTask.log', print_r($needAddTask, true), FILE_APPEND );
            if($needAddTask['STATUS']){
                $dealList = Handler::needPlayDay($arFields['ID'], $needAddTask['PROP_DAY'], (int)$listPlanDays[$arFields['STAGE_ID']]);
                $listPlanDays[$arFields['STAGE_ID']] = (int)$dealList['day'];
                $needAddTask['NAME'] = str_replace('#NAME#', $dealList['name'], $needAddTask['NAME']);
            }
            $el = new \CIBlockElement;
            try {
                $flatStatuses = \CCrmStatus::GetStatus(STAGE_DEAL);
            } catch (ObjectPropertyException|SystemException|ArgumentException $e) {
                $logger->logData($e->getMessage());
                return;
            }

            $planovayaData = Handler::addInDateBusinessDays($currentDate, ($listPlanDays[$arFields['STAGE_ID']] ? (int)$listPlanDays[$arFields['STAGE_ID']] : 3));
            $oldDealData = $GLOBALS['OLD_DEAL_DATA'];
            $oldDatePlanFinish = $oldDealData[self::UF_DATA_PLAN_FINISH];

            $PROP = [
                'STADIYA_ZNI' => $flatStatuses[$arFields['STAGE_ID']]['NAME'],
                'NACHALO_STADII' => $currentDate,
                'PLANOVAYA_DATA_ZAVERSHENIYA' => $planovayaData,
                'PROGNOZ' => $planovayaData, //Проверить какая стадия, то и такая будет дата
                'ID_ZNI' => $arFields['ID'],
                'ID_STAGE_SISTEMNYY' => $arFields['STAGE_ID'],
                'UF_DATA_PLAN_FINISH' => $oldDatePlanFinish,
            ];
            if(in_array($arFields['STAGE_ID'], self::listEndStage)){
                $PROP['FAKTICHESKAYA_DATA_ZAVERSHENIYA'] = $currentDate;
            }
            try {
                $arLoadProductArray = [
                    "IBLOCK_ID" => \Bitrix\Iblock\IblockTable::getList(['filter' => ['CODE' => IBLOCK_CODE_LIST_ZNI]])->Fetch()["ID"],
                    "PROPERTY_VALUES" => $PROP,
                    "NAME" => $flatStatuses[$arFields['STAGE_ID']]['NAME'],
                    "ACTIVE" => "Y",
                ];
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $logger->logData($e->getMessage());
                return;
            }

            try {
                $logger->logData('новая дата $planovayaData: ', [$planovayaData], true);

                Handler::setDateFieldDeal($arFields['ID'], $planovayaData, self::UF_DATA_PLAN);
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции Handler::setDateFieldDeal(): ', [$e->getMessage()], true);
                return;
            }

            //$el->Add($arLoadProductArray);
            $el->Add($arLoadProductArray,false, false, false);
            // Второй параметр — bSearch (индексация), ставим false.

            try {
                $taskDeadLine = new DateTime($planovayaData);
            } catch (ObjectException $e) {
                $logger->logData($e->getMessage());
                return;
            }
            $taskDeadLine->add('+17 hours')->format('d.m.Y H:i');
            $checklistTaskArr = [];
            try {
                $hlbHelper = new HighloadBlock\HighloadBlockHelper(self::CHECKLIST_TASK);
                $params = [
                    'filter' => ['=UF_XML_ID' => $needAddTask['GUIDE']],
                    'select' => ['*'],
                    'order' =>  ['UF_SORT' => 'ASC']
                ];
                $checklistTaskArr = $hlbHelper->getList($params);
            } catch (Exception $e) {
                $logger->logData('Ошибка в функции HighloadBlock\HighloadBlockHelper: ', [$e->getMessage()], true);
                return;
            }


            if($needAddTask['STATUS']){
                // 1. Формируем ключ (сделка + стадия)
                $externalId = "DEAL_" . $arFields['ID'] . "_STAGE_" . $arFields['STAGE_ID'];

                // 2. Ищем задачу, созданную ПОСЛЕДНИЕ 5-10 минут (защита от мульти-хитов)
                // Либо ищем просто активную (не завершенную) задачу
               // $checkTime = (new \Bitrix\Main\Type\DateTime())->add("-5 minutes");

                $existingTask = \Bitrix\Tasks\TaskTable::getList([
                    'select' => ['ID'],
                    'filter' => [
                        '=XML_ID' => $externalId,
                        //'>DATE_CREATE' => $checkTime, // Ищем только свежую, созданную в этом "потоке"
                        '!=STATUS' => 6 // Не удалена
                    ],
                    'limit' => 1
                ])->fetch();

                if (!$existingTask) {
                    // Дополнительная защита: статический флаг (внутри одного PHP-процесса)
                    static $processed = [];
                    if (!isset($processed[$externalId])) {

                        $needAddTask['DEADLINE'] = $taskDeadLine;
                        $needAddTask['ID_USER'] = $dealList['user'];
                        $needAddTask['XML_ID'] = $externalId;
                        // ВАЖНО: передайте $externalId в ваш метод, чтобы он записал его в XML_ID задачи
                        Handler::addTaskNew($needAddTask, $checklistTaskArr);

                        $processed[$externalId] = true;
                    }
                }
            }
        }

        if (isset($arFields['ASSIGNED_BY_ID'])) {
            try {
                Loader::includeModule('tasks');
            } catch (LoaderException $e) {
                $logger->logData($e->getMessage());
                return;
            }
            try {
                $tasks = \Bitrix\Tasks\Internals\TaskTable::getList([
                    'filter' => [
                        'UF_CRM_TASK' => 'D_' . $arFields['ID'],
                        '!STATUS' => 5,
                        '!RESPONSIBLE_ID' => $arFields['ASSIGNED_BY_ID']
                    ],
                    'select' => ['ID'],
                ])->fetchAll();
            } catch (ObjectPropertyException|SystemException|ArgumentException $e) {
                $logger->logData($e->getMessage());
                return;
            }

            foreach ($tasks as $task) {
                try {
                    $taskItem = \CTaskItem::getInstance($task['ID'], 1);
                } catch (\CTaskAssertException $e) {
                    $logger->logData($e->getMessage());
                    return;
                }

                $taskTags = $taskItem->getTags();

                if (is_array($taskTags) && in_array('ЗНИ', $taskTags)) {
                    try {
                        $taskItem->update(['RESPONSIBLE_ID' => $arFields['ASSIGNED_BY_ID']]);
                    } catch (\TasksException $e) {
                        $logger->logData($e->getMessage());
                        return;
                    }
                }
            }
        }
    }

    public static function SaveOldDealData(&$arFields) {
        //$logger = self::getLogger("CrmDeal.log");
        //$logger->logData('старт SaveOldDealData', [], true);

        if ($arFields['MODIFY_BY_ID'] == 0 || $arFields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) return true;
        $dealId = $arFields['ID'];
        //$logger->logData('$dealId = ', [$dealId], true);

        $dealData = DealTable::getList([
            'filter' => ['=ID' => $dealId],
            'select' => ['ID', 'CATEGORY_ID', self::UF_DATA_PLAN, self::UF_DATA_PLAN_FINISH, 'STAGE_ID'],
        ])->fetch();
        // Проверим это не ЗНИ
        if ($dealData['CATEGORY_ID'] != 1) {
            return true;
        }

        //$logger->logData('$dealData = ', [$dealData], true);

        // Сохраняем старые значения в глобальный массив
        $GLOBALS['OLD_DEAL_DATA'] = $dealData;
        if(!empty($arFields['STAGE_ID']) && str_contains($arFields['STAGE_ID'], 'C1') && $dealId) {
            $history = Handler::getDealStageHistory($dealId);
            $periods = Handler::analyzeC1_11Periods($history);
            if (!empty($periods)) {
                $totalDays = 0;
                foreach ($periods as $period) {
                    $totalDays += $period['days_in_stage'];
                }
                $arFields['UF_CRM_1766142839'] = $totalDays;
            }
        }
        //Debug::writeToFile($arFields, 'ar', 'stage.txt');
        return true;
    }
    public static function LogDateChange($arFields) {

        if ($arFields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) return;
        if (!$arFields['ID']) return true;
        // Проверим это не ЗНИ
        $dealData = DealTable::getList([
            'filter' => ['=ID' => $arFields['ID']],
            'select' => ['ID', 'CATEGORY_ID'],
        ])->fetch();
        if ($dealData['CATEGORY_ID'] != 1) {
            return true;
        }
        $logger = self::getLogger("CrmDeal.log");
        $logger->logData('функция LogDateChange', [], true);
        $dealId = $arFields['ID'];

        // Получаем старые значения из глобального массива
        $oldDealData = $GLOBALS['OLD_DEAL_DATA'];
        $oldDatePlan = $oldDealData[self::UF_DATA_PLAN];
        $oldDatePlanFinish = $oldDealData[self::UF_DATA_PLAN_FINISH];
        $logger->logData('$oldDealData = ', [$oldDealData], true);
        $logger->logData('$oldDatePlan = ', [$oldDatePlan], true);
        $logger->logData('$oldDatePlanFinish = ', [$oldDatePlanFinish], true);

        if (empty($oldDatePlanFinish)) {
            return;
            //$oldDatePlanFinish = "";
        }
        if (isset($arFields[self::UF_DATA_PLAN_FINISH])) {
            $logger->logData('проверка if: ', [], true);
            $newDatePlanFinish = $arFields[self::UF_DATA_PLAN_FINISH];
            $newDatePlanFinishTimestamp = strtotime($newDatePlanFinish);

            try {
                $data = self::getNewDatasDeal($dealId, [self::UF_DATA_PLAN]);
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции getNewDatasDeal: ', [$e->getMessage()], true);
            }

            $stageId = $data['STAGE_ID'];
            $newDates = $data[self::UF_DATA_PLAN];
            $newDatePlanTimestamp = strtotime($newDates);

            $result = self::logComparDatesDeal($dealId, $stageId, $newDatePlanTimestamp, $newDatePlanFinishTimestamp);
            $logger->logData('$result из logComparDatesDeal = ', [$result], true);

            $logMessage = $result['logMessage'];
            $datePlanFinish = $result['datePlanFinish'];

            $logger->logData('старая дата UF_DATA_PLAN_FINISH = ', [$oldDatePlanFinish], true);
            $logger->logData('новая дата UF_DATA_PLAN_FINISH = ', [$arFields[self::UF_DATA_PLAN_FINISH]], true);
            $logger->logData('старая дата UF_DATA_PLAN = ', [$oldDatePlan], true);
            $logger->logData('новая дата UF_DATA_PLAN = ', [$newDates], true);

            if (isset($logMessage)) {
                try {
                    $notifyDateShiftByEmail = self::notifyDateShiftByEmail($data, $oldDatePlanFinish, $datePlanFinish, $dealId);
                } catch (SystemException $e) {
                    $logger->logData('Ошибка в функции notifyDateShiftByEmail: ', [$e->getMessage()], true);
                }
                try {
                    $result = \CBitrixComponent::includeComponentClass('bit:history.zni');
                    if (class_exists($result)) {
                        $result::addHistory($dealId, $newDates, self::MESSAGE_DATE_PLAN_FINISH, $newDatePlanFinish);
                    }
                } catch (SystemException $e) {
                    $logger->logData('Ошибка в функции HistoryZni\HistoryZniComponent::addHistory(): ', [$e->getMessage()], true);
                }
            }
        } else {
            $logger->logData('проверка else: ', [], true);
            $newDatePlan = $arFields[self::UF_DATA_PLAN];

            if (empty($newDatePlan)){
                $newDatePlan = $oldDatePlan;
            }

            $newDatePlanTimestamp = strtotime($newDatePlan);
            try {
                $data = self::getNewDatasDeal($dealId, [self::UF_DATA_PLAN_FINISH]);
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции getNewDatasDeal(): ', [$e->getMessage()], true);
            }

            $newDates = $data[self::UF_DATA_PLAN_FINISH];
            $stageId = $data['STAGE_ID'];
            $newDatePlanFinishTimestamp = strtotime($newDates);

            $logger->logData('старая дата UF_DATA_PLAN_FINISH = ', [$oldDatePlanFinish], true);
            $logger->logData('новая дата UF_DATA_PLAN_FINISH = ', [$newDates], true);
            $logger->logData('старая дата UF_DATA_PLAN = ', [$oldDatePlan], true);
            $logger->logData('новая дата UF_DATA_PLAN = ', [$arFields[self::UF_DATA_PLAN]], true);

            $result = self::logComparDatesDeal($dealId, $stageId, $newDatePlanTimestamp, $newDatePlanFinishTimestamp);
            $logMessage = $result['logMessage'];
            $logger->logData('$result из logComparDatesDeal = ', [$result], true);

            $datePlanFinish = $result['datePlanFinish'];
            if (isset($logMessage)) {
                try {
                    $notifyDateShiftByEmail = self::notifyDateShiftByEmail($data, $newDates, $datePlanFinish, $dealId);
                } catch (SystemException $e) {
                    $logger->logData('Ошибка в функции notifyDateShiftByEmail(): ', [$e->getMessage()], true);
                }
                try {
                    $result = \CBitrixComponent::includeComponentClass('bit:history.zni');
                    if (class_exists($result)) {
                        $result::addHistory($dealId, $newDatePlan, self::MESSAGE_DATE_PLAN_FINISH, $newDates);
                    }
                } catch (SystemException $e) {
                    $logger->logData('Ошибка в функции HistoryZni\HistoryZniComponent::addHistory(): ', [$e->getMessage()], true);
                }
            }
        }
    }
    public static function getNewDatasDeal($dealId, $filter) {
        $dealData = DealTable::getList([
            'filter' => ['=ID' => $dealId],
            'select' => array_merge(['ID', 'TITLE', 'STAGE_ID', self::INITIATOR_ZNI, self::ASSIGNED_ZNI, self::NAME_ZNI], $filter),
        ])->fetch();

        if (!$dealData) {
            throw new SystemException("Deal with ID $dealId not found.");
        }

        $url = $_SERVER['HTTP_REFERER'];
        $questionMarkPosition = strpos($url, '?');

        if ($questionMarkPosition !== false) {
            $cleanedUrl = substr($url, 0, $questionMarkPosition);
        } else {
            $cleanedUrl = $url;
        }

        $dealData['HTTP_REFERER'] = $cleanedUrl;

        $user = \Bitrix\Main\UserTable::getById($dealData[self::INITIATOR_ZNI])->fetch();
        if (!$user) {
            throw new SystemException("User with ID {$dealData[self::INITIATOR_ZNI]} not found.");
        }

        $dealData['USER_EMAIL'] = $user['EMAIL'];


        $assignedFio = UserService::getUserByIdDataFIO($dealData[self::ASSIGNED_ZNI]);
        if ($assignedFio) {
            $dealData['ASSIGNED_FIO'] = $assignedFio;
        }

        return $dealData;
    }
    public static function logComparDatesDeal($dealId, $stageId, $datePlan, $datePlanFinish) {
        $logger = self::getLogger("CrmDeal.log");
        $logger->logData('функция logСomparDatesDeal ', [], true);


        if ((isset($datePlan) && isset($datePlanFinish)) && ($datePlan > $datePlanFinish)) {
            $datePlan = date("d.m.Y H:i:s", $datePlan);
            $datePlanFinish = date("d.m.Y H:i:s", $datePlanFinish);
            $logMessage = "Deal ID: $dealId - UF_DATA_PLAN_FINISH ($datePlanFinish) завершается раньше, чем UF_DATA_PLAN ($datePlan)\n";
            $logger->logData(' ', [$logMessage], true);

            try {
                $listPlanDays = Handler::getListPlan();
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции Handler::getListPlan(): ', [$e->getMessage()], true);
            }

            try {
                $datePlanFinish = Handler::calculateCumulativeDates($datePlan, $listPlanDays, $stageId);
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции Handler::calculateCumulativeDates(): ', [$e->getMessage()], true);
            }

            try {
                $logger->logData('новая дата $datePlanFinish: ', [$datePlanFinish], true);

                Handler::setDateFieldDeal((int)$dealId, $datePlanFinish, self::UF_DATA_PLAN_FINISH);
            } catch (SystemException $e) {
                $logger->logData('Ошибка в функции Handler::setDateFieldDeal(): ', $e->getMessage(), true);
            }
        }

        return [
            'logMessage' => $logMessage,
            'datePlanFinish' => $datePlanFinish
        ];
    }
    public static function notifyDateShiftByEmail($data, $oldDatePlanFinish, $newDatePlanFinish, $dealId) {
        $logger = self::getLogger("CrmDeal.log");
        $logger->logData('функция notifyDateShiftByEmail ', [], true);

        if (empty($data['USER_EMAIL']) || empty($data['TITLE']) || empty($data['HTTP_REFERER'])) {
            throw new SystemException('Некорректные данные для отправки email.');
        }
        $eventName = "CHANGE_UF_DATA_PLAN_FINISH_FIELD";
        $emailFields = [
            'EVENT_NAME' => $eventName,
            'LID' => 's1',
            'C_FIELDS' => [
                'EMAIL_TO' => $data['USER_EMAIL'],
                'TITLE' => "Изменена прогнозная дата по ЗНИ № " . $dealId . ". " . $data[self::NAME_ZNI],
                'MESSAGE' => "Вы получили это письмо потому что являетесь инициатором ЗНИ № " . $dealId . ". " . $data[self::NAME_ZNI] . "\n" .
                    "Изменена прогнозная дата окончания работ по данному ЗНИ\n" .
                    "Старая дата: " . $oldDatePlanFinish . "\n" .
                    "Новая дата: " . $newDatePlanFinish . "\n" .
                    "По всем вопросам вы можете обратиться к текущему ответственному по ЗНИ: " . $data['ASSIGNED_FIO'] . "\n" .
                    "Ссылка на ЗНИ: " . $data['HTTP_REFERER'],
            ],
        ];
        $logger->logData('✅Изменена Прогнозная дата окончания работ по ЗНИ c: ', ["" . $oldDatePlanFinish . "на: " . $newDatePlanFinish . " у " . $data[self::NAME_ZNI] . ". Подробности здесь: " . $data['HTTP_REFERER']], true);

        $result = Event::send($emailFields);

        if ($result->isSuccess()) {
            $messageId = $result->getId();
            $logger->logData('✅Письмо успешно отправлено! ID: ', [$messageId], true);

            // Добавляем уведомление на портал
            $notificationMessage = "✅Изменена Прогнозная дата окончания работ по ЗНИ c: " . $oldDatePlanFinish . " на: " . $newDatePlanFinish . " у " . $data[self::NAME_ZNI];
            \CIMNotify::Add([
                "TO_USER_ID" => $data[self::INITIATOR_ZNI],
                "MESSAGE" => $notificationMessage,
                "MODULE_ID" => "notify",
            ]);
        } else {
            throw new SystemException('Ошибка при отправке email.');
        }
        return 'success';
    }
    public static function getLogger($logFileName) {
        $logDir = $_SERVER["DOCUMENT_ROOT"] . '/local/log/dealDataUpdate/';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        return new LogToFile($logDir . $logFileName);
    }

    public static function OnBeforeCrmDealUpdate(&$arFields): bool
    {
        global $APPLICATION;

        if ($arFields['MODIFY_BY_ID'] == 0 || $arFields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) {
            return true;
        } else {
            $userGroups = \CUser::GetUserGroup($arFields['MODIFY_BY_ID']);
            if (
                in_array('55', $userGroups) || // Технический пользователь
                in_array('1', $userGroups) || // Администраторы
                in_array('89', $userGroups) // Пользователи, которые могут изменять любые обращения, где есть задача
            ) {
                return true;
            }
            unset($userGroups);

            try {
                if (!\Bitrix\Main\Loader::includeModule('crm')) {
                    $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                    $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                    return false;
                }
            } catch (\Bitrix\Main\LoaderException) {
                $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                return false;
            }

            try {
                $dealData = \Bitrix\Crm\DealTable::getList(['filter' => ['=ID' => $arFields['ID']], 'select' => ['STAGE_ID', 'ASSIGNED_BY_ID']])->fetch();
            } catch (\Bitrix\Main\ObjectPropertyException|\Bitrix\Main\SystemException|\Bitrix\Main\ArgumentException) {
                $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                return false;
            }

            if ($dealData['STAGE_ID'] == 1 && $dealData['ASSIGNED_BY_ID'] && $dealData['ASSIGNED_BY_ID'] != $arFields['MODIFY_BY_ID']) {
                try {
                    if (!\Bitrix\Main\Loader::includeModule('tasks')) {
                        $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                        $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                        return false;
                    }
                } catch (\Bitrix\Main\LoaderException) {
                    $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                    $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                    return false;
                }

                try {
                    $taskData = \Bitrix\Tasks\TaskTable::getList(
                        [
                            'filter' => [
                                'UF_CRM_TASK' => 'D_'.$arFields['ID'],
                                '!STATUS' => 5,
                            ],
                            'select' => ['RESPONSIBLE_ID', 'CREATED_BY']
                        ]
                    )->fetch();
                } catch (\Bitrix\Main\ObjectPropertyException|\Bitrix\Main\SystemException|\Bitrix\Main\ArgumentException) {
                    $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                    $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                    return false;
                }

                if (!empty($taskData)) {
                    if ($taskData['RESPONSIBLE_ID'] != $arFields['MODIFY_BY_ID'] && $taskData['CREATED_BY'] != $arFields['MODIFY_BY_ID']) {
                        $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                        $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                        return false;
                    }
                } else {
                    $APPLICATION->ThrowException('Вам запрещено изменять данное обращение!');
                    $arFields['RESULT_MESSAGE']= 'Вам запрещено изменять данное обращение!';
                    return false;
                }
            }
        }

        return true;
    }

    public static function checkCompanyBind(&$arFields): bool
    {
        if ($arFields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) return true;

        $userGroups = \CUser::GetUserGroup($arFields['MODIFY_BY_ID']);
        if (
            in_array('55', $userGroups) // Технический пользователь
            ||
            in_array('1', $userGroups) // Администраторы
        ) {
            return true;
        }
        unset($userGroups);

        if ($arFields['CATEGORY_ID'] === 0 && empty($arFields['COMPANY_ID'])) {
            $arFields['RESULT_MESSAGE'] = 'Запрещено сохранять обращение без привязки к объекту';
            return false;
        }

        return true;
    }
    /**
     * Отправка изменений статуса обращения в ЛК ЮЛ 2.0
     */
    public static function intergationLKUL2(&$arFields): bool {
        $logger = new Logger\Logger('events_lkul2.log', 'integrations/LKUL2/');
        $logServiceName = 'Integration_LKUL2';
        $assignedUser = 4879;
        // Проверяем пользователя
        if ($arFields['MODIFY_BY_ID'] != CurrentUser::get()->getId()) return true;
        $dealId = (int)$arFields['ID'];
        // Получаем текущую (старую) версию сделки из БД
        $dealData = DealTable::getList([
            'filter' => ['=ID' => $dealId],
            'select' => ['ID', 'CATEGORY_ID', 'STAGE_ID', 'STAGE_SEMANTIC_ID', 'ASSIGNED_BY_ID'],
        ])->fetch();
        // Сделка не найдена — возможно, ошибка или удаление
        if (!$dealData) {
            $logger->warning('Обнаружена потенциальная ошибка.', $logServiceName, 'Сделка не найдена');
            return true;
        }
        // Проверим что это Обращение
        if ($dealData['CATEGORY_ID'] > 0 || $dealData['ASSIGNED_BY_ID'] != $assignedUser) {
            return true;
        }

        // Извлекаем старые значения
        $oldStage     = $dealData['STAGE_ID'] ?? null;
        $oldStageSem  = $dealData['STAGE_SEMANTIC_ID'] ?? null;

        // Новые значения из $arFields (которые собираются записать)
        $newStage     = $arFields['STAGE_ID'] ?? null;
        $newStageSem  = $arFields['STAGE_SEMANTIC_ID'] ?? null;

        // Сравниваем
        if (
            $oldStage !== $newStage ||
            $oldStageSem !== $newStageSem
        ) {
            $params = [
                "dealId" => $dealId,
                "newStage" => $newStage,
                "newStageSemantic" => $newStageSem,
                "oldStage" => $oldStage,
                "oldStageSem" => $oldStageSem,
                "timestamp" => (new \DateTime())->format(\DateTime::ATOM)
            ];

            try {
                $methodName = 'DealStatusUpdated';
                $result = (new LKUL2\LKULIntegration())->sendtoLKUL2($methodName, $params);
                $logger->info('Операция успешно завершена.', $logServiceName, $params);
            } catch (Exception $e) {
                $logger->error('Произошла критическая ошибка.', $logServiceName, $e);
            }
        }
        return true;
    }

}