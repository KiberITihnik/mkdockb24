<?php
use Local\Uploads\Ratings;

ini_set('max_execution_time', '0');

define("NOT_CHECK_PERMISSIONS", true);

define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);

define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);

define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);


$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

$instance = new Ratings\RatingUploadService();
$instance->execute();

//  Cron bitrix start:
//  00 3 * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runUploadRatings.php > /home/bitrix/www/local/log/uploads/ratings/log/upload_`date +\%Y-\%m-\%d`.log
