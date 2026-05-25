<?php
/**
 * Replace with your document root path
 * @var string
 */
$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

define("NO_KEEP_STATISTIC", true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define("NOT_CHECK_PERMISSIONS",true);
define("BX_NO_ACCELERATOR_RESET", true);
define("DisableEventsCheck", true);
define("NO_AGENT_CHECK", true);

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(60);
@ignore_user_abort(true);

$zup = new \Local\Integrations\zup\ZupIntegration();
$zup->startIntegration();
$dth = new \Local\Integrations\zup\DelegationTaskHandler();
$dth->addToTaskHandler();
$dth->checkCurrentDelegatedTasks();

\CMain::FinalActions();
?>