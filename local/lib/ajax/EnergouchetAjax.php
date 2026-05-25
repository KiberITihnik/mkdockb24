<?php

define("STOP_STATISTICS", true);
define("PUBLIC_AJAX_MODE", true);
define("NO_KEEP_STATISTIC", "Y");
define("NO_AGENT_STATISTIC", "Y");
define("DisableEventsCheck", true);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::includeModule('crm');
$params = json_decode(file_get_contents('php://input'));
$objCommentService = new Local\Integrations\BitrixToVostok\VostokIntegration();
$freeDates = $objCommentService->getCalendarFreeDates($params);
header('Content-type: application/json');
echo json_encode($freeDates);
?>