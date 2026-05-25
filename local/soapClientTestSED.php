<?php
$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = "Y";
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(300);
@ignore_user_abort(true);

use Local\Integrations\Tools;
const WS_METOD_NAME = 'CreateinDoc_1';      // CreateinDoc
const WS_HOST_URL = 'http://10.88.64.12:81/doc_work/ws/UES_DOC_B24';
const WS_WSDL_URL = WS_HOST_URL.'?wsdl';
const WS_LOCATION = WS_HOST_URL.'/'.WS_METOD_NAME;

const WS_LOGIN = 'B24';
const WS_PASSW = '4X6V)7&3g9H%yL;R}/bTqFwgznSclKZ*S/,–{_Wz&7@6I';

try {
    $soapClient = new \SoapClient(WS_WSDL_URL,
        [
            'location' => WS_LOCATION,
            'login' => WS_LOGIN,
            'password' => WS_PASSW,
            'soap_version' => SOAP_1_2,
            'cache_wsdl' => WSDL_CACHE_NONE,
            'trace' => true,
            'features' => SOAP_USE_XSI_ARRAY_TYPE
        ]
    );
    $result = $soapClient->{WS_METOD_NAME}([]);
    $jsonResult = $result->return;

    $arDataResult = json_decode($jsonResult, true);
    echo $arDataResult;
}
catch (Exception $err)
{

}
CMain::FinalActions();