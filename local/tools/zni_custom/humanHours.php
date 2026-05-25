<?php

?>HELLO<?

echo 'ytllo';
sleep(5);

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

//CUtil::InitJSCore(array('window'));

global $USER;

if ( isset($_GET['dealID']) && isset($_GET['companyID']) ) {
    /*
    $company = CCrmCompany::GetList([],['ID'=>$_GET['companyID'],"CHECK_PERMISSIONS" => "N"],['UF_*'],false)->Fetch();
    $deal = CCrmDeal::GetList([],['ID'=>$_GET['dealID'],"CHECK_PERMISSIONS" => "N"],['UF_*'],false)->Fetch();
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
    $job = $client->__soapCall("CreateJob", [ [
        'incoming' => [
            "LSNumber" => $company['UF_CRM_1618837700008'].$company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $code,
            'plan_date' => date_format($date, 'Y-m-d H:i:s'),
            'number_phone' => $deal['UF_CRM_1616509023760'],
            'putable' => $putable
        ],
    ]]);
    if($job->return->isError==1){
        \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => 'Ошибка передачи заявки в Энергоучет!'.$job->return->error,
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
                'TEXT' => 'Номер заявки в Энергоучет: '.$job->return->task_number,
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
    */
} else {
    ?><script type="text/javascript">
        alert('huieuieihiueriuheiru');
        setTimeout(() => { console.log("мир"); }, 3000);
        var Dialog = new BX.CDialog({
            title: "Заголовок окна",
            head: 'Текст до формы',
            content: '<form method="POST" style="overflow:hidden;" action="/search/" id="searchform">\
                <textarea name="search" style="height: 78px; width: 374px;">Ищем много текста</textarea>\
                </form>',
            icon: 'head-block',
            resizable: true,
            draggable: true,
            height: '168',
            width: '400',
            buttons: ['<input type="submit" value="test" />', BX.CDialog.btnSave, BX.CDialog.btnCancel, BX.CDialog.btnClose]
        });
    </script><?
/*
    BX.ready(function(){
        BX.insertAfter(BX.create('span', {
           attrs: {
              className: 'task-view-button'
           },
           dataset: {
              aaa: 123
           },
           events: {
              click: BX.proxy(completeAction, this)
           },
           text: 'Завершить'
        }), completeButton);
     });
*/

    echo 'Some text';
    sleep(3);
    confirm('It is me!');
}
