<?php

define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Application;
use Bitrix\Main\Engine\Response\Json;

/**
 * Ручной запуск контроллера в обход ajax.php
 */
try {
    // 1. Создаем объект твоего контроллера
    $controller = new \Local\Controller\ExternalData();

    // 2. Имитируем выполнение экшена (с учетом твоих фильтров и TokenAuth!)
    // Метод processAction сам проверит prefilters (твой токен),
    // если вызвать его правильно.

    $result = $controller->getEoStatAction();

    // 3. Отдаем чистый JSON
    header('Content-Type: application/json');
    echo \Bitrix\Main\Web\Json::encode([
        'status' => 'success',
        'data' => $result
    ]);

} catch (\Exception $e) {
    header('Content-Type: application/json', true, 500);
    echo \Bitrix\Main\Web\Json::encode([
        'status' => 'error',
        'errors' => [['message' => $e->getMessage()]]
    ]);
}

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_after.php");


/*define("NOT_CHECK_PERMISSIONS", true);
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");

$db = new Local\Tools\DB\MSSQL(
    host: '10.88.103.27',
    database: 'SM_CLEXP',
    username: 'USER_bitrix',
    password: 'Wd6fa&6J*637hkMD',
    port: 1433,
    encrypt: true,
    trustServerCertificate: true, // для прод лучше false и валидный CA

);
$db->connect();

$eolForSite = [];
// Все объекты
$eo = $db->fetchAll('SELECT * FROM eo_stat3');
//$eo2 = $db->fetchAll('SELECT * FROM eo_stat1');
echo json_encode($eo); */


