<?php
use Local\Integrations\SigmaToSed;

require_once('/home/bitrix/www/local/php_interface/config/constants.php');

ini_set('max_execution_time', '0');
ini_set('display_errors', 'on');

define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);

$_SERVER["DOCUMENT_ROOT"] = CS_PATH_BITRIX_ROOT;
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");


$closeTasks = new SigmaToSed\TaskManager();
$closeTasks->Execute();
