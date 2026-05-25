<?php
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

$response = new autoresponse\AutoResponse();



if($_REQUEST['id'] && $_REQUEST['save'] == 'N'){
    $id = $_REQUEST['id'];
  //  $response::baclog($_REQUEST, '$_REQUEST');
    $response::SearchDeal($id);
}
if($_REQUEST['ID'] && $_REQUEST['save'] == 'Y'){
    $param = [
        'ID'=>$_REQUEST['ID'],
        'EMAIL_TEXT'=>$_REQUEST['EMAIL_TEXT'],
        'EMAIL'=>$_REQUEST['EMAIL'],
        'duble'=>$_REQUEST['duble']

    ];
    $response::SaveMailTable($param);
}
if($_REQUEST['ID'] && $_REQUEST['search'] == 'Y'){

    $response::baclog($_REQUEST, '$_REQUEST');
    $id = $_REQUEST['ID'];
    $response::SearchMailTable($id);
}



