<?php
define('STOP_STATISTICS', true);
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

require_once('config.php');


if($_REQUEST['status']=='get' && (int)$_REQUEST['parent']>0) {
    $id = $_REQUEST['parent'];
    $type = $_REQUEST['parent_type'];

    \Bitrix\Main\Loader::includeModule('crm');
    $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);

    $arFilter = [];
    if($type=='els'){
        $arFilter = [PARENT_ID => $id];
    }elseif($type=='company'){

        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);

        $obItemLocal = $factory->getItem($id);
        $arResultLocal = $obItemLocal->getCompatibleData();
        
        if($arResultLocal['UF_CRM_1613818666735']=='Технический ЛС') {
            $arFilter = ['=UF_CRM_1613818666735' => 'Технический ЛС'];
        }else{
            echo json_encode(['error'=>1]);
            die();
        }
    }
    
    
    $items = $factory->getItems(array(
        'select' => ['*'],
        'filter' => $arFilter,
    ));
    $arCompanyData = [];
    foreach($items as $item)
    {
        $arResult = $item->getCompatibleData();
        $arCompanyData[] = $arResult['UF_CRM_1614705167584'];
    }


    if($arCompanyData) {
        $obEnum = new \CUserFieldEnum;
        $rsEnum = $obEnum->GetList(array(), array("USER_FIELD_NAME" => 'UF_CRM_1614705167584'));

        $enum = array();
        while ($arEnum = $rsEnum->Fetch()) {
            $enum[$arEnum["ID"]] = $arEnum["VALUE"];
        }
        //file_put_contents("/home/bitrix/www/local/log/test23.log", "enum" . print_r($enum, true) . PHP_EOL, FILE_APPEND);

        $codes = [];
        $codesBuffer = [];
        foreach ($arCompanyData as $key => $value) {
            $codes[$value] = $enum[$value];
            $codesBuffer[$enum[$value]] = $value;
        }
        //file_put_contents("/home/bitrix/www/local/log/test23.log", "codes" . print_r($codes, true) . PHP_EOL, FILE_APPEND);
        //file_put_contents("/home/bitrix/www/local/log/test23.log", "codesBuffer" . print_r($codesBuffer, true) . PHP_EOL, FILE_APPEND);

        $data = [];
        if ($codes) {
            $res = CIBlockElement::GetList(
                ['ID' => 'ASC'],
                ['IBLOCK_ID' => IBLOCK_ID, 'PROPERTY_KODUSLUGI' => $codes, 'PROPERTY_AKTUALNOST'=>IBLOCK_KODUSLUGI_AKTUALNOST_YES],
                false,
                [],
                ['ID', 'IBLOCK_ID', 'NAME', 'PROPERTY_KODUSLUGI']
            );
            while ($row = $res->Fetch()) {
                //file_put_contents("/home/bitrix/www/local/log/test23.log", "row" . print_r($row, true) . PHP_EOL, FILE_APPEND);

                $data[$codesBuffer[$row['PROPERTY_KODUSLUGI_VALUE']]] = $row['NAME'];
            }
        }
        //file_put_contents("/home/bitrix/www/local/log/test23.log", "data" . print_r($data, true) . PHP_EOL, FILE_APPEND);

        if($data){
            echo json_encode($data);
        }else{
            echo json_encode(['error'=>1]);
            die();
        }
    }else{
        echo json_encode(['error'=>1]);
        die();
    }
}