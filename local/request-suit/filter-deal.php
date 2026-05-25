<?php
use \Bitrix\Main;
use \Bitrix\Crm;
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');
define("TOKENZED", 'Rtxcv45-ertbcvfre-4vgLVfd');

if($_REQUEST['tk'] == TOKENZED){
    $ardeal =[];
    $id = $_REQUEST['ID-PRIEMNOY'];
    if($_REQUEST['type']=='portal' || $_REQUEST['type']=='els_top'){
        $arSelect = [
            'UF_CRM_1615483178917',
            'UF_CRM_1618320132521',
            'UF_CRM_GROUP_THEME',
            'UF_CRM_1616509023760',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'COMMENTS',
            'COMPANY_ID',
            'DATE_CREATE',
            'STAGE_ID',
            'ID',
        ];
        $filter = array(
            'ID'=>$id,
            'CHECK_PERMISSIONS'=>'N',
            ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
            "!STAGE_ID"=>'WON',
        );
        dealSuitSearh($id,$filter, $arSelect);
    }elseif($_REQUEST['type']=='els' ){

        $company = CCrmCompany::GetList([],['UF_CRM_1624979509'=>$id,'CHECK_PERMISSIONS'=>'N'],['UF_*'],false);

        $arResComp = [];
        while($itemCompany = $company->Fetch())
        {
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['id'] = $itemCompany['ID'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['ls'] = $itemCompany['UF_CRM_1613818666735'];

        }

        foreach ($arResComp as $k=>$idClient){
            $arSelect = [];
          //  if($k == 120 || $k == 121){ }
                $filter[] = array(
                    'COMPANY_ID'=>$idClient['id'],
                    'CHECK_PERMISSIONS'=>'N',
                    ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
                    "!STAGE_ID"=>'WON',
                );
        }
        dealSuitSearhELS($id,$filter, $arSelect);
        die();
    }elseif($_REQUEST['type']=='phone'){
        $arSelect = [
            'UF_CRM_1615483178917',
            'UF_CRM_1618320132521',
            'UF_CRM_GROUP_THEME',
            'UF_CRM_1616509023760',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'COMMENTS',
            'COMPANY_ID',
            'DATE_CREATE',
            'STAGE_ID',
            'ID',
        ];
        $ORfilter = createPhoneFilter($id);
        $filter = array(
            'CHECK_PERMISSIONS'=>'N',
            ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
            "!STAGE_ID"=>'WON',
            $ORfilter
        );
        dealSuitSearh($id,$filter, $arSelect);
        die();
    }elseif($_REQUEST['type']=='suit'){
        $arSelect = [
            'UF_CRM_1615483178917',
            'UF_CRM_1618320132521',
            'UF_CRM_GROUP_THEME',
            'UF_CRM_1616509023760',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'COMMENTS',
            'COMPANY_ID',
            'DATE_CREATE',
            'STAGE_ID',
            'ID',
        ];
        $afilter = array(
            'UF_CRM_1618320132521'=>$id,
            'CHECK_PERMISSIONS'=>'N',
            ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
            "!STAGE_ID"=>'WON',
        );

        dealSuitSearh($id,$afilter, $arSelect, 'Y');
        die();
    }else{
        $arSelect = [
            'UF_CRM_1615483178917',
            'UF_CRM_1618320132521',
            'UF_CRM_GROUP_THEME',
            'UF_CRM_1616509023760',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'COMMENTS',
            'COMPANY_ID',
            'DATE_CREATE',
            'STAGE_ID',
            'ID',
        ];
        $filter = array(
            'UF_CRM_1618320132521'=>$id,
            'CHECK_PERMISSIONS'=>'N',
            ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
            "!STAGE_ID"=>'WON',

        );

        dealSuitSearh($id,$filter, $arSelect);
    }

}else if($_REQUEST['tk'] != TOKENZED){

    header('Location: https://uralsbyt.ru/');
    exit;
}

function createPhoneFilter($phone, $fieldCode = 'UF_CRM_1616509023760') {
    // Нормализуем номер - оставляем только цифры
    $cleanPhone = preg_replace('/\D/', '', $phone);

    $filters = [];

    // Вариант 1: Поиск по полному номеру (если в базе тоже только цифры)
    $filters[] = [$fieldCode => $cleanPhone];

    // Вариант 2: Поиск по последним 10 цифрам (без 7)
    if (strlen($cleanPhone) >= 10) {
        $last10 = substr($cleanPhone, -10);
        $filters[] = [$fieldCode => '%' . $last10 . '%'];
    }
    // Вариант 3: Поиск по последним 7 цифрам
    if (strlen($cleanPhone) >= 7) {
        $last7 = substr($cleanPhone, -7);
        $filters[] = [$fieldCode => '%' . $last7 . '%'];
    }

    // Вариант 4: Поиск по исходному формату
    $filters[] = [$fieldCode => '%' . $phone . '%'];

    return ['LOGIC' => 'OR'] + $filters;
}

function dealSuitSearhELS($id,$afilter, $arSelect, $stop=false){
    $arResdeal = [];
    $i=0;
    //baclog($afilter, '$afilter 25 ============');
    foreach ($afilter as $filter){
        $deal = CCrmDeal::GetList(array(), $filter, $arSelect);


        $ch = -1;
        while ($arDealRes = $deal->Fetch()) {
            $i++;
            $ch++;
            $arResdeal[$ch] = $arDealRes;
            foreach ($arResdeal[$ch] as $kk=> $dr){
                if($kk == 'COMMENTS'){
                    $arResdeal[$ch][$kk] = str_replace(array("\r\n", "\r", "\n"), '',  strip_tags($dr));
                }else{
                    if(isset($dr)){
                        $arResdeal[$ch][$kk] = $dr;
                    }
                }
            }

            $yvalue= 55;
            $arSelectTheme = Array("ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM","PROPERTY_*");//IBLOCK_ID и ID обязательно должны быть указаны, см. описание arSelectFields выше
            $arFilterTheme = Array("IBLOCK_ID"=>IntVal($yvalue), "=ID"=>$arResdeal[$ch]['UF_CRM_THEME_OBRASHCHENIYA']);
            $res3 = CIBlockElement::GetList(Array(),  $arFilterTheme, false, Array("nPageSize"=>1), $arSelectTheme);

            while($ob = $res3->GetNextElement()){
                $arFields = $ob->GetFields();
                $arProps = $ob->GetProperties();

                $arResdeal[$ch]['THEME'] = $arFields;
                $arResdeal[$ch]['THEME']['PROP'] = $arProps;
            }

            $company = CCrmCompany::GetList([],['ID'=>$arResdeal[$ch]['COMPANY_ID'],'CHECK_PERMISSIONS'=>'N'],['UF_*'],false);
            while($itemCompany = $company->Fetch())
            {
                $arResdeal[$ch]['COMPANY'] = $itemCompany['UF_CRM_1624979509'];

            }
        }
    }

    if($i >= 1){

        $jsonarResdeal =  json_encode($arResdeal );

        if (json_last_error() != JSON_ERROR_NONE) {
            printf("JSON Error: %s", json_last_error_msg());
            baclog( json_last_error_msg(), 'json_last_error_msg()============');
        }

        echo $jsonarResdeal;


        exit();
    }
}

function dealSuitSearh($id,$afilter, $arSelect, $stop=false){

    $deal = CCrmDeal::GetList(array(), $afilter, $arSelect);

    $arResdeal = [];
    $i=0;
    $ch = -1;
    // baclog($afilter, '$afilter dealSuitSearh ============');
    while ($arDealRes = $deal->Fetch())
    {
        $i++;
        $ch++;
        $arResdeal[$ch] = $arDealRes;

        foreach ($arResdeal[$ch] as $kk=> $dr){
            if($kk == 'COMMENTS'){
                $arResdeal[$ch][$kk] = str_replace(array("\r\n", "\r", "\n"), '',  strip_tags($dr));
            }else{
                if(isset($dr)){
                    $arResdeal[$ch][$kk] = $dr;
                }
            }
        }

        if($_REQUEST['type']=='portal' || $_REQUEST['type']=='els_top' || $_REQUEST['type']=='els' || $_REQUEST['type']=='phone'){
            $yvalue= 55;
            $arSelectTheme = Array("ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM","PROPERTY_*");//IBLOCK_ID и ID обязательно должны быть указаны, см. описание arSelectFields выше
            $arFilterTheme = Array("IBLOCK_ID"=>IntVal($yvalue), "=ID"=>$arResdeal[$ch]['UF_CRM_THEME_OBRASHCHENIYA']);
            $res3 = CIBlockElement::GetList(Array(),  $arFilterTheme, false, Array("nPageSize"=>1), $arSelectTheme);

            while($ob = $res3->GetNextElement()){

                $arFields = $ob->GetFields();
                $arProps = $ob->GetProperties();

                $arResdeal[$ch]['THEME'] = $arFields;
                $arResdeal[$ch]['THEME']['PROP'] = $arProps;
            }
        }
        if($_REQUEST['type']=='portal' || $_REQUEST['type']=='phone' || $_REQUEST['type']=='els'){
            // baclog($arResdeal[$ch]['COMPANY_ID'], 'COMPANY_ID ============');
            $company = CCrmCompany::GetList([],['ID'=>$arResdeal[$ch]['COMPANY_ID'],'CHECK_PERMISSIONS'=>'N'],['UF_*'],false);
            while($itemCompany = $company->Fetch())
            {
                $arResdeal[$ch]['COMPANY'] = $itemCompany['UF_CRM_1624979509'];

            }
        }

    }
    if($i >= 1){
        //  baclog( $arResdeal, '$jsonarResdeal============');
        $jsonarResdeal =  json_encode($arResdeal );

        if (json_last_error() != JSON_ERROR_NONE) {
            printf("JSON Error: %s", json_last_error_msg());
            baclog( json_last_error_msg(), 'json_last_error_msg()============');
        }
        // baclog( $jsonarResdeal, '$jsonarResdeal============');
        echo $jsonarResdeal;


        exit();
    }
    if($i == 0 && $stop !='Y'){
        $arSelect = [];
        $afilter = array(
            'UF_CRM_1618320132521'=>$id,
            'CHECK_PERMISSIONS'=>'N',
            ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime('-10 days')),
            "!STAGE_ID"=>'WON',
        );

        dealSuitSearh($id,$afilter, $arSelect, 'Y');
    }else{
        echo json_encode('N');
    }

}
function baclog($arResIblock, $nameLog=null){

    $log = "\n------------------------\n";
    $log .= print_r($arResIblock, 1);
    $log .= "\n------------------------\n";
    file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/upload/testDuble_'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
        FILE_APPEND);
}

