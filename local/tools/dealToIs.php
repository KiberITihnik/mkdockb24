<?php
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');
global $USER;

echo '<pre>';
var_dump($_GET);

if(isset($_GET['dealID']) && isset($_GET['companyID'])){
    $company = CCrmCompany::GetList([],['ID'=>$_GET['companyID'],"CHECK_PERMISSIONS" => "N"],['UF_*'],false)->Fetch();
    $deal = CCrmDeal::GetList([],['ID'=>$_GET['dealID'],"CHECK_PERMISSIONS" => "N"],['BEGINDATE', 'UF_*'],false)->Fetch();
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
    /*$code = '';
    switch ($deal['UF_CRM_1613758965076']){
        case '109':
            $code = '2';
            break;
        case '108': //Замена, установка в МКД ПУ заявка
             $code = '5';
             break;
        case '142':
             $code = '9';
             break;
        case '136':
             $code = '2';
             break;
        case '244':
             $code = '3';
             break;
        case '245':
             $code = '3';
             break;
        case '140':
             $code = '2';
             break;
        case '118':
             $code = '2';
             break;
     }*/
	
	$code = '';
    switch ($deal['UF_CRM_THEME_OBRASHCHENIYA']){
		case '3128954': //ИС ЭУ. Замена в МКД ПУ заявка
                        $code = '9';
                        break;
        case '3128951': //ИС ЭУ. Ввод в эксплуатацию прибора учета  установленного потребителем при этом прибор учета расчетный
                        $code = '2';
                        break;
        case '3098688': //ИС ЭУ. Настройка  времени в  ПУ МКД
                        $code = '7';
                        break;
        case '3128956': //ИС ЭУ. Проверка в МКД ПУ, в т.ч. Неисправность
                        $code = '8';
                        break;
		case '3140200': //ИС ЭУ. Установка в МКД ПУ заявка
                        $code = '3';
                        break;
		case '3140201': //ИС ЭУ. Настройка тарификатора в  ПУ МКД
                        $code = '6';
                        break;
		case '3140202': //ИС ЭУ. Восстановить пломбу после распломбировки (ПУ не выводился из расчетов)
                        $code = '1';
                        break;
		case '3140203': //ИС ЭУ. Ввод в эксплуатацию прибора учета установленного потребителем
                        $code = '4';
                        break;
        case '3283147': //ИС ЭУ. Поверка в МКД ПУ с истекшим МПИ заявка
                        $code = '5';
                        break;
    }
    $client = new SoapClient("http://10.78.0.134/gis_fl/ws/FLLKExchange.1cws?wsdl",array());
    $listPU = $client->__soapCall("get_list_pu", array(array(
        "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
        "DivisionCode" => $devisionCode,
        "task_res" => 0,
        'type' => 0,
        'type_code' => $code
    )));
    //$planDate = new DateTime();
    //$planDate = $planDate->setTimestamp(strtotime(str_replace('/','.',$deal['UF_CRM_1621840742443'])));
    if($deal['UF_CRM_1617651492475']=='null')$deal['UF_CRM_1617651492475'] = '';
    //$code = '9';

    $putable = [
        'pu_number' => '',
        'position_guid' => ''
    ];
	if($code == '3')
		{if($listPU->return->positiontable!==NULL){
			$putable = ['position_guid'=>$listPU->return->positiontable->position_guid,'pu_number' => ''];}}
	else{
		if($listPU->return->putable!==NULL){
		$putable = $listPU->return->putable;}}
	$date = date_create();
	date_timestamp_set($date, strtotime(str_replace('/','-',$deal['UF_CRM_1621840742443'])));
	$dateBegin = new DateTime($deal['BEGINDATE']);
	$test['incoming'] = [
            "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $code,
            'plan_date' => date_format($date, 'Y-m-d H:i:s'),
			'begin_date' => $dateBegin->format('Y-m-d H:i:s'),
            'number_phone' => $deal['UF_CRM_1616509023760'],
            'putable' => $putable,
            'request_number' => $deal['ID'], // номер обращения
            'comment' => $deal['UF_CRM_1615535331993']
			];			// Описание задачи для БэкОфиса
var_dump($test);
	//date_timestamp_set($date, strtotime(str_replace('/','-',$deal['BEGINDATE'])));
    $job = $client->__soapCall("CreateJob", [ [
        'incoming' => [
            "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $code,
            'plan_date' => date_format($date, 'Y-m-d H:i:s'),
			'begin_date' => $dateBegin->format('Y-m-d H:i:s'),
            'number_phone' => $deal['UF_CRM_1616509023760'],
            'putable' => $putable,
            'request_number' => $deal['ID'], // номер обращения
            'comment' => $deal['UF_CRM_1615535331993'] // Описание задачи для БэкОфиса
        ],
    ]]);
	//file_put_contents('/home/bitrix/www/local/Logs/dealToIs/test.log', print_r($job, true), FILE_APPEND);
    var_dump($job);

    if($job->return->isError==1){
        \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => 'Ошибка передачи заявки в Энергоучет!
                
                    [B]По причине -- [/B]'.$job->return->error,
                'SETTINGS' => array('HAS_FILES' => 'N'),
                'AUTHOR_ID' => $USER->GetID(),
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => $_GET['dealID']))
            ));
        $updateField = [
            'UF_CRM_1621422867' => '326'
        ];
        $dealProvider = new CCrmDeal(false);
        $dealProvider->Update($_GET['dealID'],$updateField);
    }else{
        \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => '[B]Номер заявки в Энергоучет: [/B]'.$job->return->task_number,
                'SETTINGS' => array('HAS_FILES' => 'N'),
                'AUTHOR_ID' => $USER->GetID(),
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => $_GET['dealID']))
            ));
	$updateField = [
            'UF_CRM_1638188539707' => $job->return->task_number
        ];
		$dealProvider = new CCrmDeal(false);
        $dealProvider->Update($_GET['dealID'],$updateField);
    }
}

