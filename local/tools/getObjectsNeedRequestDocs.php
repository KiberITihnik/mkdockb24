<?php
use Bitrix\Main\Application;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

\Bitrix\Main\Loader::IncludeModule('crm');

$request = Application::getInstance()->getContext()->getRequest();

if ($request->get('objects') && is_array($request->get('objects'))) {
    $result = [];

    $dbRes = \Bitrix\Crm\CompanyTable::getList([
        'filter' => ['ID' => $request->get('objects')],
        'select' => ['ID', 'UF_NEED_REQUEST_DOCS']
    ]);

    while ($arRes = $dbRes->fetch()) {
        $result[$arRes['ID']] = (bool)$arRes['UF_NEED_REQUEST_DOCS'];
    }

    echo json_encode($result);
}