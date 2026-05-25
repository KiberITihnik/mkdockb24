<?php

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = "Y";
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(0);
@ignore_user_abort(true);

use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;

try {
    $includingResult = Loader::includeModule('crm');
} catch (LoaderException) {
    exit();
}
if (empty($includingResult)) exit();

$sptFactory = Container::getInstance()->getFactory(159);
$sptItem = $sptFactory->getItem($_REQUEST['DEAL_ID']);
try {
    $sptItem->set('UF_CRM_4_STATUS_VIEWED', true);
} catch (ArgumentException) {
    exit();
}
$sptItem->save();

CMain::FinalActions();