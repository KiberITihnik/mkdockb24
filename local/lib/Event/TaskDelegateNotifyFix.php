<?php

namespace Lib\Event;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Context;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Loader;
use CIMNotify;
use CUser;
use Throwable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

final class TaskDelegateNotifyFix
{
    private const LOG_FILE = '/local/log/task_delegate_notify_fix.log';

    /**
     * Срабатывает после обновления задачи.
     *
     * @param int   $taskId
     * @param array $arFields
     * @param array $arTaskCopy
     */
    public static function onTaskUpdate($taskId, array $arFields, array $arTaskCopy): void
    {
        try {
            $taskId = (int)$taskId;

            if ($taskId <= 0) {
                return;
            }

            if (!Loader::includeModule('im')) {
                self::log('ERROR: module im is not loaded', [
                    'TASK_ID' => $taskId,
                ]);
                return;
            }

            if (!self::hasResponsibleChange($arFields)) {
                return;
            }

            $oldResponsibleId = self::toInt($arTaskCopy['RESPONSIBLE_ID'] ?? 0);
            $newResponsibleId = self::toInt($arFields['RESPONSIBLE_ID'] ?? 0);

            if ($newResponsibleId <= 0) {
                return;
            }

            if ($oldResponsibleId === $newResponsibleId) {
                return;
            }

            $actorId = self::detectActorId($arFields, $arTaskCopy);

            // Обычно уведомление самому себе не нужно.
            if ($actorId > 0 && $actorId === $newResponsibleId) {
                self::log('SKIP: actor is the same as new responsible', [
                    'TASK_ID' => $taskId,
                    'ACTOR_ID' => $actorId,
                    'NEW_RESPONSIBLE_ID' => $newResponsibleId,
                ]);
                return;
            }

            if (!self::isActiveUser($newResponsibleId)) {
                self::log('SKIP: new responsible is not active user', [
                    'TASK_ID' => $taskId,
                    'NEW_RESPONSIBLE_ID' => $newResponsibleId,
                ]);
                return;
            }

            $notifyTag = self::buildNotifyTag($taskId, $oldResponsibleId, $newResponsibleId);

            if (self::wasAlreadySentRecently($notifyTag)) {
                self::log('SKIP: duplicate notification', [
                    'TASK_ID' => $taskId,
                    'TAG' => $notifyTag,
                ]);
                return;
            }

            $task = self::getTaskData($taskId);
            $taskTitle = (string)($task['TITLE'] ?? ('Задача #' . $taskId));

            $actorName = $actorId > 0
                ? self::getUserDisplayName($actorId)
                : 'Система';

            $oldResponsibleName = $oldResponsibleId > 0
                ? self::getUserDisplayName($oldResponsibleId)
                : 'не указан';

            $taskUrl = self::buildTaskUrl($newResponsibleId, $taskId);

            $message = sprintf(
                '[USER=%d]%s[/USER] делегировал вам задачу [URL=%s][B]%s[/B][/URL]. Старый исполнитель: %s.',
                $actorId > 0 ? $actorId : $newResponsibleId,
                self::escapeBb($actorName),
                $taskUrl,
                self::escapeBb($taskTitle),
                self::escapeBb($oldResponsibleName)
            );

            $messageOut = sprintf(
                '%s делегировал вам задачу "%s". Ссылка: %s',
                $actorName,
                $taskTitle,
                self::getAbsoluteUrl($taskUrl)
            );

            $result = CIMNotify::Add([
                'TO_USER_ID' => $newResponsibleId,
                'FROM_USER_ID' => $actorId > 0 ? $actorId : 0,
                'NOTIFY_TYPE' => $actorId > 0 ? IM_NOTIFY_FROM : IM_NOTIFY_SYSTEM,
                'NOTIFY_MODULE' => 'tasks',
                'NOTIFY_EVENT' => 'task_assigned',
                'NOTIFY_TAG' => $notifyTag,
                'MESSAGE' => $message,
                'MESSAGE_OUT' => $messageOut,
            ]);

            self::log('SEND: delegation notification', [
                'TASK_ID' => $taskId,
                'OLD_RESPONSIBLE_ID' => $oldResponsibleId,
                'NEW_RESPONSIBLE_ID' => $newResponsibleId,
                'ACTOR_ID' => $actorId,
                'TAG' => $notifyTag,
                'RESULT' => $result,
            ]);
        } catch (Throwable $e) {
            self::log('EXCEPTION: ' . $e->getMessage(), [
                'TASK_ID' => $taskId,
                'FIELDS' => $arFields,
                'TASK_COPY' => $arTaskCopy,
                'TRACE' => $e->getTraceAsString(),
            ]);
        }
    }

    private static function hasResponsibleChange(array $arFields): bool
    {
        return array_key_exists('RESPONSIBLE_ID', $arFields);
    }

    private static function detectActorId(array $arFields, array $arTaskCopy): int
    {
        $candidates = [
            $arFields['CHANGED_BY'] ?? null,
            $arFields['CREATED_BY'] ?? null,
            $arTaskCopy['CHANGED_BY'] ?? null,
            $GLOBALS['USER'] instanceof CUser ? $GLOBALS['USER']->GetID() : null,
        ];

        foreach ($candidates as $candidate) {
            $userId = self::toInt($candidate);
            if ($userId > 0) {
                return $userId;
            }
        }

        return 0;
    }

