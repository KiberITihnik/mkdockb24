<?php
use Local\Integrations\DealAutoAnswer;

require_once('/home/bitrix/www/local/php_interface/config/constants.php');

ini_set('max_execution_time', '0');
ini_set('display_errors', 'on');

define("NOT_CHECK_PERMISSIONS", true);

define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);

define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);

define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);


$_SERVER["DOCUMENT_ROOT"] = CS_PATH_BITRIX_ROOT;
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");


$obAnswer = new DealAutoAnswer\DealAutoAnswer();
$obAnswer->execute();

//  Cron bitrix start:
//  00 ? * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runDealAutoAnswer.php > /home/bitrix/www/local/log/integrations/dealautoanswer/runDealAutoAnswer_`date +\%Y-\%m-\%d`.log
//  Tested and estimated time of work: ???? min

