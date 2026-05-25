<?php

/**
 * Массовое закрытие задач у неактивных пользователей.
 *
 * Логика:
 * - берём всех пользователей с ACTIVE = N
 * - ищем задачи, где они RESPONSIBLE_ID
 * - берём только задачи, созданные до 2025-01-01 00:00:00
 * - закрываем задачи через API задач
 *
 */

// ------------------------
// CLI bootstrap
// ------------------------
$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$_SERVER['SCRIPT_NAME'] = '/local/scripts/' . basename(__FILE__);
$_SERVER['REQUEST_URI'] = $_SERVER['SCRIPT_NAME'];
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_CHECK = true;
const NOT_CHECK_PERMISSIONS = true;

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

@set_time_limit(0);

// ------------------------
// Modules
// ------------------------
if (!\Bitrix\Main\Loader::includeModule('tasks'))
{
    die("Не удалось подключить модуль tasks\n");
}

// ------------------------
// Settings
// ------------------------

// true  => только показать, какие задачи будут закрыты
// false => реально закрывать
$dryRun = false;

// Пользователь, от имени которого выполняются действия.
// Обычно это администратор.
$executingUserId = 1;

// Закрываем только задачи, созданные раньше этой даты.
$createdBefore = new \Bitrix\Main\Type\DateTime('2025-01-01 00:00:00', 'Y-m-d H:i:s');

// Если нужен лог в файл, укажи путь. Если не нужен — оставь пустым.
$logFile = '/home/bitrix/www/local/log/close_old_tasks_of_inactive_users.log';

// ------------------------
// Task statuses
// ------------------------
const TASK_STATUS_NEW                  = 1; // Новая
const TASK_STATUS_PENDING              = 2; // Ждёт выполнения
const TASK_STATUS_IN_PROGRESS          = 3; // В работе
const TASK_STATUS_SUPPOSEDLY_COMPLETED = 4; // Ждёт контроля
const TASK_STATUS_COMPLETED            = 5; // Завершена
const TASK_STATUS_DEFERRED             = 6; // Отложена
const TASK_STATUS_DECLINED             = 7; // Отклонена

// Обрабатываем только незакрытые задачи
$statusesToProcess = [
    TASK_STATUS_NEW,
    TASK_STATUS_PENDING,
    TASK_STATUS_IN_PROGRESS,
    TASK_STATUS_SUPPOSEDLY_COMPLETED,
    TASK_STATUS_DEFERRED,
];

// ------------------------
// Helpers
// ------------------------
function buildUserName(array $user): string
{
    $parts = array_filter([
        $user['LAST_NAME'] ?? '',
        $user['NAME'] ?? '',
        $user['SECOND_NAME'] ?? '',
    ]);

    $name = trim(implode(' ', $parts));

    if ($name === '')
    {
        $name = (string)($user['LOGIN'] ?? ('user_' . ($user['ID'] ?? 'unknown')));
    }

    return $name;
}

function logMessage(string $message, string $logFile = ''): void
{
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;

    echo $line;

    if ($logFile !== '')
    {
        file_put_contents($logFile, $line, FILE_APPEND);
    }
}

function getStatusName(int $status): string
{
    $map = [
        TASK_STATUS_NEW                  => 'Новая',
        TASK_STATUS_PENDING              => 'Ждёт выполнения',
        TASK_STATUS_IN_PROGRESS          => 'В работе',
        TASK_STATUS_SUPPOSEDLY_COMPLETED => 'Ждёт контроля',
        TASK_STATUS_COMPLETED            => 'Завершена',
        TASK_STATUS_DEFERRED             => 'Отложена',
        TASK_STATUS_DECLINED             => 'Отклонена',
    ];

    return $map[$status] ?? ('Неизвестный статус #' . $status);
}

// ------------------------
// 1. Получаем неактивных пользователей
// ------------------------
$inactiveUsers = [];
$inactiveUserIds = [];

$userResult = \Bitrix\Main\UserTable::getList([
    'select' => [
        'ID',
        'NAME',
        'LAST_NAME',
        'SECOND_NAME',
        'LOGIN',
        'EMAIL',
    ],
    'filter' => [
        '=ACTIVE' => 'N',
    ],
    'order' => [
        'ID' => 'ASC',
    ],
]);

while ($user = $userResult->fetch())
{
    $userId = (int)$user['ID'];

    $inactiveUsers[$userId] = [
        'ID'    => $userId,
        'NAME'  => buildUserName($user),
        'LOGIN' => (string)$user['LOGIN'],
        'EMAIL' => (string)$user['EMAIL'],
    ];

    $inactiveUserIds[] = $userId;
}

if (empty($inactiveUserIds))
{
    logMessage('Неактивные пользователи не найдены.', $logFile);
    \CMain::FinalActions();
}

logMessage('Найдено неактивных пользователей: ' . count($inactiveUserIds), $logFile);

// ------------------------
// 2. Получаем задачи
// ------------------------
$tasks = [];

