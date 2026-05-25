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

Lib\Agent\Deal\IntermediateResponse::runAgent();