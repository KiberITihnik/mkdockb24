<?php
namespace Lib;
use Bitrix\Main\Type\DateTime;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Config\Option;
use Bitrix\Tasks\Integration\Forum\Task\Comment;
use Local\Integrations\Tools;
use Bitrix\Tasks\CheckList\Task\TaskCheckListFacade;
use Bitrix\Main\SystemException;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Crm\RoleTable;
use Bitrix\Crm\Security\Role\Model\RoleRelationTable;

class Handler
{
    const UF_DATA_PLAN = 'UF_DATA_PLAN';
    const UF_DATA_PLAN_FINISH = 'UF_DATA_PLAN_FINISH';
    const DAY_HOUR = 6;

    public const messageViber = 'Ваше обращение отработано. #MESSAGE# Актуальная информация доступна в Личном кабинете https://lk.esk-ural.ru';
    public const VIBER_MESSAGE_STATUS_DELIVERED = ['delivered', 'read', 'reply'];
    public const statusSuccessComment = 'Автоответ отправлен';
    public const statusErrorComment = 'Ошибка отправки автоответа';

    public static function  addInDateBusinessDays(string $originalDate, int $workingDays): string
    {
        $dayHoliday = explode(',', Option::get('calendar', 'year_holidays'));
        $daysToAdd = 0;
        $currentDate = new DateTime($originalDate);

        while ($daysToAdd < $workingDays) {
            $currentDate->add('+1 day');
            if ($currentDate->format('N') < 6 && !in_array($currentDate->format('j.m'), $dayHoliday)) {
                $daysToAdd++;
            }
        }

        return $currentDate->format(\Bitrix\Main\Type\Date::getFormat());
    }

    public static function getWorkingDaysDifference(string $dateStart, string $dataEnd, bool $minus = true): int
    {
        $dayHoliday = explode(',', Option::get('calendar', 'year_holidays'));
        $workingDays = $minus ? -1 : 0;
        $currentDate = new DateTime($dateStart);
        $date2 = new DateTime($dataEnd);
        $separator = '';
        if($currentDate <= $date2){
            while ($currentDate <= $date2) {
                if ($currentDate->format("N") < 6 && !in_array($currentDate->format('j.m'), $dayHoliday)) {
                    $workingDays++;
                }
                $currentDate->add('+1 day');
            }
            $separator = '-';
        }else{
            while ($currentDate >= $date2) {
                if ($date2->format("N") < 6 && !in_array($currentDate->format('j.m'), $dayHoliday)) {
                    $workingDays++;
                }
                $date2->add('+1 day');
            }
        }

        return $separator.$workingDays;
    }

    public static function getListPlan():array
    {
        if (!Loader::includeModule("iblock")) {
            throw new SystemException("Не удалось загрузить модуль iblock.");
        }
        $result = [];
        $rowElement = \Bitrix\Iblock\Elements\ElementPlanTable::getList([
            'select' => ['ID', 'NAME', 'STAGE_' => 'STAGE', 'DAY_'=> 'DAY'],
            'order' => ['ID' => 'ASC'],
        ]);
        while($listElement = $rowElement->fetch()){
            $result[$listElement['STAGE_VALUE']] = (int)$listElement['DAY_VALUE'];
        }

        if (empty($result)) {
            throw new SystemException("Список ElementPlanTable пуст.");
        }
        return $result;
    }

    public static function setDateFieldDeal(int $deal, string $data, string $field): void
    {
        if (!in_array($field, [self::UF_DATA_PLAN, self::UF_DATA_PLAN_FINISH])) {
            throw new SystemException('Неверное значение поля: ' . $field);
        }

        if (!Loader::includeModule('crm')) {
            throw new SystemException('Не удалось загрузить модуль CRM.');
        }

        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal = $factory->getItem($deal);
        $deal->set($field, $data);
        //$operation = $factory->getUpdateOperation($deal);
        //$operation->disableCheckAccess();
        $deal->save();
    }

