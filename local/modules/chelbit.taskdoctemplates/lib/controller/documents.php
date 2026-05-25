<?
namespace ChelBit\TaskDocTemplates\Controller;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();


use Bitrix\Disk\Driver;
use Bitrix\Disk\Internals\AttachedObjectTable;
use Bitrix\Forum\FileTable;
use Bitrix\Forum\Message;
use Bitrix\Main\Config\Option;
use Bitrix\Main\DB\SqlExpression;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Entity\ExpressionField;
use Bitrix\Main\Entity\Query;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\Loader;
use Bitrix\Tasks\Integration\Forum\Task\Comment;
use Bitrix\Tasks\Internals\TaskTable;
use ChelBit\TaskDocTemplates\Helper;

class Documents extends \Bitrix\Main\Engine\Controller {
    function getAction(int $taskId) {
        Loader::includeModule('tasks');
        if($taskId <= 0) 
            return $this->returnError("Неверный ID задачи");

        $task = new \Bitrix\Tasks\Item\Task($taskId);
        $taskData = $task->getData(['UF_TASK_WEBDAV_FILES', 'FORUM_TOPIC_ID']);


        $taskTopicId = $taskData["FORUM_TOPIC_ID"] ?: 0;
        $tasksForumId = Option::get('tasks', 'task_forum_id', 0);

        $taskFilesIds = [...$this->getForumTopicFilesIds($tasksForumId, $taskTopicId), ...$this->getTaskFilesIds($taskId)];

        rsort($taskFilesIds);

        $resultFiles = [];
        foreach($taskFilesIds as $fileId) {
            $file = \Bitrix\Disk\AttachedObject::loadById($fileId);
            if(!in_array($file?->getFile()?->getExtension(), ['docx']))
                continue;

            $fileTime = $file->getObject()?->getCreateTime()?->format('d.m.Y H:i:s') ?: false;

            $resultFiles[] = [
                'ID' => $fileId,
                'NAME' => ($fileTime ? "[$fileTime] " : '').$file->getName(),
            ];
        }

        return $resultFiles;
    }
    
    function returnError(string $errorMessage) {
        $ec = new \Bitrix\Main\ErrorCollection();
        $ec->setError(new \Bitrix\Main\Error($errorMessage));
        return $ec;
    }

    function getForumTopicFilesIds(int $forumId, int $topicId) {
        if(!Loader::includeModule('disk')) throw new \Exception('Disk module is not installed');
        if(!Loader::includeModule('forum')) throw new \Exception('Forum  module is not installed');

        if($forumId <= 0 || $topicId <= 0)
            return [];

        $userFieldManager = Driver::getInstance()->getUserFieldManager();
        [$forumConnectorClass, $forumModuleId] = $userFieldManager->getConnectorDataByEntityType("forum_message");

        $forumQuery = new Query(AttachedObjectTable::getEntity());
        $forumFiles = $forumQuery
            ->setFilter(array(
                "=ENTITY_TYPE" => $forumConnectorClass,
                "=MODULE_ID" => $forumModuleId,
                "=VERSION_ID" => null,
                "OBJECT.NAME" => '%.docx'
            ))
            ->addSelect('ID')
            ->registerRuntimeField("",
                new ReferenceField(
                    "M",
                    "Bitrix\\Forum\\MessageTable",
                    array(
                        "=this.ENTITY_ID" => "ref.ID",
                        "=ref.TOPIC_ID" => new SqlExpression("?i", $topicId),
                        "=ref.FORUM_ID" => new SqlExpression("?i", $forumId),
                    ),
                    array(
                        "join_type" => "INNER"
                    )
                )
            )
            ->registerRuntimeField("",
                new ReferenceField(
                    "OBJECT",
                    "\\Bitrix\\Disk\\Internals\\ObjectTable",
                    array(
                        "=this.OBJECT_ID" => "ref.ID",
                    ),
                    array(
                        "join_type" => "INNER"
                    )
                )
            )
            ->exec()
            ->fetchAll();

        return array_column($forumFiles, 'ID');
    }

    function getTaskFilesIds(int $taskId) {
        if(!Loader::includeModule('disk')) throw new \Exception('Disk module is not installed');

        if($taskId <= 0)
            return [];

        $taskConnectorClass = 'Bitrix\Tasks\Integration\Disk\Connector\Task';
        $taskModuleId = 'tasks';

        $tasksQuery = new Query(AttachedObjectTable::getEntity());
        $tasksFiles = $tasksQuery
            ->setFilter(array(
                "=ENTITY_TYPE" => $taskConnectorClass,
                "=MODULE_ID" => $taskModuleId,
                "=VERSION_ID" => null,
                "=ENTITY_ID" => $taskId,
            ))
            ->registerRuntimeField("",
                new ReferenceField(
                    "OBJECT",
                    "\\Bitrix\\Disk\\Internals\\ObjectTable",
                    array(
                        "=this.OBJECT_ID" => "ref.ID",
                    ),
                    array(
                        "join_type" => "INNER"
                    )
                )
            )
            ->addSelect('ID')
            ->exec()
            ->fetchAll();

        return array_column($tasksFiles, 'ID');
    }
}