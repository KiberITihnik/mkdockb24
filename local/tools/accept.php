<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
\Bitrix\Main\Loader::includeModule('crm'); // подключим модуль crm

global $USER;

$CCrmEntity = new CCrmDeal(false);
$arFields = array(
    'UF_CRM_1614425074281' => 'Согласовано: '.$_POST['comment']
);
$res = $CCrmEntity->Update(
    $_POST['dealId'],
    $arFields,
    true,
    true,
    ['DISABLE_USER_FIELD_CHECK' => true]
);

//\Bitrix\Crm\Timeline\CommentEntry::create(
//    array(
//        'TEXT' => $_POST['comment'],
//        'SETTINGS' => array('HAS_FILES' => 'N'), //cодержит ли файл комментарий
//        'AUTHOR_ID' => $USER->GetID(), //ID пользователя, от которого будет добавлен комментарий
//        'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => $_POST['dealId'])) // привязка к сущности CRM: ENTITY_TYPE_ID - тип сущности CRM (2 - Сделка), 'ENTITY_ID' - ID сделки в системе.
//    ));