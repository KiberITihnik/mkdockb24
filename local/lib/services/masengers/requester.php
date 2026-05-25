<?php
namespace SendMassengers;
use Bitrix\Main\Application;

define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

$request = Application::getInstance()->getContext()->getRequest()->getValues();
if($request['send_method'] == 'sms' && check_bitrix_sessid()){
    $send = [
        'send_method' => $request['send_method'],
        'idDeal' => $request['idDeal'],
        'phone' => $request['phone'],
        'message' => $request['message'],
        'api_key' => 'bitrnotify'
    ];
    echo \SendMassengers\Massengers::SendSms($send);
}