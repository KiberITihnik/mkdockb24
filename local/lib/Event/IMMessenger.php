<?php

namespace Lib\Event;

use Bitrix\Crm\DealTable;
use Bitrix\Disk\BaseObject;
use Bitrix\Main\Loader;
use Bitrix\Tasks\TaskTable;
use Exception;
use Local\Tools\CTaskCommentItemOld;

class IMMessenger
{
    public static function handleOnAfterMessagesAdd(int $messageId): void
    {
        $message = \CIMMessenger::GetById($messageId);
        if ($message['CHAT_ENTITY_TYPE'] !== 'TASKS_TASK' || empty($message['CHAT_ENTITY_ID'])) return;

        try {
            Loader::requireModule('tasks');
        } catch (Exception) {
            return;
        }

        try {
            $task = TaskTable::getRow([
                'filter' => ['=ID' => $message['CHAT_ENTITY_ID']],
                'select' => ['UF_CRM_TASK']
            ]);
        } catch (Exception) {
            return;
        }
        if (!is_string($task['UF_CRM_TASK'][0]) || !str_starts_with($task['UF_CRM_TASK'][0], 'D_')) return;

        try {
            Loader::requireModule('crm');
        } catch (Exception) {
            return;
        }

        $dealId = substr($task['UF_CRM_TASK'][0], 2);
        try {
            $deal = DealTable::getRow([
                'filter' => ['=ID' => $dealId],
                'select' => ['SOURCE_ID', 'CATEGORY_ID']
            ]);
        } catch (Exception) {
            return;
        }
        if ($deal['SOURCE_ID'] != 8 || $deal['CATEGORY_ID'] != 0) return;

        try {
            $task = \CTaskItem::getInstance($message['CHAT_ENTITY_ID'], $message['AUTHOR_ID']);
        } catch (Exception) {
            return;
        }

        $taskCommentFields = [
            'AUTHOR_ID' => $message['AUTHOR_ID'],
            'POST_MESSAGE' => $message['MESSAGE']
        ];

        if (!empty($message['PARAMS']['FILE_ID'])) {
            try {
                Loader::requireModule('disk');
            } catch (Exception) {
                return;
            }

            foreach ($message['PARAMS']['FILE_ID'] as $fileId) {
                if (empty(trim($message['MESSAGE']))) {
                    try {
                        $file = BaseObject::getList(['filter' => ['=ID' => $fileId], 'select' => ['NAME'], 'limit' => 1])->fetch();
                    } catch (Exception) {
                        return;
                    }

                    if (empty($taskCommentFields['POST_MESSAGE'])) {
                        $taskCommentFields['POST_MESSAGE'] = $file['NAME'];
                    } else {
                        $taskCommentFields['POST_MESSAGE'] .= ', ' . $file['NAME'];
                    }
                }

                $taskCommentFields['UF_FORUM_MESSAGE_DOC'][] = 'n' . $fileId;
            }
        }

        try {
            CTaskCommentItemOld::add($task, $taskCommentFields);
        } catch (Exception) {
            return;
        }
    }
}