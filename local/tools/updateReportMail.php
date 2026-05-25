<?php

use Bitrix\Main\Application;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList()->toArray();

$updateField = [
    'UF_REPORT_MAIL' => true
];
$dealProvider = new CCrmDeal(false);
$dealProvider->Update($post['id'], $updateField);