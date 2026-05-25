<?php

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = "Y";
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

// Проверка существования директории
$logDirectory = '/home/bitrix/www/local/log/email_reader/' . date('Y-m-d');
if (!is_dir($logDirectory)) {
    // Создание директории с правами 0755 и рекурсивным созданием родительских папок
    mkdir($logDirectory, 0755, true);
}

try {
    // require_once __DIR__ . '/EmailReaderService.php';
    $imapOpen = new EmailReader\EmailReaderService();
    $imapOpen::EmailOpen2();
    file_put_contents($logDirectory . '/read_result.log', date('d.m.Y H:i:s') . '  |  Письма успешно обработаны.' . PHP_EOL, FILE_APPEND);
} catch (Exception $e) {
    file_put_contents($logDirectory . '/read_result.log', date('d.m.Y H:i:s') . '  |  При обработке писем произошла ошибка:' . print_r($e->getMessage(), true) . PHP_EOL, FILE_APPEND);
}

CMain::FinalActions();