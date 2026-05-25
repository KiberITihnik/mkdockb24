<?php
define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Loader;
use Lib\Crm\Deal\AppealMPI;

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 3);
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

try {
    $processor = new AppealMPI($_SERVER['DOCUMENT_ROOT'] . '/upload/MPI/');
    $processor->process();
} catch (Exception $e) {
    Debug::writeToFile(date('[Y-m-d H:i:s] ') . $e->getMessage(), '', '/upload/MPI/' . date('d.m.Y') . '/log/processing.log');
}