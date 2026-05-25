<?php

const NO_KEEP_STATISTIC = 'Y';
const NO_AGENT_STATISTIC = 'Y';
const NO_AGENT_CHECK = true;
const PUBLIC_AJAX_MODE = true;
const DisableEventsCheck = true;

$siteID = isset($_REQUEST['site']) ? mb_substr(preg_replace('/[^a-z0-9_]/i', '', $_REQUEST['site']), 0, 2) : '';

if ($siteID !== '') {
    define('SITE_ID', $siteID);
}

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Crm\StatusTable;
use Bitrix\Main\Loader;

header('Content-type: application/json');

try {
    if (!Loader::includeModule('crm')) {
        die();
    }
} catch (Exception) {
    die();
}

try {
    $statusList = StatusTable::getList(
        [
            'filter' => ['=ENTITY_ID' => 'SOURCE'],
            'select' => ['STATUS_ID', 'NAME'],
        ]
    )->fetchAll();
} catch (Exception) {
    die();
}

$flatStatuses = [];
foreach ($statusList as $status) {
    $flatStatuses[$status['STATUS_ID']] = $status['NAME'];
}

echo json_encode($flatStatuses);