<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

if(isset($_GET['companyId'])){
    $company = CCrmCompany::GetList([],['ID'=>$_GET['companyId']],['UF_*'],false)->Fetch()['UF_CRM_1614584657198'];
//    echo '<pre>';
//    print_r($company);
    header('Content-type: application/json');
    echo json_encode(['company' => $company]);
    die();
}

// возврат пустоты если ничего не сработало
header('Content-type: application/json');
echo json_encode(['company' => []]);
die();
