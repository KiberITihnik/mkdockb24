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
    'EE_BFL'            => 100,
    'EE_RVS'            => 10,
    'EE_KAS'            => 10,
    'EE_LGO'            => 10,
    'EE_TBPK'           => 10,
    'MUP_VK_KORKINO'    => 10, // МУП "Водоканал-Коркино"
    'EE_KIT'            => 10,
	'EE_KMP1'           => 1,
	'EE_KMP2'           => 2,
    'EE_AMP'            => 1,
    'OOO_UK_5_KGO'      => 10, // ООО "УК-5 КГО"
    'EE_VGO'            => 10,
    'EE_SGO'            => 5,
    'EE_MUPBALIK'       => 10,
    'EE_KSZGO'          => 10,
    'EE_YKZABOTA'       => 2,
    'TE_BFL'            => 50,
    'NOVOYEZHKKH'       => 5,
    'PARTNER'           => 10,
    'ZHUK_KGO'          => 5, // ЖУК КГО (Содержание жилья и т.п.)
    'KOPEYSK_TZH'       => 2, // УК-10 КОПЕЙСК-ЦЕНТР (Содержание жилья и т.п.)
    'UKIKO'             => 5,
    'NEW_SERVICE'       => 5,
    'MUP_MEZHEVOY'      => 5, // МУП ЖКХ Межевой
    'SK_OTOPLENIYE'     => 5, // Сервисная компания (Отопление)
	'SCOUT' 			=> 5, // УК Скаут (Комплексное обслуживание)
    'MUP_DLGDRVNSKVV'   => 5, // МУП ДолгодеревенскоеВиВ (ХВС,ВО)
];

$provider = strtoupper(trim(htmlspecialcharsbx($argv[1])));

$isValidProvider = in_array($provider, array_keys($PROVIDERS));
if (!$isValidProvider) die("The provider: $provider, is not valid...".PHP_EOL);

$upload = new Local\Uploads\Fl\FlUploadService($provider, $parts = $PROVIDERS[$provider]);
$upload->execute();


//  Cron bitrix start:

// # Обновление ЭЭ ФЛ 'EE_BFL' [FL.csv] из папки /local/intdb
// 00 23 * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runUploadFl.php EE_bfl > /home/bitrix/www/local/log/uploads/fl/ee_bfl/log/upload_`date +\%Y-\%m-\%d`.log
// # Max_TimeWork: ?? min

