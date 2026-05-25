<?php

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

const SUPERTABLE_ENTITY_ID = 159;

$logDirectory = '/home/bitrix/www/local/log/services/supertable/items_in_progress_notification/' . date('Y-m-d');
$logFilePath = $logDirectory . '/execution.log';
$errorsFilePath = $logDirectory . '/errors.log';

if (!is_dir($logDirectory)) {
    if (mkdir($logDirectory, 0755, true)) {
        file_put_contents(
            $logFilePath,
            '[' . date('D, d M Y H:i:s') . "] Папка '$logDirectory' успешно создана." . PHP_EOL,
            FILE_APPEND
        );
    } else {
        die('[' . date('D, d M Y H:i:s') . "] Ошибка при создании папки '$logDirectory'. Проверьте права доступа." . PHP_EOL);
    }
} else {
    file_put_contents(
        $logFilePath,
        '[' . date('D, d M Y H:i:s') . "] Папка '$logDirectory' уже существует." . PHP_EOL,
        FILE_APPEND
    );
}

try {
    if (!\Bitrix\Main\Loader::includeModule('crm')) {
        file_put_contents(
            $errorsFilePath,
            '[' . date('D, d M Y H:i:s') . '] Не удалось подключить модуль "crm".' . PHP_EOL,
            FILE_APPEND
        );
        die();
    }
} catch (\Exception $e) {
    file_put_contents(
        $errorsFilePath,
        '[' . date('D, d M Y H:i:s') . '] ' . $e->getMessage() . PHP_EOL,
        FILE_APPEND
    );
    die();
}

$userItemsMap = [];
$supertableFactory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(SUPERTABLE_ENTITY_ID);
$categories = $supertableFactory->getCategories();
foreach ($categories as $category) {
    $stages = $supertableFactory->getStages($category->getId());
    foreach ($stages as $stage) {
        if ($stage->getSemantics() === 'P' || $stage->getSemantics() === null) {
            $supertableItems = $supertableFactory->getItems(
                [
                    'filter' => [
                        '=STAGE_ID' => $stage->getStatusId(),
                    ],
                    'select' => ['ASSIGNED_BY_ID'],
                ]
            );
            foreach ($supertableItems as $supertableItem) {
                if (!isset($userItemsMap[$supertableItem->getAssignedById()])) {
                    $userItemsMap[$supertableItem->getAssignedById()] = 1;
                } else {
                    $userItemsMap[$supertableItem->getAssignedById()]++;
                }
            }
        }
    }
}

foreach ($userItemsMap as $userId => $itemCount) {
    if ($userId == 0 ) continue;

    $user = \CUser::GetByID($userId);
    if (empty($user)) continue;

    $userData = $user->Fetch();
    if (empty($userData)) continue;

    $userEmail = $userData['EMAIL'];

    $userName = '';
    if (!empty($userData['LAST_NAME'])) $userName .= $userData['LAST_NAME'];
    if (!empty($userData['NAME'])) $userName .= ' ' . $userData['NAME'];
    if (!empty($userData['SECOND_NAME'])) $userName .= ' ' . $userData['SECOND_NAME'];

    if (!empty($userEmail) && !empty($userName)) {
        $sendingResult = \Bitrix\Main\Mail\Event::send([
            'EVENT_NAME' => 'SUPERTABLE_ITEMS_IN_PROGRESS_NOTIFICATION',
            'LID' => 's1',
            'C_FIELDS' => [
                'EMAIL_TO' => $userEmail,
                'ITEM_COUNT' => $itemCount,
                'USER_NAME' => $userName,
            ]
        ]);

        if ($sendingResult->isSuccess()) {
            file_put_contents(
                $logFilePath,
                '[' . date('D, d M Y H:i:s') . '] Успешно отправлено: ' . print_r($sendingResult->getData(), true) . PHP_EOL,
                FILE_APPEND
            );
        } else {
            file_put_contents(
                $errorsFilePath,
                '[' . date('D, d M Y H:i:s') . '] При отправке произошла ошибка: ' . print_r($sendingResult->getErrorMessages(), true) . PHP_EOL,
                FILE_APPEND
            );
        }
    }
}

\CMain::FinalActions();