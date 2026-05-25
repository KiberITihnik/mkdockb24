<?php
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');
$client = new SoapClient("http://10.78.0.134/gis_fl/ws/FLLKExchange.1cws?wsdl");
//$code = '2';
$company = CCrmCompany::GetList([],['ID'=>1321936,"CHECK_PERMISSIONS" => "N"],['UF_*'],false)->Fetch();
$deal = CCrmDeal::GetList([],['ID'=>2140229,"CHECK_PERMISSIONS" => "N"],['UF_*'],false)->Fetch();
$codedev = intval(preg_replace( '/[^0-9]/', '', $company['UF_CRM_1613911308229']));
$devisionCode = '';
switch ($codedev){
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
$listPU = $client->__soapCall("get_list_pu", array(array(
        "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
        "DivisionCode" => $devisionCode,	
        "task_res" => 0,
        'type' => 0,
        'type_code' => '2'
    )));
$putable = [
        'pu_number' => '',
        'position_guid' => ''
    ];
//var_dump($listPU->return->positiontable);
if($code == '3')
	{if($listPU->return->positiontable!==NULL){
		$putable = ['position_guid'=>$listPU->return->positiontable->position_guid,'pu_number' => ''];}}
		
	else{
		if($listPU->return->putable!==NULL){
	$putable = $listPU->return->putable;}}

//$date = date_create();
var_dump($putable);
/*date_timestamp_set($date, strtotime(str_replace('/','-',$deal['UF_CRM_1621840742443'])));
echo date_format($date, 'Y-m-d H:i:s');
$job = $client->__soapCall("CreateJob", [ [
        'incoming' => [
            'LSNumber' => '226382550000',
            'DivisionCode' => 'OSE216',
            'task_res' => 0,
            'type' => 0,
            'type_code' => $code,
            'plan_date' => date_format($date, 'Y-m-d H:i:s'),
            'number_phone' => $deal['UF_CRM_1616509023760'],
            'putable' => $putable
        ],
    ]]);*/

echo '<pre>';
//print_r($job->return->task_number);
/*print_r($job->return->isError);
/*echo '<pre>';
print_r($job->return->error);
    if($job->return->isError==1){
		echo ' MISTAKE ';
		print_r($job->return->error);
        \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => $job->return->error,
                'SETTINGS' => array('HAS_FILES' => 'N'),
                'AUTHOR_ID' => $USER->GetID(),
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => 919669))
            ));
        $updateField = [
			'UF_CRM_1621422867' => '326',
			'UF_CRM_1638188539707' => $job->return->error
        ];
        $dealProvider = new CCrmDeal(false);
        $dealProvider->Update(919669,$updateField);
    }else{
		echo ' SUCCESS ';
        \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => $job->return->task_number,
                'SETTINGS' => array('HAS_FILES' => 'N'),
                'AUTHOR_ID' => $USER->GetID(),
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => 2, 'ENTITY_ID' => 919669))
	));
		$updateField = [
            'UF_CRM_1638188539707' => $job->return->task_number
        ];
		$dealProvider = new CCrmDeal(false);
        $dealProvider->Update($_GET['dealID'],$updateField);
    }
	*/
/*$updateField = [
			//'UF_CRM_1621422867' => '326',
			'UF_CRM_1638188539707' => 'DEBUG'
        ];
        $dealProvider = new CCrmDeal(false);
        $dealProvider->Update($_GET['dealID'],$updateField);
		*/
?>


