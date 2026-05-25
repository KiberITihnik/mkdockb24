<?php
define('NO_KEEP_STATISTIC', true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define('NOT_CHECK_PERMISSIONS', true);

$TOKEN_KEY     = 'itil';
$TOKEN_VALUE   = '1111';

$error = require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
if (!$error) exit('Failed to include prolog_before.php');

$content = file_get_contents("php://input");
$json_data = json_decode($content, true);

// Получение данных из 1С
$initiator = $json_data["initiator"];
$theme = $json_data["theme"];
$number = $json_data["number"];
$data_start = $json_data["data_start"];
$deadline = $json_data["deadline"];
$responsible = $json_data["responsible"];
$description = $json_data["description"];
$priority = $json_data["priority"];
$group_id = $json_data["group_id"];

$taskData = array();

//Функция для очистки входящих значений
function clearPost ($input) {
    $output = trim($input); // Удаление лишних пробелов по краям
    $output = stripslashes($output); // Удаление экранированных слешей
    $output = htmlspecialchars($output); // Преобразование специальных символов в HTML-сущности
    return $output;
};

use Local\Integrations\Itil\TaskCreatorController;

if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/local/log/integrations/1cItil/'))
    mkdir($_SERVER["DOCUMENT_ROOT"] . '/local/log/integrations/1cItil/',0755);

if (isset($initiator) &&
    isset($theme) &&
    isset($number) &&
    isset($data_start) &&
    isset($deadline) &&
    isset($responsible) &&
    isset($description) &&
    isset($priority) &&
    isset($group_id)
) {
    $taskData = [
        'initiator' => clearPost($initiator),
        'theme' => clearPost($theme),
        'number' => clearPost($number),
        'data_start' => clearPost($data_start),
        'deadline' => clearPost($deadline),
        'responsible' => clearPost($responsible),
        'priority' => clearPost($priority),
        'description' => clearPost($description),
        'group_id' => clearPost($group_id)
    ];

    $currentDateTime = date("Y-m-d H:i:s");
    file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', PHP_EOL.PHP_EOL, FILE_APPEND);
    file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', '--------------------------TASK-START——' . $currentDateTime . '------------------------------'.PHP_EOL.PHP_EOL, FILE_APPEND);
    $startTime = microtime(true);

    \Bitrix\Main\Loader::includeModule('tasks');

    try {
        $responsibleId = null;
        $result = TaskCreatorController::createTask($taskData, $responsibleId);
        $taskId = $result['taskId'];

        if ($taskId) {
            $bitrixDomain = $_SERVER['HTTP_HOST'];
            $taskUrl = "https://{$bitrixDomain}/company/personal/user/{$responsibleId}/tasks/task/view/{$taskId}/";            file_put_contents('/home/bitrix/www/1cItil/test.log', 'Задача №'. print_r($taskId, true) . ' успешно создалась' . PHP_EOL, FILE_APPEND);
            file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', 'URL задачи: ' . print_r($taskUrl, true) . PHP_EOL, FILE_APPEND);

            $taskDataJson = [
                'taskId' => $taskId,
                'taskUrl' => $taskUrl,
            ];

            $taskDataJson = json_encode($taskDataJson, JSON_UNESCAPED_UNICODE);
            echo $taskDataJson;
        }
    } catch (Exception $e) {
        file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', 'Error creating task: ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        echo 'Задача НЕ создалась';
    } finally {
        $endTime = microtime(true);
        $creationTime = $endTime - $startTime;
        file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', 'Task creation time: ' . $creationTime . ' seconds' . PHP_EOL, FILE_APPEND);
    }
}
$data = json_decode(file_get_contents('php://input'), true);
$result = array();

use Local\Integrations\Itil\GroupScrumController;

try {
    $userGroups = null;
    $groupScrumObj = new GroupScrumController();
    $result = $groupScrumObj->processRequest($data, $userGroups);
    echo json_encode($result, JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo 'Данные не обработались'. $e->getMessage();
}

file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/testGroup.log', 'CONTENT: ' . $data . PHP_EOL, FILE_APPEND);
file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', 'CONTENT: ' . $content . PHP_EOL, FILE_APPEND);
?>