<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

if(isset($_GET['dealId'])){
    $deal = CCrmDeal::GetByID($_GET['dealId']);
    $contact = CCrmContact::GetList([],['ID'=>$deal['CONTACT_ID']],[],false)->Fetch();
    header('Content-type: application/json');
    echo json_encode(['contact' => $contact]);
    die();
}

// возврат пустоты если ничего не сработало
header('Content-type: application/json');
echo json_encode(['sections' => []]);
die();
