<?php

namespace ChelBit\CryptoIntegration\Events;

use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\EventResult;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\Page\Asset;
use ChelBit\Base\Installer\Core\ModuleEventHandler;
use ChelBit\Base\Helper;
use ChelBit\CryptoIntegration\Intranet;

class ChelbitTaskDocTemplates extends ModuleEventHandler
{
    protected string $targetModuleId = 'chelbit.taskdoctemplates';

    public static function OnTaskDocumentGenerated(\Bitrix\Main\Event $event): EventResult
    {
        $currentUserId = (int)\Bitrix\Main\Engine\CurrentUser::get()->getId();
        $args = $event->getParameters();
        $taskId = (int)$args['taskId'];
        $docFileId = (int)$args['docFileId'];

        if(!$taskId || !$currentUserId || !$docFileId)
            return new \Bitrix\Main\EventResult(
                \Bitrix\Main\EventResult::ERROR,

            );

        $parentTask = \Bitrix\Tasks\TaskTable::getById($taskId)->fetch();

        $parentTaskResponsibleId = (int)$parentTask['RESPONSIBLE_ID'];
        $responsibleId = Intranet::getUserManager($parentTaskResponsibleId) ?: $currentUserId;

        $deadLine = Intranet::addWorkDays(time(), 3);
        $deadLine = \Bitrix\Main\Type\DateTime::createFromTimestamp($deadLine);

        $taskParams = [
            'TITLE' => 'Подписание договора ЭЦП',
            'RESPONSIBLE_ID' => $currentUserId,
            'PARENT_ID' => $taskId,
            'CREATED_BY' => $currentUserId,
            'DEADLINE' => $deadLine,
            'ALLOW_CHANGE_DEADLINE' => 'N',
            'UF_TASK_WEBDAV_FILES' => [
                'n' . $docFileId,
            ],
            'TAGS' => [
                'ЭЦП',
            ],
        ];

        $task = new \Bitrix\Tasks\Control\Task($currentUserId);
        $task = $task->add($taskParams);

        return new \Bitrix\Main\EventResult(
            \Bitrix\Main\EventResult::SUCCESS,
            [
                'NEW_TASK_ID' => $task->get('ID'),
                'TASK_USER_ID' => CurrentUser::get()?->getId() ?: false,
            ],
        );
    }
}
