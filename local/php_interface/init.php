<?php
define('STOP_STATISTICS', true);
if (file_exists(__DIR__ . "/vendor/autoload.php")) {
    require_once __DIR__ . "/vendor/autoload.php";
}

use Bitrix\Main;

ini_set("memory_limit","10240M");
ini_set("date.timezone","Asia/Yekaterinburg");

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/config/constants.php');


CModule::AddAutoloadClasses(
    '', // не указываем имя модуля
    array(
        'bizproc' => '/local/php_interface/class/bizproc.php',
        'UfChangeControl' => '/local/php_interface/class/ufChangeControl.php',
    )
);

Bitrix\Main\Loader::registerAutoLoadClasses(null, [
    'Local\\Integrations\\BitrixToVostok\\VostokIntegration' => '/local/lib/Integrations/BitrixToVostok/VostokIntegration.php',

    'Local\\Tools\\WebService\\SoapClientService' => '/local/lib/tools/webservice/soapclientservice.php',
    'Local\\Tools\\WebService\\CurlWebService' => '/local/lib/tools/webservice/curlwebservice.php',

    'Local\\Tools\\DB\\PostgreSqlConnection' => '/local/lib/tools/dbconnections/postgresqlconnection.php',
    'Local\\Tools\\DB\\PostgreSqlHelper' => '/local/lib/tools/dbconnections/postgresqlhelper.php',
    'Local\\Tools\\DB\\PostgreSqlResult' => '/local/lib/tools/dbconnections/postgresqlresult.php',

    'Local\\Services\\BovidSlider\\BovidSliderService' => '/local/lib/services/bovidslider/bovidsliderservice.php',
]);

$includePath = $_SERVER['DOCUMENT_ROOT'] . '/local/php_interface/include/';
$arLibs = [
    $includePath.'autoloadclass.php',
    $includePath.'agents.php',
    $includePath.'functions.php',
    $includePath.'events.php',
    $includePath.'js.php',
];
foreach ($arLibs as $lib)
{
    if (file_exists($lib)) {
        require_once ($lib);
    }
}


//$eventManager = Main\EventManager::getInstance();
//$eventManager->AddEventHandler("tasks", "OnBeforeTaskUpdate", Array("Critical_task", "OnTaskCritical"));

//########################### если задача ключевая нельзя менять срок и отключать ключевую задачу################################
class Critical_task
{
   public static function OnTaskCritical($id,$arFields,$data){
        global $APPLICATION;
        global $USER;
	if($arFields["STATUS"]){
            return true;
        }
        if($USER->IsAdmin()){}else{
            if($data['UF_AUTO_273971825114'] == '1'){
                if($data['UF_AUTO_273971825114'] != $arFields['UF_AUTO_273971825114']){
                    $APPLICATION->throwException("Вы не можете изменить крайний срок и признак ключевой задачи!");
                    return false;
                }
                if($data['DEADLINE'] != $arFields['DEADLINE']){
                    $APPLICATION->throwException("Вы не можете изменить крайний срок и признак ключевой задачи!");
                    return false;
                }
            }
        } 
    }
}

// -------------- Вакцинация covid19 -------------------
$asset = Bitrix\Main\Page\Asset::getInstance();

if (CSite::InDir('/stream/')) {
   // $asset->addString('<script>BX.ready(function () { BX.Covid19.addSidebarBlock(); });</script>');
}
// --------------


require('/home/bitrix/www/local/php_interface/class/tabsubscribe.php');

require('/home/bitrix/www/local/lib/features/ELS/events.php');
require('/home/bitrix/www/local/lib/features/ELS/companyUpdate.php');
require('/home/bitrix/www/local/lib/features/ELS/dealsUpdate.php');


//send-massenger-nodocs
if($_REQUEST['taskID'] && $_COOKIE['idTask'.$_REQUEST['taskID']] == 'Y'){
    require('/home/bitrix/www/local/send-massenger-nodocs/event/check_event.php');
}
//end send-massenger-nodocs

//require dirname(__FILE__) . '/include/autoload.php';
require dirname(__FILE__) . '/include/constants.php';
