<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

$mailTemplateData = \CCrmMailTemplate::GetList(
    array('SORT' => 'ASC', 'ID' => 'ASC'),
    array(
        "ENTITY_TYPE_ID" => 2,
        '=SCOPE' => 2,
        'IS_ACTIVE' => 'Y',
        '<=SORT' => 2
    ),
    false, false,
    ['ID', "TITLE", 'SORT']
);
$templates = [];
while ($template = $mailTemplateData->Fetch())
{
    $templates[$template['TITLE']] = $template;
}

header('Content-type: application/json');
echo json_encode($templates);
die();