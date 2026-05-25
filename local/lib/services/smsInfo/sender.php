<?php
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/local/lib/services/smsInfo/SmsInfo/SmsInfo.php");

$smsInfo = new Local\services\smsInfo\SmsInfo\SmsInfo();
//global $SMS_PARAMS;

$paramRequest = $_REQUEST;
//$smsInfo::baclog($paramRequest, 'SMS_PARAMS');
if(
    isset($paramRequest['token']) &&
    isset($paramRequest['ID']) &&
    $paramRequest['token'] === $smsInfo::token
){
  //  $smsInfo::baclog($paramRequest, '$paraRequest 2 ');
    $smsInfo::addCommentDeal($paramRequest['ID'], $paramRequest['text']);
}
if($paramRequest['idcomp']){
    $smsInfo::CompanyID($paramRequest['idcomp']);
}


?>