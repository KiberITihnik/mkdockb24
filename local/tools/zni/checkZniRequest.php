<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
if(CModule::IncludeModule('crm')){
    global $USER;
    $dealProvider = new CCrmDeal(false);
    $deal = $dealProvider->GetByID($_POST['dealId']);
    if($deal['CATEGORY_ID'] === '2'){
        $USER->GetID() === $deal['ASSIGNED_BY_ID']?$result = 1:$result = 0;
    }
    if($deal['STAGE_ID'] === 'C2:LOSE')$result = 0;
    echo $result;
}