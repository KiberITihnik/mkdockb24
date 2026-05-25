<?php
define("STOP_STATISTICS", true);
define("PUBLIC_AJAX_MODE", true);
define("NO_KEEP_STATISTIC", "Y");
define("NO_AGENT_STATISTIC", "Y");
define("DisableEventsCheck", true);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::includeModule('tasks');

if ($_REQUEST["TASK_ID"]) {
    $strTask = $_REQUEST["TASK_ID"];
    $arrTaskStr = explode('_', $strTask);
    if (count($arrTaskStr) > 2 || $arrTaskStr[0] !== 'TASK') {
        return true;
    }
    $objCommentService = new Local\Integrations\Tools\Comments\CommentService();
    $objCommentService::onExcludeSystemTaskComments($strTask);
    return true;
}
