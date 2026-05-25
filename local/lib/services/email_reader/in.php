<?php
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
header("Cache-Control: no-cache, must-revalidate");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
header("Content-Type: application/json");
header("Content-Type: application/json; charset=utf-8");

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
$lockFile = $_SERVER["DOCUMENT_ROOT"] .'/local/log/services/email_reader/email_processing.lock';
$maxLockTime = 60; // 5 минут
// Если лок-файл существует и не устарел — пропускаем выполнение
if (file_exists($lockFile)) {
    if (time() - filemtime($lockFile) < $maxLockTime) {
        die(json_encode(['status' => 'error', 'message' => 'processing']));
    } else {
        // Удаляем "зависший" лок-файл
        unlink($lockFile);
    }
}
file_put_contents($lockFile, time());

/*
touch($lockFile);
$imapOpen = new EmailReader\EmailReaderService();

$imapOpen::EmailOpen2();
unlink($lockFile);*/
try {
    // require_once __DIR__ . '/EmailReaderService.php';
    $imapOpen = new EmailReader\EmailReaderService();
    $imapOpen::EmailOpen2();
    $response = ['status' => 'success', 'message' => 'Письма обработаны'];
} catch (Exception $e) {
    $response = ['status' => 'error', 'message' => $e->getMessage()];
} finally {
    // Удаляем лок-файл в любом случае
    if (file_exists($lockFile)) {
        unlink($lockFile);
    }
}
echo json_encode($response, JSON_UNESCAPED_UNICODE);