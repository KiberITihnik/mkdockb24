<?php
define('NO_KEEP_STATISTIC', true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define('NOT_CHECK_PERMISSIONS', true);

$error = require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
if (!$error) exit('Failed to include prolog_before.php');

use Local\Integrations\Tools\Users\UserService;

$userId = $_POST['userId'];

try {
    $isUserAdmin = UserService::isUserAdmin($userId);

    $response = json_encode(array(
        'success' => true,
        'message' => 'Data processed successfully',
        'isUserAdmin' => $isUserAdmin,
    ));
    header('Content-Type: application/json');
    echo $response;
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Error']);
}
