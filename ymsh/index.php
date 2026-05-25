<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Title");
?>


<?php
$dataCids = [
    "UF_DATA_PLAN_YMSH",
    "UF_CRM_1629968878",
    "UF_CRM_1628072517",
    "UF_CRM_1628143208",
    "UF_CRM_1628143935",
    "UF_CRM_1628144100",
    "UF_CRM_1628145589",
    "UF_CRM_1628145625",
    "UF_CRM_1628145664",
    "UF_CRM_1628145827",
    "UF_CRM_1628669920",
    "UF_CRM_1628143991",
    "UF_CRM_1620297330",
    "UF_CRM_1628669688",
    "UF_CRM_1628669762",
    "UF_CRM_1628669838",
    "UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION",
    "UF_USER_NOTE"
];
$entity = 'CRM_6'; // Заменить на свою ID Смарт-процесса
/**
 * Первый этап. Создаем поля из CRM в Смарт-процесс
 */
/*$userFieldsInfo = [];

foreach ($dataCids as $fieldCode) {
    $res = CUserTypeEntity::GetList(
        [], // Сортировка
        ['FIELD_NAME' => $fieldCode, 'LANG' => 'ru'] // Фильтр по коду поля
    );

    if ($field = $res->Fetch()) {
        if ($field['USER_TYPE_ID'] === 'enumeration') {
            $enumValues = [];
            $enumRes = CUserFieldEnum::GetList([], ['USER_FIELD_ID' => $field['ID']]);
            $i = 0;
            while ($enum = $enumRes->Fetch()) {
                $enumValues['n'.$i++] = [
                    'VALUE' => $enum['VALUE'],
                    'XML_ID' => $enum['XML_ID'],
                    'SORT' => $enum['SORT'],
                ];
            }
            $field['LIST'] = $enumValues;
        }
        $userFieldsInfo[$fieldCode] = $field;
    }
}

$oUserTypeEntity    = new \CUserTypeEntity();
foreach ($userFieldsInfo as $item) {
    $item['ENTITY_ID'] = $entity;
    $item['FIELD_NAME'] = strpos($item['FIELD_NAME'], 'UF_CRM') !== false ?
        str_replace('UF_CRM_', 'UF_'.$entity.'_', $item['FIELD_NAME']) :
        str_replace('UF_', 'UF_'.$entity.'_', $item['FIELD_NAME']);
    $item['EDIT_FORM_LABEL'] = ['ru' => $item['EDIT_FORM_LABEL']];
    $item['LIST_COLUMN_LABEL'] = ['ru' => $item['LIST_COLUMN_LABEL']];
    $item['LIST_FILTER_LABEL'] = ['ru' => $item['LIST_FILTER_LABEL']];
    $item['ERROR_MESSAGE'] = ['ru' => $item['ERROR_MESSAGE']];
    $item['HELP_MESSAGE'] = ['ru' => $item['HELP_MESSAGE']];

    $userFieldId = $oUserTypeEntity->Add($item);
    if($userFieldId && $item['USER_TYPE_ID'] == 'enumeration'){
        $obEnum = new \CUserFieldEnum();
        $obEnum->SetEnumValues($userFieldId, $item['LIST']);
    }
    if (!$userFieldId){
        echo 'ERROR: '. $oUserTypeEntity->LAST_ERROR;
    }
}*/
/**
 * Второй этап. Переносим стадии.
 */
/*use Bitrix\Main\Loader;
use Bitrix\Crm\StatusTable;
Loader::includeModule('crm');
$funnelId = 'DEAL_STAGE_2'; // Замените на ID вашей воронки
$stageId = 26;
$stages =  StatusTable::getList([
    'order' => ['SORT' => "ASC"],
    'filter' => ['ENTITY_ID' => $funnelId]
])->fetchAll();
foreach ($stages as $stage) {
    unset($stage['ID']);
    $stage['ENTITY_ID'] = 'DYNAMIC_1032_STAGE_'.$stageId;
    $stage['CATEGORY_ID'] = $stageId;

    $stage['STATUS_ID'] = str_replace('C2', 'DT1032_'.$stageId, $stage['STATUS_ID']);
    $stage['STATUS_ID'] = str_replace('WON', 'SUCCESS', $stage['STATUS_ID']);
    $stage['STATUS_ID'] = str_replace('LOSE', 'FAIL', $stage['STATUS_ID']);
    if(empty($stage['SEMANTICS']))
        $stage['SEMANTICS'] = NULL;

    $statusStage = StatusTable::getList([
        'filter' => ['STATUS_ID' => $stage['STATUS_ID']]
    ])->fetch();
    if($statusStage['ID']){
        $result = StatusTable::Update($statusStage['ID'], $stage);
    }else{
        $result = StatusTable::Add($stage);
    }
}

2355139
2907120



*/
?>








<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>