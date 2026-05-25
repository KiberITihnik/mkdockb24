<?php

use Local\Services\Unisender\TimelineRecord;
use Local\Services\Unisender\UnisenderMailing;

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

$user= 'sm_sdz';
$password='smart_dz_74';
$ident='10.88.66.10:1521/dbia.ad.uralsbyt.ru';

try {
    $unisenderMailing = new UnisenderMailing($user, $password, $ident);

    //$data = $unisenderMailing->getFeedbackHistory('08', '19');
    // 1. Данные за месяц
    //$data = $unisenderMailing->getFeedbackHistory(null, '08');

    // 2. Данные за месяц год
    //$data = $unisenderMailing->getFeedbackHistory(null, '08', '2025');

    // 3. Данные с 19 по 15 августа 2024
    //$data = $unisenderMailing->getFeedbackHistory(null, null, null, '2025-08-19', '2025-09-24');

    $yesterday = new DateTime('yesterday');
    $day = $yesterday->format('d');
    $month = $yesterday->format('m');
    $year = $yesterday->format('Y');

    // 4. Данные за 19 сентября 2025
    $data = $unisenderMailing->getFeedbackHistory($day, $month, $year);
    //echo "Results for:\n";
    //print_r($data);

    if (!empty($data)) {
        foreach ($data as $item) {
            $timelineRecord = new TimelineRecord();
            $timelineRecord->processCompany($item);
        }
    } else {
        echo "данные из ШКД не получены ". "\n";
    }



} catch (\RuntimeException $e) {
    echo "An error occurred: " . $e->getMessage() . "\n";
}