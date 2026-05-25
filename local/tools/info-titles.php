<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
/*$iblockProvider = new \CIBlockElement(false);
$arFilter = [
    'IBLOCK_ID' => 51
];
$result = $iblockProvider->GetList(array(), $arFilter, false, false, ['IBLOCK_ID','*','ID','PROPERTY_144']);
while ($rows = $result->Fetch()) {
    $resultTitles['TITLES'][$rows['NAME']] = $rows['PROPERTY_144_VALUE'];
}*/
if(isset($_GET['dealID'])){
    if(CModule::IncludeModule('crm')){
        $deal = \CCrmDeal::GetByID($_GET['dealID']);
        $resultTitles['dealCategory'] = $deal['CATEGORY_ID'];
        $resultTitles['dealStage'] = $deal['STAGE_ID'];
        $resultTitles['dealCreated'] = $deal['CREATED_BY_ID'];
    }
}

/*$resultPopupsDB = $iblockProvider->GetList(array(), ['IBLOCK_ID' => 56], false, false, ['IBLOCK_ID','NAME','ID','PROPERTY_177','PROPERTY_178']);
while ($resultPopups = $resultPopupsDB->Fetch()) {
    $resultTitles['POPUPS'][$resultPopups['PROPERTY_177_VALUE']] = $resultPopups['PROPERTY_178_VALUE'];
}*/







echo json_encode($resultTitles);