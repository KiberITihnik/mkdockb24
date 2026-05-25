<?php
use Bitrix\Main\UserTable;
use Bitrix\Main\Loader;
use Bitrix\Main\IO\File;
use Bitrix\Main\IO\Directory;


ini_set('max_execution_time', '0');
ini_set('memory_limit', '-1');

define("NOT_CHECK_PERMISSIONS", true);
define('STOP_STATISTICS', true);
define("NO_KEEP_STATISTIC", true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

if (!Loader::includeModule('crm')) {
    die('Модуль CRM не установлен');
}
echo "1.";

Loader::includeModule('main');
$filePath = $_SERVER['DOCUMENT_ROOT'] . '/upload/uralsbyt-users-personnel-new-logins.csv';
echo "2.";

if (!file_exists($filePath)) {
    echo "Файл не найден: $filePath";
    exit;
}
echo "3.";

if (($handle = fopen($filePath, "r")) !== FALSE) {
    $header = fgetcsv($handle, 1000, ";");
    echo "4.";

    $logDir = $_SERVER['DOCUMENT_ROOT'] . '/local/log/updateUsersLoginNew';
    if (!Directory::isDirectoryExists($logDir)) {
        Directory::createDirectory($logDir);
    }
    echo "5.";

    $successLog = fopen($logDir . '/success_update_log.txt', 'w');
    $errorLog = fopen($logDir . '/error_update_log.txt', 'w');

    while (($data = fgetcsv($handle, 1000, ";")) !== FALSE) {
        echo "6.";

        $fullName = $data[0];  // ФИО
        $email = $data[1];      // Почта
        $oldLogin = $data[2];   // Старый логин
        $newLogin = $data[3];   // Новый логин

        try {
            $user = UserTable::getList([
                'filter' => [
                    'EMAIL' => $email,
                    //'!LOGIN' => $newLogin,
                    //'ACTIVE' => 'N',
                    'LOGIN' => $oldLogin
                ],
                'select' => ['ID', 'LOGIN', 'EMAIL']
            ])->fetch();

            if($user['LOGIN'] === 'savinolgv'){
                continue;
            }
        } catch (Exception $e) {
            fwrite($errorLog, "Ошибка при выполнении запроса: " . $e->getMessage() . "\n");
            continue;
        }

        echo "7.";

        if ($user) {
            echo "8.";

            $fields = array(
                "LOGIN" => $newLogin,
            );

            $userObj = new CUser();

            echo "9.";

            $updateResult = $userObj->Update($user['ID'], $fields);
            echo "10.";

            if ($updateResult) {
                fwrite($successLog, "Пользователь $fullName (Логин: $oldLogin, Email: $email) успешно обновлен на новый логин: $newLogin\n");
            } else {
                $errorMessage = $userObj->GetErrorMessage();
                fwrite($errorLog, "Ошибка при обновлении пользователя $fullName (Логин: $oldLogin, Email: $email). Ошибка: $errorMessage\n");
            }

        } else {
            fwrite($errorLog, "Пользователь не найден для обновления (Логин: $oldLogin, Email: $email)\n");
        }
    }

    fclose($handle);
    fclose($successLog);
    fclose($errorLog);

    echo "Обработка завершена. Логи сохранены.";
} else {
    echo "Не удалось открыть файл.";
}
?>