    public static function getListParamsTask(string $stage, int $idDeal): array
    {
        Loader::includeModule("iblock");
        $result = [];
        $result['STATUS'] = false;
        $elements = \Bitrix\Iblock\Elements\ElementAutotaskTable::getList([
            'select' => ['ID', 'NAME', 'STAGE_' => 'STAGE', 'CREATED_' => 'CREATED', 'AUDITORS_'=> 'AUDITORS', 'PROP_DAY_' => 'PROP_DAY'],
            'order' => ['ID' => 'ASC'],
            'filter' => ['STAGE_VALUE' => $stage]
        ])->fetchAll();

        foreach ($elements as $item) {
            $result['ELEMENT_ID']      = $item['ID'];
            $result['ID_DEAL']      = $idDeal;
            $result['AUDITORS'][]   = $item['AUDITORS_VALUE'];
            $result['CREATED']      = $item['CREATED_VALUE'];
            $result['PROP_DAY']     = $item['PROP_DAY_VALUE'] ?? '';
            $result['NAME']         = str_replace('#ID#', $idDeal, $item['NAME']);
            $result['STATUS']       = true;
        }
        $elementsGuide = \Bitrix\Iblock\Elements\ElementAutotaskTable::getList([
            'select' => ['ID', 'NAME', 'DETAIL_PICTURE', 'GUIDE'],
            'filter' => [
                'ID' => $result['ELEMENT_ID'],
            ],
        ])->fetchCollection();

        foreach ($elementsGuide as $element) {
            foreach ($element->getGuide()->getAll() as $value) {
                $result['GUIDE'][] = $value->getValue();
            }
        }

        return $result;
    }

    public static function addTaskNew(array $params, array $checklistTaskArr): void
    {
        if (!Loader::includeModule("tasks")) {
            die('не подключен модуль tasks');
        }
        $userId = $params['CREATED'];
        $arFields = array(
            "TITLE"                     => $params['NAME'],
            "XML_ID"                    => $params['XML_ID'], // Уникален для этой сделки, этой стадии и этого человека
            "CREATED_BY"                => $params['CREATED'],
            "RESPONSIBLE_ID"            => $params['ID_USER'],
            "AUDITORS"                  => $params['AUDITORS'],
            'DEADLINE'                  => $params['DEADLINE'],
            'UF_CRM_TASK'               => ['D_'.$params['ID_DEAL']],
            'TAGS'                      => ['ЗНИ'],
            'ALLOW_CHANGE_DEADLINE'     => 'Y',
        );

        $taskItem = \CTaskItem::add($arFields, (int)$userId);
        $taskId = $taskItem->getId();

        if(empty($checklistTaskArr)){
            return;
        }
        $task = \CTaskItem::getInstance($taskId, 1);

        $checklistGroupFields = [
            'TITLE' => 'Чеклист №1',
            'PARENT_ID' => 0,
            'SORT_INDEX' => '10',
        ];

        $checklistGroupResult = TaskCheckListFacade::add($taskId, $userId, $checklistGroupFields);

        if ($checklistGroupResult->isSuccess()) {
            $resultGroupData = $checklistGroupResult->getData();
            $checkListGroupItem = $resultGroupData['ITEM'];
            $checkListGroupItemFields = $checkListGroupItem->getFields();
            $checkListGroupItemId = $checkListGroupItemFields['ID'];

            foreach ($checklistTaskArr as $checklistItem) {
                $checklistElement = [
                    'TITLE' => $checklistItem['UF_NAME'],
                    'PARENT_ID' => $checkListGroupItemId,
                    'SORT_INDEX' => isset($checklistItem['UF_SORT']),
                ];

                $checklistElementResult = TaskCheckListFacade::add($taskId, $userId, $checklistElement);
            }
        }
    }

