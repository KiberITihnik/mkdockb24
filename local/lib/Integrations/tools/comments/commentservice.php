<?php

namespace Local\Integrations\Tools\Comments;

use Bitrix\Crm;
use Bitrix\Forum\MessageTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Local\Integrations\Tools;
use Bitrix\Tasks\Util;
use Bitrix\Tasks\Util\Error\Collection;

class CommentService
{
    const USER_SIGMA = 3512;
	const USER_ADMIN = 3073;
    const DIR_ROOT = '/home/bitrix/www';
    const DIR_LOG = self::DIR_ROOT . '/local/log/services/deletecommentstasksigma';
    /**
     * @var Tools\Loggers\LogToFile
     */
    private static Tools\Loggers\LogToFile $logError;

    public function __construct()
    {
        \Bitrix\Main\Loader::includeModule('tasks');
        self::$logError = new Tools\Loggers\LogToFile(self::DIR_LOG . '/sigmadelcomments');
    }

    public function getTaskSortedComments($taskId = null, $order = ['POST_DATE' => 'ASC'])
    {
        $result = [];
        if ($taskId === null) return $result;

        $taskObject = \CTaskItem::getInstance($taskId, self::USER_ADMIN);
        if (!$taskObject) return $result;

        $task = $taskObject->getData();
        $forumId = $task['FORUM_ID'];
        $topicId = $task['FORUM_TOPIC_ID'];

        $filter = [
            'FORUM_ID' => $forumId,
            'TOPIC_ID' => $topicId,
            '!PARAM1' => 'TK',              // TK - технический (нулевой) комментарий, описывающий саму задачу и ее название
        ];

        $dbRes = \CForumMessage::GetList($order, $filter);
        while ($item = $dbRes->Fetch()) {
            $result[] = $item;
        }

        return $result;
    }

    public static function createCommentByTaskId($taskId = 0, $message = '', $userID = self::USER_ADMIN)
    {  file_put_contents('/home/bitrix/www/local/log/user000.log', print_r($userID, true));
		if (!$userID) {
			$userID = CS_USER_ADMIN_ID;
		}
		file_put_contents('/home/bitrix/www/local/log/task000.log', print_r($taskId, true).PHP_EOL);
		file_put_contents('/home/bitrix/www/local/log/task000.log', print_r($message, true).PHP_EOL, FILE_APPEND);
		file_put_contents('/home/bitrix/www/local/log/task000.log', print_r($userID, true), FILE_APPEND);
        if ((int)($taskId) <= 0 || $message == '') return false;
		$userID = preg_replace("/[^0-9]/", '', $userID);
		try {
            $taskObject = \CTaskItem::getInstance((int)$taskId, (int)$userID);
        } catch (\Exception $e ) { 
			return false;
        }        
        
        if (!$taskObject) {
			
			return false;
		}

        $commentFields = [
            'AUTHOR_ID' => $userID,
            'POST_MESSAGE' => $message,
            'USE_SMILES' => 'N',                    // Не парсить комментарии на наличие смайлов
            'AUX' => 'N',                           // Не обновлять модуль статистики
        ];
		try {
        $res = \CTaskCommentItem::add($taskObject, $commentFields);
		} catch (Exception $e) {
			return false;
		}
        if ((int)($res) <= 0) {
            echo 'Error! Can not add a new comment to Task with ID=' . $taskId;
            return false;
        }

        return true;
    }

    public static function onExcludeSystemTaskComments($arEventFields)
    {
        $taskId = preg_replace("/[^0-9]/", '', $arEventFields);

        $userId = CS_USER_ADMIN_ID;
        try {
            $objTask = \CTaskItem::getInstance($taskId, $userId);
        } catch (\Exception $err) {
            self::$logError->logData($err->getMessage());
        }
        $arTaskItem = $objTask->getData();
        if ($arTaskItem['RESPONSIBLE_ID'] != self::USER_SIGMA
            && !in_array(self::USER_SIGMA, $arTaskItem['AUDITORS'])
            && !in_array(self::USER_SIGMA, $arTaskItem['ACCOMPLICES'])) {
            return;
        }
        $filter['TOPIC_ID'] = $arTaskItem['FORUM_TOPIC_ID'];
        try {
            $commentsResult = MessageTable::getList([
                'filter' => $filter,
                'order' => [],
            ]);
        } catch (ObjectPropertyException $e) {
            self::$logError->logData($e->getMessage());
        } catch (ArgumentException $e) {
            self::$logError->logData($e->getMessage());
        } catch (SystemException $e) {
            self::$logError->logData($e->getMessage());
        }
        while ($comment = $commentsResult->fetch()) {
            // typically the first one is a non-interesting system message, so skip it
            if ($comment['SERVICE_TYPE']) {
                \CForumMessage::Delete($comment['ID']);
                \CForumEventLog::log("message", "delete", $comment['ID'], serialize($comment + array("TOPIC_ID" => $arTaskItem['FORUM_TOPIC_ID'])));

            }
        }
    }
}