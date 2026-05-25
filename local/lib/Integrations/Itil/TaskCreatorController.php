<?php
namespace Local\Integrations\Itil;
use Local\Integrations\Itil\TaskServices;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\Loader;
class TaskCreatorController
{
    public static function createTask($taskData, &$responsibleId)
    {
        \Bitrix\Main\Loader::includeModule('tasks');

        $createdById = TaskServices::getUserIdByFullName($taskData['initiator']);
        $responsibleId = TaskServices::getUserIdByFullName($taskData['responsible']);

        if (!$createdById || !$responsibleId) {
            file_put_contents('/home/bitrix/www/local/log/integrations/1cItil/test.log', 'Error: Could not find user ID(s) by full name.' . PHP_EOL, FILE_APPEND);
            return false;
        }

        $task = new \Bitrix\Tasks\Item\Task(0, $createdById);

        $task['SITE_ID'] = 's1';
        $task['TITLE'] = $taskData['theme'];
        $task['DESCRIPTION'] = "Заявка от инициатора: " . $taskData['initiator'] . " " . $taskData['number'] . "\n" . $taskData['description'];
        $task['RESPONSIBLE_ID'] = $responsibleId;
        $task['CREATED_BY'] = $createdById;
        $task['DATE_START'] = new \Bitrix\Main\Type\DateTime($taskData['data_start'], 'Y-m-d H:i:s');
        if (!empty($taskData['deadline'])) {
            $task['DEADLINE'] = new \Bitrix\Main\Type\DateTime($taskData['deadline'], 'Y-m-d H:i:s');
        }
        $task['PRIORITY'] = $taskData['priority'];
        $task['GROUP_ID'] = $taskData['group_id'];

        $result = $task->save();
        if ($result->isSuccess()) {
            $taskId = $task->getId();

            self::moveTaskToActiveSprint($taskId, $taskData['group_id']);
            return ['taskId' => $taskId, 'responsibleId' => $responsibleId];
        } else {
            print('Ошибка создании задачи!!!:');
            print_r($result->getErrors());
            return false;
        }
    }
    public static function moveTaskToActiveSprint(int $taskId, int $groupId): void
    {
        $itemService = new  \Bitrix\Tasks\Scrum\Service\ItemService();
        $scrumItem = $itemService->getItemBySourceId($taskId);
        if (!$itemService->getErrors() && !$scrumItem->isEmpty())
        {
            $sprintService = new  \Bitrix\Tasks\Scrum\Service\SprintService();
            $kanbanService = new  \Bitrix\Tasks\Scrum\Service\KanbanService();

            $sprint = $sprintService->getActiveSprintByGroupId($groupId);

            $scrumItem->setEntityId($sprint->getId());

            $pushService = (Loader::includeModule('pull') ? new \Bitrix\Tasks\Scrum\Service\PushService() : null);
            $itemService->changeItem($scrumItem, $pushService);

            $kanbanService->addTaskToNewStatus($sprint->getId(), $scrumItem->getSourceId());
        }
    }
}
?>

