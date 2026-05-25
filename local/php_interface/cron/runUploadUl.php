<?php

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();


$PROVIDERS = [
    'BUL'       => 100,
    'NESK'      => 5,
    'ASKUTE'    => 10,
];

$provider = strtoupper(trim(htmlspecialcharsbx($argv[1])));

$isValidProvider = in_array($provider, array_keys($PROVIDERS));
if (!$isValidProvider) die("The provider: $provider, is not valid...".PHP_EOL);

$upload = new Local\Uploads\Ul\UlUploadService($provider, $parts = $PROVIDERS[$provider]);
$upload->execute();


//  Cron bitrix start:

// # Обновление ЮЛ 'ASKUTE' [askute_dataset.csv, askute_contacts.csv, askute_relations.csv] из папки /local/intdb
// 50 22 * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runUploadUl.php askute > /home/bitrix/www/local/log/uploads/ul/askute/log/upload_`date +\%Y-\%m-\%d`.log
// # Max_TimeWork: 5 min

