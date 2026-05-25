<?php
define("NOT_CHECK_PERMISSIONS", true);
define("TOKEN", 'oD61C8I7pd');
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");

//echo "<pre>"; print_r($_POST); echo "</pre>";
if($_POST['ls'] && $_POST['token'] === TOKEN) {
    CModule::IncludeModule("crm");
    $company = CCrmCompany::GetList([], ['UF_CRM_1624979509' => $_POST['ls'], 'CHECK_PERMISSIONS' => 'N'], ['UF_*'], false);

    $arResComp = [];
    while ($itemCompany = $company->Fetch()) {
        $arResComp[] = $itemCompany;

    }
    if(!empty($arResComp)){
        echo json_encode($arResComp);
    }else{
        echo 'N';
    }

}