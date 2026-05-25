<?php
use Local\Integrations\Dashboard;

ini_set('max_execution_time', '0');
ini_set('memory_limit','2048M');

define("NOT_CHECK_PERMISSIONS", true);

define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);

define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);

define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);


$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

$instance = new Dashboard\DashboardExport();
$instance->execute();

//  Cron bitrix start:
//  00 ? * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runExportToDashboard.php > /home/bitrix/www/local/log/integrations/dashboard/exportToDashboard_`date +\%Y-\%m-\%d`.log
//  Tested and estimated time of work: 6-10 min

