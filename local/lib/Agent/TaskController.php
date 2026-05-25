<?php
namespace Lib\Agent;

class TaskController
{
    public static function updateDealFieldAgent($taskId)
    {
        $taskId = (int)$taskId;
        if ($taskId <= 0) return "";

        // 1. Теперь данные 100% в базе, читаем их
        $task = \Bitrix\Tasks\Internals\TaskTable::getList([
            'filter' => ['ID' => $taskId],
            'select' => ['ID', 'UF_CRM_TASK', 'CREATED_DATE']
        ])->fetch();

        if ($task && !empty($task['UF_CRM_TASK'])) {
            // UF_CRM_TASK обычно массив типа ["D_123"]
            $crmId = is_array($task['UF_CRM_TASK']) ? $task['UF_CRM_TASK'][0] : $task['UF_CRM_TASK'];

            if (str_starts_with($crmId, 'D_')) {
                $dealId = (int)str_replace('D_', '', $crmId);
                $dateCreated = $task['CREATED_DATE']->toString();
                // 2. Обновляем поле в сделке
                \Bitrix\Crm\DealTable::update($dealId, [
                    'UF_CRM_1616697860109' => $dateCreated
                ]);
            }
        }

        return ""; // Агент удалится после выполнения
    }
}