    /**
     * @param int $taskId
     * @return array
     * @throws SqlQueryException
     */
    private static function getTaskData(int $taskId): array
    {
        $connection = Application::getConnection();

        $row = $connection->query("
            SELECT ID, TITLE, CREATED_BY, RESPONSIBLE_ID, STATUS
            FROM b_tasks
            WHERE ID = " . $taskId . "
            LIMIT 1
        ")->fetch();

        return is_array($row) ? $row : [];
    }

    /**
     * @param int $userId
     * @return bool
     * @throws SqlQueryException
     */
    private static function isActiveUser(int $userId): bool
    {
        $connection = Application::getConnection();

        $row = $connection->query("
            SELECT ID, ACTIVE
            FROM b_user
            WHERE ID = " . $userId . "
            LIMIT 1
        ")->fetch();

        return is_array($row) && $row['ACTIVE'] === 'Y';
    }

    /**
     * @param int $userId
     * @return string
     * @throws SqlQueryException
     */
    private static function getUserDisplayName(int $userId): string
    {
        $connection = Application::getConnection();

        $row = $connection->query("
            SELECT ID, NAME, LAST_NAME, SECOND_NAME, LOGIN
            FROM b_user
            WHERE ID = " . $userId . "
            LIMIT 1
        ")->fetch();

        if (!is_array($row)) {
            return 'Пользователь #' . $userId;
        }

        $name = trim(implode(' ', array_filter([
            $row['LAST_NAME'] ?? '',
            $row['NAME'] ?? '',
            $row['SECOND_NAME'] ?? '',
        ])));

        return $name !== '' ? $name : (string)($row['LOGIN'] ?? ('Пользователь #' . $userId));
    }

    private static function buildTaskUrl(int $userId, int $taskId): string
    {
        return '/company/personal/user/' . $userId . '/tasks/task/view/' . $taskId . '/';
    }

    private static function getAbsoluteUrl(string $path): string
    {
        if (defined('SITE_SERVER_NAME') && SITE_SERVER_NAME) {
            $serverName = SITE_SERVER_NAME;
        } elseif (!empty($_SERVER['HTTP_HOST'])) {
            $serverName = $_SERVER['HTTP_HOST'];
        } else {
            $serverName = Option::get('main', 'server_name');
        }

        $serverName = trim((string)$serverName);

        if ($serverName === '') {
            return $path;
        }

        $request = Context::getCurrent()->getRequest();
        $protocol = $request->isHttps() ? 'https://' : 'http://';

        return $protocol . $serverName . $path;
    }

    /**
     * @param int $taskId
     * @param int $oldResponsibleId
     * @param int $newResponsibleId
     * @return string
     * @throws SqlQueryException
     */
    private static function buildNotifyTag(int $taskId, int $oldResponsibleId, int $newResponsibleId): string
    {
        $logId = self::getLatestResponsibleLogId($taskId, $oldResponsibleId, $newResponsibleId);

        if ($logId > 0) {
            return 'TASK_DELEGATE_FIX|' . $taskId . '|LOG|' . $logId;
        }

        return 'TASK_DELEGATE_FIX|' . $taskId . '|' . $oldResponsibleId . '|' . $newResponsibleId;
    }

    /**
     * @param int $taskId
     * @param int $oldResponsibleId
     * @param int $newResponsibleId
     * @return int
     * @throws SqlQueryException
     */
    private static function getLatestResponsibleLogId(int $taskId, int $oldResponsibleId, int $newResponsibleId): int
    {
        $connection = Application::getConnection();

        $row = $connection->query("
            SELECT ID
            FROM b_tasks_log
            WHERE TASK_ID = " . $taskId . "
              AND FIELD = 'RESPONSIBLE_ID'
              AND FROM_VALUE = '" . $connection->getSqlHelper()->forSql((string)$oldResponsibleId) . "'
              AND TO_VALUE = '" . $connection->getSqlHelper()->forSql((string)$newResponsibleId) . "'
            ORDER BY ID DESC
            LIMIT 1
        ")->fetch();

        return is_array($row) ? (int)$row['ID'] : 0;
    }

    /**
     * @param string $notifyTag
     * @return bool
     * @throws SqlQueryException
     */
    private static function wasAlreadySentRecently(string $notifyTag): bool
    {
        $connection = Application::getConnection();
        $sqlHelper = $connection->getSqlHelper();

        $row = $connection->query("
            SELECT ID
            FROM b_im_message
            WHERE NOTIFY_TAG = '" . $sqlHelper->forSql($notifyTag) . "'
              AND DATE_CREATE >= DATE_SUB(NOW(), INTERVAL 1 DAY)
            ORDER BY ID DESC
            LIMIT 1
        ")->fetch();

        return is_array($row) && (int)$row['ID'] > 0;
    }

    private static function escapeBb(string $text): string
    {
        $text = strip_tags($text);

        return str_replace(
            ['[', ']'],
            ['&#91;', '&#93;'],
            $text
        );
    }

    private static function toInt($value): int
    {
        if (is_array($value)) {
            return 0;
        }

        return (int)$value;
    }

    private static function log(string $message, array $context = []): void
    {
        $path = $_SERVER['DOCUMENT_ROOT'] . self::LOG_FILE;
        $dir = dirname($path);

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message;

        if (!empty($context)) {
            $line .= PHP_EOL . print_r($context, true);
        }

        $line .= PHP_EOL . str_repeat('-', 80) . PHP_EOL;

        @file_put_contents($path, $line, FILE_APPEND);
    }
}