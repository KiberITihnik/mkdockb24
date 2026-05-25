<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

if(isset($_GET['companyId'])){
    $company = CCrmCompany::GetList([],['ID'=>$_GET['companyId']],['UF_*'],false)->Fetch();
    $code = intval(preg_replace( '/[^0-9]/', '', $company['UF_CRM_1613911308229']));
    $devisionCode = '';
    switch ($code){
        case 201:
            $devisionCode = 'OSE201';
            break;
        case 202:
            $devisionCode = 'OSE202';
            break;
        case 204:
            $devisionCode = 'OSE204';
            break;
        case 205:
            $devisionCode = 'OSE205';
            break;
        case 216:
            $devisionCode = 'OSE216';
            break;
    }
    $client = new SoapClient("http://10.78.0.134/gis_fl/ws/FLLKExchange.1cws?wsdl");

    $dates = $client->__soapCall("get_list_date", array(array(
        "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
        "DivisionCode" => $devisionCode,
        "task_res" => 0,
        'type' => 0,
        'type_code' => (string)$_GET['code']
    )));


    foreach ($dates->return->datetable as $dateObject){
        $date = new DateTime();
        $date = $date->setTimestamp(strtotime($dateObject->plan_date));
        $date = $date->format('j/n');
        $datesArray[] = $date;
    }
    $listPU = $client->__soapCall("get_list_pu", array(array(
        "LSNumber" => $company['UF_CRM_1617876309'].$company['UF_CRM_1613818666735'],
        "DivisionCode" => $devisionCode,
        "task_res" => 0,
        'type' => 0,
        'type_code' => (string)$_GET['code']
    )));
	$arlistPU = $listPU->return;
    if(!$arlistPU){
        $listPURes = [
            'values' => [],
            'style' => 'disable-popup-el'
        ];
    }else{
        $listPURes = [
            'values' => $arlistPU->putable->pu_number,
            'style' => ''
        ];
    }
    if(isset($listPU->return->putable->device_place) && $listPU->return->putable->device_place!==''){
        $position = [
            'values' => $listPU->return->putable->device_place,
            'select' => '',
            'input'  => 'disable-popup-el',
        ];
    }else{
        $position = [
            'values' => '',
            'select' => 'disable-popup-el',
            'input'  => '',
        ];
    }
    header('Content-type: application/json');
    echo json_encode(['company' => $company,'dates' => $datesArray,'listPU' => $listPURes,'position' => $position]);
    die();
}
header('Content-type: application/json');
echo json_encode(['company' => []]);
die();
