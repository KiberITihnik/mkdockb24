<?php

define('NO_KEEP_STATISTIC', true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define('NOT_CHECK_PERMISSIONS', true);

$error = require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
if (!$error) exit('Failed to include prolog_before.php');

use Local\Integrations\Tools\Disk;

$logFilePath = '/home/bitrix/www/local/log/getLink/controller.log';
if (!is_dir($_SERVER["DOCUMENT_ROOT"] . '/local/log/getLink/'))
    mkdir($_SERVER["DOCUMENT_ROOT"] . '/local/log/getLink/', 0755);

try {

    $diskService = new Disk\DiskService($_POST['diskEntityType']);
    $files = $diskService->getFilesFromFolder($_POST['nameFolder']);

    $link = null;
    foreach ($files as $file) {
        if ($file['name'] === $_POST['nameFile']) {
            $link = $file['link'];
            break;
        }
    }

    $response = json_encode(array(
        'success' => true,
        'message' => 'Data processed successfully',
        'link' => $link,
    ));

    header('Content-Type: application/json');
    echo $response;
} catch (Exception $e) {
    file_put_contents($logFilePath, "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    file_put_contents($logFilePath, "Stack Trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);

    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error']);
}
