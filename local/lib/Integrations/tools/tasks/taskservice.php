<?php

namespace Local\Integrations\Tools\Tasks;


class TaskService
{
    const TASK_DEADLINE_DATA_FORMAT = 'd.m.Y H:i:s';

    public function __construct()
    {

    }

    private static function getSortedTaskByParentDeal($dealId = 0, $taskOrder = [])
    {
        if (intval($dealId) <= 0) return false;
        if (!is_array($taskOrder)) return false;

        $filter = [
            '=UF_CRM_TASK' => 'D_' . $dealId,
            'CHECK_PERMISSIONS' => 'N',
        ];
        $select = ['ID'];
        $task = \CTasks::GetList($taskOrder, $filter, $select)->Fetch();

        if (!$task) return false;
        return $task['ID'];
    }

    public static function getFirstTaskByParentDeal($dealId = 0)
    {
        if (intval($dealId) <= 0) return false;

        $taskId = self::getSortedTaskByParentDeal($dealId, $taskOrder = ['ID' => 'ASC']);
        if ($taskId === false) return false;
        return $taskId;
    }

    public static function getLastTaskByParentDeal($dealId = 0)
    {
        if (intval($dealId) <= 0) return false;

        $taskId = self::getSortedTaskByParentDeal($dealId, $taskOrder = ['ID' => 'DESC']);
        if ($taskId === false) return false;
        return $taskId;
    }

    public static function getTaskInstance($taskId = 0, $userId = 0)
    {
        $taskInstance = false;

        try {
            $taskInstance = \CTaskItem::getInstance($taskId, $userId);
        } catch (\Exception $err) {
        }

        return $taskInstance;
    }

    public static function getTasksWithSomeDaysToDeadline($days = 0)
    {
        if (!is_int($days) || $days < 0) return false;
        $offset = intval($days);
        $interval = 'P' . $offset . 'D';

        $date = new \DateTime();
        $date->add(new \DateInterval($interval));
        $deadline = $date->format('d.m.Y');

        $order = ['ID' => 'ASC'];
        $filter = [
            'ZOMBIE' => 'N',                    // Active task
            '!STATUS' => 5,
            '>=DEADLINE' => $deadline . ' 00:00:00',
            '<=DEADLINE' => $deadline . ' 23:59:59',
        ];
        $select = ['ID'];
        $dbTasks = \Bitrix\Tasks\Internals\TaskTable::getList(['order' => $order, 'filter' => $filter, 'select' => $select]);

        $selectedTaskIds = [];
        while ($task = $dbTasks->fetch()) {
            $selectedTaskIds[] = intval($task['ID']);
        }
        return $selectedTaskIds;
    }

    public static function moveTaskDeadlineAtSomeDays($taskId = 0, $days = 0, $setHighPriority = false)
    {
        global $USER;
        $taskId = intval($taskId);
        $days = intval($days);
        if ($taskId <= 0 || $days <= 0) return false;

        $userId = CS_USER_ADMIN_ID;
        $taskObject = self::getTaskInstance($taskId, $userId);
        if (!$taskObject) return false;

        $deadline = $taskObject->getData(false)['DEADLINE'];
        $date = new \DateTime($deadline);

        $interval = 'P' . $days . 'D';
        $date->add(new \DateInterval($interval));
        $newDeadline = $date->format(self::TASK_DEADLINE_DATA_FORMAT);

        $update = ['DEADLINE' => $newDeadline];
        if ($setHighPriority) $update['PRIORITY'] = 2;          // Set task priority high
        $taskObject->update($update);
        unset($taskObject);
        return true;
    }

    public function getTaskByParentDeal($dealId = 0, $taskOrder = ['ID' => 'ASC'])
    {  // Первая задача в обращении
        if (intval($dealId) <= 0) return false;

        $filter = [
            '=UF_CRM_TASK' => 'D_' . $dealId,
            'CHECK_PERMISSIONS' => 'N',
        ];
        $select = ['ID'];
        $task = \CTasks::GetList($taskOrder, $filter, $select)->Fetch();

        if (!$task) return false;

        return $task['ID'];
    }

    public function closeTaskSet($tasks = [])
    {
        $notClosedTasks = [];
        if (!isset($tasks) || count($tasks) === 0) return $notClosedTasks;

        foreach ($tasks as $taskID) {
            $res = $this->closeTask($taskID);
            if (!$res) {
                $notClosedTasks[] = $taskID;
                continue;
            }
        }
        unset($taskID);

        return $notClosedTasks;
    }

    public function closeTask($taskId = 0)
    {
        if (intval($taskId) <= 0) return false;

        $userId = CS_USER_ADMIN_ID;
        $taskObject = self::getTaskInstance($taskId, $userId);
        if (!$taskObject) return false;

        $isTaskCloseOk = true;
        try {
            $taskObject->complete();
        } catch (\Exception $err) {
            $isTaskCloseOk = false;
            echo $err->getMessage() . PHP_EOL;
        }
        if (!$isTaskCloseOk) return false;

        unset($taskObject);
        return true;
    }

}