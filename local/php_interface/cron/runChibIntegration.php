<?php
use Local\Integrations\ChIB\ChibIntegration;

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

var_dump('файл запустился');

$chib = new ChibIntegration();
$result = $chib->postCurlTokenChib();
var_dump('Получен токен = ' . $result);

//каждые сутки в 00:00
//  Cron bitrix start:
//  0 0 * * *    /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runChibIntegration.php > /home/bitrix/www/local/log/uploads/chib/log/chibToken_$(date +\%Y-\%m-\%d\ \%H-\%M).log
