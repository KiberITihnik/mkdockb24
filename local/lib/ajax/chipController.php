<?php
define('NO_KEEP_STATISTIC', true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define('NOT_CHECK_PERMISSIONS', true);

$error = require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
if (!$error) exit('Failed to include prolog_before.php');

use Local\Services\Chib\ChibService;

$postData = $_POST;

$logFilePath = '/home/bitrix/www/local/log/services/chib/chibController.log';

if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/'))
    mkdir($_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/',0755);

file_put_contents('/home/bitrix/www/local/log/services/chib/chibController.log', '------TASK-START-----'.PHP_EOL.PHP_EOL, FILE_APPEND);

try {
    $chibService = ChibService::processRequest($postData);
    file_put_contents($logFilePath,  'Ответ от сервиса' . print_r($chibService, true) . "\n",  FILE_APPEND);

    file_put_contents($logFilePath, "ChibService object successfully created\n", FILE_APPEND);
    $response = json_encode(array(
        'success' => true,
        'message' => 'Data processed successfully',
        'smartDzService' => $chibService,
    ));
    header('Content-Type: application/json');
    echo $response;
} catch (Exception $e) {
    file_put_contents($logFilePath, "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    file_put_contents($logFilePath, "Stack Trace: " . $e->getTraceAsString() . "\n", FILE_APPEND);

    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error']);
}
?>