function safe_json_encode($value){
    if (version_compare(PHP_VERSION, '5.4.0') >= 0) {
        $encoded = json_encode($value, JSON_PRETTY_PRINT);
    } else {
        $encoded = json_encode($value);
    }
    switch (json_last_error()) {
        case JSON_ERROR_NONE:
            return $encoded;
        case JSON_ERROR_DEPTH:
            return 'Maximum stack depth exceeded'; // or trigger_error() or throw new Exception()
        case JSON_ERROR_STATE_MISMATCH:
            return 'Underflow or the modes mismatch'; // or trigger_error() or throw new Exception()
        case JSON_ERROR_CTRL_CHAR:
            return 'Unexpected control character found';
        case JSON_ERROR_SYNTAX:
            return 'Syntax error, malformed JSON'; // or trigger_error() or throw new Exception()
        case JSON_ERROR_UTF8:
            $clean = utf8ize($value);
            return safe_json_encode($clean);
        default:
            return 'Unknown error'; // or trigger_error() or throw new
            Exception();
    }
}


function utf8ize($mixed) {
    if (is_array($mixed)) {
        foreach ($mixed as $key => $value) {
            $mixed[$key] = utf8ize($value);
        }
    } else if (is_string ($mixed)) {
        return utf8_encode($mixed);
    }
    return $mixed;
}