    public static function needPlayDay(int $id, string $prop, int $days): array
    {
        Loader::includeModule('crm');
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $deal           = $factory->getItem($id);
        $result         = [];
        $dayHouse       = 0;
        if($prop){
            $dayHouse   = $deal->get($prop);
        }
        $result['user'] = $deal->get('ASSIGNED_BY_ID');
        $result['name'] = $deal->get('UF_CRM_1613722228802');
        $result['day'] = $dayHouse > 0 ? ceil($dayHouse / self::DAY_HOUR) : $days;
        return $result;
    }

    public static function getDealUfCrmTask(array $lists): int
    {
        $result = 0;
        if(empty($lists))
            return $result;

        foreach ($lists as $item) {
            if(strpos($item,'D_') !== false){
                $result = preg_replace( '/[^0-9]/', '', $item);
                break;
            }
        }

        return (int)$result;
    }

    public static function getMessageAuto(int $idTask, int $idTopic): string
    {
        $text = '';
        Loader::includeModule("forum");
        $db_res = \CForumMessage::GetList(["ID"=>"DESC"], ["TOPIC_ID"=>$idTopic, 'XML_ID' => 'TASK_'.$idTask]);
        while ($forumTopic = $db_res->Fetch())
        {
            $pattern = '/автоответ:/iu';
            if (preg_match($pattern, $forumTopic['POST_MESSAGE'])) {
                $text = preg_replace($pattern, '$1', $forumTopic['POST_MESSAGE'], 1);
                break;
            }
        }

        return $text;
    }

    public static function addCommentTask(int $taskId, string $text):void
    {
        Comment::add($taskId, [
            'AUTHOR_ID' => 3073,
            'POST_MESSAGE' => $text,
        ]);
    }

    public static function checkStatusViber(string $uuid, int $taskId, Tools\Messengers\ViberService $viber): void
    {
        $status = $viber->getMessageInfoByUuid($uuid)['item']['status'];
        if($status == 'created'){
            self::checkStatusViber($uuid, $taskId, $viber);
        }else{
            $isDelivered = (in_array($status, self::VIBER_MESSAGE_STATUS_DELIVERED));
            if ($isDelivered) {
                Handler::addCommentTask($taskId, self::statusSuccessComment);
            } else {
                $obTask = new \CTasks;
                $obTask->Update($taskId, array("UF_VARIANT_OTVETA" => false, 'STATUS' => \CTasks::STATE_PENDING));
                Handler::addCommentTask($taskId, self::statusErrorComment);
            }
        }
    }
    public static $arIdIblock = [];
    public static function getIblockCode($code){
        Loader::includeModule("iblock");
        if(self::$arIdIblock[$code]){
            return self::$arIdIblock[$code];
        }
        return self::$arIdIblock[$code] = \Bitrix\Iblock\IblockTable::getList(['filter'=>['CODE'=>$code]])->Fetch()["ID"];
    }

    public static function calculateCumulativeDates(string $startDate, array $listPlanDays, string $stageId): string
    {
        if (empty($startDate) || empty($listPlanDays) || empty($stageId)) {
            throw new SystemException("Некорректные входные данные.");
        }
        $currentDate = $startDate;
        $keys = array_keys($listPlanDays);
        $currentIndex = array_search($stageId, $keys);

        if ($currentIndex === false) {
            throw new SystemException("Этап ID $stageId не найден в списке планов.");
        }

        for ($i = $currentIndex; $i < count($keys); $i++) {
            $workingDays = (int)$listPlanDays[$keys[$i]];
            if ($workingDays > 0) {
                $currentDate = self::addInDateBusinessDays($currentDate, $workingDays);
            }
        }

        return $currentDate;
    }

