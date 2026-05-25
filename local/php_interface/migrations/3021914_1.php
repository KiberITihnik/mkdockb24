<?php
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");

if (!\Bitrix\Main\Loader::includeModule('iblock')) {
    return;
}

if (!\Bitrix\Main\Loader::includeModule('lists')) {
    return;
}

global $APPLICATION;

$ob = new \CIBlock;

$dbRes = \CIBlock::GetList(
    [],
    [
        'CODE' => ['account_types', 'groupthems'],
        'IBLOCK_TYPE_ID' => 'lists'
    ]
);
$arIblocks = [];

while($arRes = $dbRes->fetch()) {
    $arIblocks[$arRes['CODE']] = $arRes['ID'];
}

if (empty($arIblocks['account_types'])) {
    $ID = $ob->Add([
        "NAME" => "Типы лицевых счетов",
        "CODE" => "account_types",
        "API_CODE" => "accounttypes",
        "DESCRIPTION" => "",
        "IBLOCK_TYPE_ID" => "lists",
        "SORT" => 500,
        "WORKFLOW" => "N",
        "ELEMENTS_NAME" => "Элементы",
        "ELEMENT_NAME" => "Элемент",
        "ELEMENT_ADD" => "Добавить элемент",
        "ELEMENT_EDIT" => "Изменить элемент",
        "ELEMENT_DELETE" => "Удалить элемент",
        "SECTIONS_NAME" => "Разделы",
        "SECTION_NAME" => "Раздел",
        "SECTION_ADD" => "Добавить раздел",
        "SECTION_EDIT" => "Изменить раздел",
        "SECTION_DELETE" => "Удалить раздел",
        "SITE_ID" => "s1",
    ]);

    if($ID)
    {
        $obList = new \CList($ID);
        $obList->AddField(array(
            "SORT" => 10,
            "NAME" => "Название",
            "IS_REQUIRED" => "Y",
            "MULTIPLE" => "N",
            "TYPE" => "NAME",
            "DEFAULT_VALUE" => "",
        ));
        $obList->Save();
    } else {
        $APPLICATION->ThrowException('Ошибка при добавлении инфоблока: '.$ob->LAST_ERROR);
        return;
    }

    $el = new \CIBlockElement();
    $el->add([
        'IBLOCK_ID' => $ID,
        'NAME' => 'ФЛ',
    ]);
    $el->add([
        'IBLOCK_ID' => $ID,
        'NAME' => 'ЮЛ',
    ]);
}

if (!empty($arIblocks['groupthems'])) {
    $obList = new \CList($arIblocks['groupthems']);
    $prop = [
        'NAME' => 'Тип лицевого счета',
        'SORT' => 20,
        'CODE' => 'TYPE_PERSONAL_ACCOUNT',
        'MULTIPLE' => 'N',
        'IS_REQUIRED' => 'N',
        'ACTIVE' => 'Y',
        'TYPE' => 'E',
        'LINK_IBLOCK_ID' => $ID,
        'DEFAULT_VALUE' => '',
        'USER_TYPE_SETTINGS' => array (),
        'SETTINGS' => [
            'SHOW_ADD_FORM' => 'Y',
            'SHOW_EDIT_FORM' => 'Y',
            'ADD_READ_ONLY_FIELD' => 'N',
            'EDIT_READ_ONLY_FIELD' => 'N',
            'SHOW_FIELD_PREVIEW' => 'N',
        ]
    ];

    $obList->AddField($prop);
    $obList->save();
}