<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

$iblockProvider = new \CIBlockElement(false);
$arFilter = [
    'IBLOCK_ID' => 108
];
$result = $iblockProvider->GetList(array(), $arFilter, false, false, ['IBLOCK_ID', '*', 'ID', 'PROPERTY_454']);
while ($rows = $result->Fetch()) {
    $resultTitles['TITLES'][$rows['NAME']] = $rows['PROPERTY_454_VALUE'];
    if (strpos($rows['NAME'], 'UF_CRM_6') === false)
        $newName = str_replace('UF_CRM', 'UF_CRM_6', $rows['NAME']);
    else
        $newName = $rows['NAME'];

    $resultTitles['TITLES'][$newName] = $rows['PROPERTY_454_VALUE'];
}

echo json_encode($resultTitles);