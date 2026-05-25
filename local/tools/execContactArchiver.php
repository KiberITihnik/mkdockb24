<?php

// 00 09 14 12 * /usr/bin/php -dzend.enable_gc=1 -dmemory_limit=-1 -f /home/bitrix/www/local/tools/contactsToArchive.php 185911 > /home/bitrix/www/local/log/contacts_to_archive/result.log &

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/lib/Service/ContactArchiver.php');

$jsonConfig = base64_decode($argv[1], true);
if (empty($jsonConfig)) die();

$config = json_decode($jsonConfig, true);
if (empty($config)) die();

try {
    \Local\Service\ContactArchiver::start($config['START_ID'], $config['END_ID'], $config['PART']);
} catch (Exception $e) {
    die($e->getMessage());
}

\CMain::FinalActions();