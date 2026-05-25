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

@set_time_limit(300);
@ignore_user_abort(true);

use Local\Services\ReceiptSubscriptionService\ReceiptSubscriptionService;
ReceiptSubscriptionService::startService();

CMain::FinalActions();

/*
 * Обновление признака подписки на электронную квитанцию
 * Берётся самый новый файл с расширением .xlsx из папки /home/bitrix/intdb/receipt_subscription
 * 00 20 * * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runReseiptSubscription.php
 * Максимальное время выполнения: 5 мин.
 */