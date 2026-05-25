<?php
define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

use Bitrix\Main\Loader;
use Lib\Handler;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Mail\Event;
use Bitrix\Crm\StatusTable;

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

Loader::includeModule('crm');
$container = \Bitrix\Crm\Service\Container::getInstance();
$typeDataClass = $container->getDynamicTypeDataClass();
$listDynamicTypes = $typeDataClass::getList([
    'select' => ['ENTITY_TYPE_ID'],
    'filter' => ['NAME' => 'UMSH'],
    'limit' => 1
])->fetchObject();

$factory = $container->getFactory($listDynamicTypes->getEntityTypeId());
$items = $factory->getItems(
    [
        'select' => ['ID', 'TITLE', 'UF_CRM_6_USER_NOTE', 'UF_CRM_6_STATUS_NOTE', 'STAGE_ID', 'UF_CRM_6_DAY_INST', 'UF_CRM_6_DATA_PLAN_YMSH'],
        'filter' => ['!UF_CRM_6_USER_NOTE' => false, '!UF_CRM_6_STATUS_NOTE' => false],
    ]
);
if($items){
    Loader::includeModule("iblock");
    $elements = \Bitrix\Iblock\Elements\ElementPlantimeTable::getList([
        'select'    => ['ID', 'NAME', 'NUMBER_STAGE_' => 'NUMBER_STAGE', 'TIME_JOBS_' => 'TIME_JOBS'],
    ]);
    if($elements){
        $timeNote = [];
        while($element = $elements->fetch()){
            $timeNote[$element['NUMBER_STAGE_VALUE']] = (int)$element['TIME_JOBS_VALUE'];
        }
    }else{
        return self::returnAgentFunctionSmart();
    }

    $stages =  StatusTable::getList([
        'order' => ['SORT' => "ASC"],
        'select' => ['STATUS_ID', 'NAME'],
        'filter' => ['ENTITY_ID' => "DYNAMIC_{$listDynamicTypes->getEntityTypeId()}_STAGE_26"]
    ])->fetchAll();

    $currentDate = (new DateTime())->format(\Bitrix\Main\Type\Date::getFormat());
    $notifyUserTime = [];
    foreach($items as $item)
    {
        $nameStage = $stages[array_search($item->getStageId(), array_column($stages, 'STATUS_ID'))]['NAME'];
        $historyStage = \Bitrix\Crm\EventRelationsTable::getList([
            'order' => ['ID' => 'desc'],
            'select' => ['EVENT_BY_' => 'EVENT_BY'],
            'filter' => ['ENTITY_ID' => $item->getId(), 'ENTITY_FIELD' => 'STAGE_ID', 'ENTITY_TYPE'=> 'DYNAMIC_'.$listDynamicTypes->getEntityTypeId(), 'EVENT_BY_EVENT_TEXT_2' => $nameStage],
            'limit' => 1
        ])->fetch();
        if(empty($historyStage))
            continue;

        $countDayDiff = Handler::getWorkingDaysDifference($currentDate, $historyStage['EVENT_BY_DATE_CREATE']->format(\Bitrix\Main\Type\Date::getFormat()));

        $timeNoteOne = $timeNote[$item['UF_CRM_6_STATUS_NOTE']];
        if($timeNoteOne == 0 && !empty($item['UF_CRM_6_DAY_INST']))
            $timeNoteOne = $item['UF_CRM_6_DAY_INST'];
        elseif($timeNoteOne == 0 && empty($item['UF_CRM_6_DAY_INST']))
            continue;

        $dayDifference = $countDayDiff - $timeNoteOne;
        if($dayDifference == 3 || ($dayDifference > 3 && date('N') == 3)){
            $rsUser = \CUser::GetByID($item['UF_CRM_6_USER_NOTE']);
            $arUser = $rsUser->Fetch();
            $notifyUserTime[$arUser['EMAIL']][] = '<a href="'.$_SERVER['HTTP_ORIGIN'].'/crm/type/'.$listDynamicTypes->getEntityTypeId().'/details/'.$item->getId().'/">'.$item['TITLE'].'</a>. Статус УМШ: '.$nameStage.'. Крайний срок: '.$item['UF_CRM_6_DATA_PLAN_YMSH'];
        }
    }

    if(!empty($notifyUserTime)){
        foreach ($notifyUserTime as $email => $text) {
            $numberedItems = array_map(
                function($index, $item) {
                    return ($index + 1) . '. ' . $item;
                },
                array_keys($text),
                $text
            );

            Event::send(array(
                "EVENT_NAME" => "NOTIFY_USER_TIME",
                "LID" => 's1',
                "C_FIELDS" => [
                    "EMAIL_USER" =>  $email,
                    "TEXT" => implode('<br>', $numberedItems)
                ],
            ));
        }
    }
}