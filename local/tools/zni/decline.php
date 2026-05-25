<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
\Bitrix\Main\Loader::includeModule('crm');

global $USER;

$CCrmEntity = new CCrmDeal(false);
$arFields = array(
    'STAGE_ID' => 'C2:LOSE'
);
$res = $CCrmEntity->Update(
    $_POST['dealId'],
    $arFields,
    true,
    true,
    ['DISABLE_USER_FIELD_CHECK' => true]
);
\Bitrix\Crm\Timeline\CommentEntry::create(
    array(
        'TEXT' => 'Отказ в согласовании заявки по причине: ' . $_POST['reason'],
        'SETTINGS' => array('HAS_FILES' => 'N'),
        'AUTHOR_ID' => $USER->GetID(),
        'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => $_POST['dealId']))
    ));