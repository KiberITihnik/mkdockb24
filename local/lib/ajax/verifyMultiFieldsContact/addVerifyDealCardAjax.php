<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/local/lib/ajax/common_header.php");

use Local\Services\VerifyMultiFieldsContact\AddVerifyDealCardService;

global $APPLICATION;
$APPLICATION->ShowAjaxHead();

function __CustomEndJsonResponse($result)
{
    global $APPLICATION;
    $APPLICATION->RestartBuffer();
    Header('Content-Type: text/html; charset=' . LANG_CHARSET);

    if (!empty($result)) {
        echo \Bitrix\Main\Web\Json::encode($result);
    }

    require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/epilog_after.php');
    die();
}

if ($_REQUEST['action'] === 'getList') {
    if (isset($_REQUEST['companyId']) && !empty($_REQUEST['companyId']) && is_numeric($_REQUEST['companyId'])) {
        $companyId = $_REQUEST['companyId'];
        $result = AddVerifyDealCardService::getAllElementsList($companyId, 'Company');
    } else if (isset($_REQUEST['elsId']) && !empty($_REQUEST['elsId']) && is_numeric($_REQUEST['elsId'])) {
        $elsId = $_REQUEST['elsId'];
        $result = AddVerifyDealCardService::getAllElementsList($elsId, '136');
    } else {
        $dealId = $_REQUEST['dealId'];
        $result = AddVerifyDealCardService::getAllElementsList($dealId, 'Deal');
    }

    __CustomEndJsonResponse($result);
}

if ($_REQUEST['action'] === 'sendData' && isset($_REQUEST['data']) && is_array($_REQUEST['data'])) {
    $data = $_REQUEST['data'];
    $companyId = $_REQUEST['companyId'];
    $dealId = $_REQUEST['dealId'];

    $deleteContactsArray = $_REQUEST['deleteRowsData'];

    if (!empty($deleteRowsData)) {
        $deleteContacts = AddVerifyDealCardService::deleteContacts($deleteContactsArray);
    }

    $result = AddVerifyDealCardService::addContacts($data, $companyId, $dealId);

    __CustomEndJsonResponse($result);
}

die();
