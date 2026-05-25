<?php

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_AGENT_CHECK = true;
const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

$filename = '/home/bitrix/www/local/log/features/taskuserchange/taskuserchange_errors_' . date('Y-m-d') . '.log';

$params = base64_decode($argv[1], true);
if (empty($params)) {
    file_put_contents($filename, date('d-m-Y H:i:s') . '  |  Не удалось расшифровать base64.' . PHP_EOL, FILE_APPEND);
    return;
}
$params = json_decode($params, true);
if (empty($params['TASK_ID'])) {
    file_put_contents($filename, date('d-m-Y H:i:s') . '  |  Получен пустой ID задачи.' . PHP_EOL, FILE_APPEND);
    return;
}
if (empty($params['OWNER'])) {
    file_put_contents($filename, date('d-m-Y H:i:s') . '  |  Получен пустой ID ответственного.' . PHP_EOL, FILE_APPEND);
    return;
}

try {
    if (!\Bitrix\Main\Loader::includeModule('tasks')) {
        file_put_contents($filename, date('d-m-Y H:i:s') . '  |  Не удалось подключить модуль [tasks].' . PHP_EOL, FILE_APPEND);
        return;
    }
} catch (\Bitrix\Main\LoaderException $e) {
    file_put_contents($filename, date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    return;
}
try {
    $arrTaskData = \Bitrix\Tasks\TaskTable::getList([
        'filter' => [
            '=ID' => $params['TASK_ID'],
            'RESPONSIBLE_ID' => $params['CHANGE_USER']
        ],
        'select' => ['ID', 'STATUS']
    ])->fetch();
} catch (\Bitrix\Main\ObjectPropertyException|\Bitrix\Main\ArgumentException|\Bitrix\Main\SystemException $e) {
    file_put_contents($filename, date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
    return;
}
if(!empty($arrTaskData) && $arrTaskData['STATUS'] !== '5') {
    try {
        $objTask = CTaskItem::getInstance($arrTaskData['ID'], 3073);
    } catch (CTaskAssertException $e) {
        file_put_contents($filename, date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return;
    }
    try {
        $objTask->delegate($params['OWNER']);
    } catch (TasksException $e) {
        file_put_contents($filename, date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL, FILE_APPEND);
        return;
    }
}

\CMain::FinalActions();