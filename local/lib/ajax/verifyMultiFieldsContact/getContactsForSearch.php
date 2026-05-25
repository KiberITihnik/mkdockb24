<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/local/lib/ajax/common_header.php");
use Local\Services\VerifyMultiFieldsContact\SearchContactService;
use Bitrix\Main\Loader;

$startTime = microtime(true);

if (!Loader::includeModule('crm') || !Loader::includeModule('highloadblock')) {
    echo json_encode(array());
    exit();
}

if (isset($_POST['char']) && strlen($_POST['char']) >= 3) {
    $char = $_POST['char'];

    $contactService = new SearchContactService();
    $contacts = $contactService->getContacts($char);

    if (!empty($contacts)) {
        $contacts = $contactService->addVerificationInfo($contacts);
        echo \Bitrix\Main\Web\Json::encode($contacts);
    } else {
        echo json_encode(array());
    }
} else {
    echo json_encode(array());
}

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_after.php");
?>