$taskResult = \Bitrix\Tasks\Internals\TaskTable::getList([
    'select' => [
        'ID',
        'TITLE',
        'RESPONSIBLE_ID',
        'STATUS',
        'CREATED_DATE',
    ],
    'filter' => [
        '@RESPONSIBLE_ID' => $inactiveUserIds,
        '@STATUS' => $statusesToProcess,
        '<CREATED_DATE' => $createdBefore,
    ],
    'order' => [
        'RESPONSIBLE_ID' => 'ASC',
        'ID' => 'ASC',
    ],
]);

while ($task = $taskResult->fetch())
{
    $taskId = (int)$task['ID'];
    $responsibleId = (int)$task['RESPONSIBLE_ID'];
    $status = (int)$task['STATUS'];

    $tasks[] = [
        'ID' => $taskId,
        'TITLE' => (string)$task['TITLE'],
        'RESPONSIBLE_ID' => $responsibleId,
        'STATUS' => $status,
        'STATUS_NAME' => getStatusName($status),
        'CREATED_DATE' => ($task['CREATED_DATE'] instanceof \Bitrix\Main\Type\DateTime)
            ? $task['CREATED_DATE']->toString()
            : (string)$task['CREATED_DATE'],
    ];
}

if (empty($tasks))
{
    logMessage('Подходящие задачи не найдены.', $logFile);
    \CMain::FinalActions();
}

logMessage(
    'Найдено задач для обработки (созданы раньше 2025-01-01 и принадлежат неактивным ответственным): ' . count($tasks),
    $logFile
);

// ------------------------
// 3. Закрываем задачи
// ------------------------
$totalFound = count($tasks);
$totalSuccess = 0;
$totalError = 0;

$statsByUser = [];
$errors = [];

foreach ($tasks as $task)
{
    $taskId = $task['ID'];
    $responsibleId = $task['RESPONSIBLE_ID'];
    $status = $task['STATUS'];

    if (!isset($statsByUser[$responsibleId]))
    {
        $statsByUser[$responsibleId] = [
            'USER' => $inactiveUsers[$responsibleId] ?? [
                    'ID' => $responsibleId,
                    'NAME' => 'Unknown',
                    'LOGIN' => '',
                    'EMAIL' => '',
                ],
            'FOUND' => 0,
            'SUCCESS' => 0,
            'ERROR' => 0,
        ];
    }

    $statsByUser[$responsibleId]['FOUND']++;

    $taskDescription = sprintf(
        'Задача #%d | "%s" | ответственный: %d | статус: %s | создана: %s',
        $taskId,
        $task['TITLE'],
        $responsibleId,
        $task['STATUS_NAME'],
        $task['CREATED_DATE']
    );

    if ($dryRun)
    {
        logMessage('[DRY-RUN] Будет закрыта: ' . $taskDescription, $logFile);
        $totalSuccess++;
        $statsByUser[$responsibleId]['SUCCESS']++;
        continue;
    }

    try
    {
        $taskItem = new \CTaskItem($taskId, $executingUserId);

        if ($status === TASK_STATUS_SUPPOSEDLY_COMPLETED)
        {
            $taskItem->approve();
        }
        else
        {
            $taskItem->complete();
        }

        logMessage('[OK] Закрыта: ' . $taskDescription, $logFile);

        $totalSuccess++;
        $statsByUser[$responsibleId]['SUCCESS']++;
    }
    catch (\Throwable $e)
    {
        $errorMessage = '[ERROR] Не удалось закрыть: ' . $taskDescription . ' | ' . $e->getMessage();

        logMessage($errorMessage, $logFile);

        $totalError++;
        $statsByUser[$responsibleId]['ERROR']++;
        $errors[] = $errorMessage;
    }
}

// ------------------------
// 4. Итоговая статистика
// ------------------------
logMessage(str_repeat('=', 140), $logFile);
logMessage('РЕЖИМ: ' . ($dryRun ? 'DRY-RUN (без изменений)' : 'БОЕВОЙ (с изменениями)'), $logFile);
logMessage('Исполняющий пользователь ID: ' . $executingUserId, $logFile);
logMessage('Граница по дате создания задач: раньше 2025-01-01 00:00:00', $logFile);
logMessage('Всего найдено задач: ' . $totalFound, $logFile);
logMessage('Успешно обработано: ' . $totalSuccess, $logFile);
logMessage('Ошибок: ' . $totalError, $logFile);
logMessage(str_repeat('=', 140), $logFile);

foreach ($statsByUser as $stat)
{
    $user = $stat['USER'];

    logMessage(sprintf(
        '[%d] %s | login: %s | email: %s | найдено: %d | успешно: %d | ошибок: %d',
        $user['ID'],
        $user['NAME'],
        $user['LOGIN'] !== '' ? $user['LOGIN'] : '-',
        $user['EMAIL'] !== '' ? $user['EMAIL'] : '-',
        $stat['FOUND'],
        $stat['SUCCESS'],
        $stat['ERROR']
    ), $logFile);
}

if (!empty($errors))
{
    logMessage(str_repeat('-', 140), $logFile);
    logMessage('СПИСОК ОШИБОК:', $logFile);

    foreach ($errors as $error)
    {
        logMessage($error, $logFile);
    }
}

\CMain::FinalActions();