    public static function getGroupsUser(): bool
    {
        $userId = CurrentUser::get()->getId();
        $userAccessCodes = \Bitrix\Crm\Service\Container::getInstance()
            ->getUserPermissions($userId)
            ->getAttributesProvider()
            ->getUserAttributesCodes();

        if (!empty($userAccessCodes))
        {
            $rolesRelations = RoleRelationTable::getRow([
                'filter' => [
                    '@RELATION' => $userAccessCodes,
                    'CODE' => 'YMSH',
                ],
                'select' => [
                    'ROLE_ID',
                    'NAME' => 'ROLE.NAME',
                    'CODE' => 'ROLE.CODE'
                ],
                'runtime' => [
                    'ROLE' => [
                        'data_type' => 'Bitrix\Crm\Security\Role\Model\RoleTable',
                        'reference' =>[
                            '=ref.ID' => 'this.ROLE_ID',
                        ],
                        'join_type' => 'inner'
                    ]
                ],
            ]);
            if($rolesRelations)
                return true;
        }
        return false;
    }

    public static function getDealStageHistory($dealId): array
    {
        $history = [];

        $dbHistory = \Bitrix\Crm\History\Entity\DealStageHistoryTable::getList([
            'filter' => ['OWNER_ID' => $dealId],
            'select' => ['ID', 'CREATED_TIME', 'STAGE_ID'],
            'order' => ['CREATED_TIME' => 'ASC']
        ]);

        while ($item = $dbHistory->fetch()) {
            $history[] = [
                'ID' => $item['ID'],
                'CREATED_DATE' => $item['CREATED_TIME'],
                'STAGE_ID' => $item['STAGE_ID']
            ];
        }

        return $history;
    }

    public static function analyzeC1_11Periods($history): array
    {
        $periods = [];
        $inC1_11 = false;
        $enterDate = null;

        foreach ($history as $index => $record) {
            // Если нашли вход в C1:11
            if ($record['STAGE_ID'] == 'C1:11' && !$inC1_11) {
                $enterDate = $record['CREATED_DATE'];
                $inC1_11 = true;
            }
            // Если нашли выход из C1:11
            elseif ($record['STAGE_ID'] != 'C1:11' && $inC1_11) {
                $exitDate = $record['CREATED_DATE'];

                $periods[] = [
                    'enter_date' => $enterDate,
                    'exit_date' => $exitDate,
                    'days_in_stage' => self::calculateDaysDifference($enterDate, $exitDate)
                ];

                $inC1_11 = false;
                $enterDate = null;
            }
        }

        // Если сделка все еще в C1:11
        if ($inC1_11 && $enterDate) {
            $currentDate = new \Bitrix\Main\Type\DateTime();
            $periods[] = [
                'enter_date' => $enterDate,
                'exit_date' => $currentDate,
                'days_in_stage' => self::calculateDaysDifference($enterDate, $currentDate),
                'is_current' => true
            ];
        }

        return $periods;
    }

    public static function calculateDaysDifference($date1, $date2): int
    {
        if (!$date1 || !$date2) {
            return 0;
        }

        if ($date1 instanceof \Bitrix\Main\Type\DateTime) {
            $d1 = \DateTime::createFromFormat('Y-m-d H:i:s', $date1->format('Y-m-d') . ' 00:00:00');
        } elseif (is_string($date1)) {
            $d1 = \DateTime::createFromFormat('d.m.Y', $date1);
            if ($d1) {
                $d1->setTime(0, 0, 0);
            }
        } else {
            return 0;
        }

        if ($date2 instanceof \Bitrix\Main\Type\DateTime) {
            $d2 = \DateTime::createFromFormat('Y-m-d H:i:s', $date2->format('Y-m-d') . ' 00:00:00');
        } elseif (is_string($date2)) {
            $d2 = \DateTime::createFromFormat('d.m.Y', $date2);
            if ($d2) {
                $d2->setTime(0, 0, 0);
            }
        } else {
            return 0;
        }

        if (!$d1 || !$d2) {
            return 0;
        }

        $interval = $d2->diff($d1);
        return (int)$interval->days;
    }
}