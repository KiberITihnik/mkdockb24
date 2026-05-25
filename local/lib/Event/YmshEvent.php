<?php
namespace Lib\Event;


use Bitrix\Main\ArgumentException;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Engine\CurrentUser;
use \Bitrix\Main\Entity\Event;
use \Bitrix\Bizproc;
use Bitrix\Main\EventManager;
use Lib\Handler;
use Bitrix\Crm\Service;

class YmshEvent
{
    /**
     * @throws ArgumentException
     */
    public static function DelegateTaskChangeResponse(Event $event): void
    {
        $arFields = $event->getParameter("fields");
        $object = $event->getParameter("object");

        if(!empty($arFields['ASSIGNED_BY_ID'])){
            $eventManager = EventManager::getInstance();
            $handlers = $eventManager->findEventHandlers('bizproc', 'OnTaskDelegate');

            foreach ($handlers as $key => $handler) {
                $eventManager->removeEventHandler($handler['FROM_MODULE_ID'], $handler['MESSAGE_ID'], $key);
            }
            $tasks = \CBPTaskService::GetList(
                [],
                ['DOCUMENT_ID' => "DYNAMIC_{$object->getEntityTypeId()}_{$object->getId()}", "!USER_ID" => $arFields['ASSIGNED_BY_ID'], 'STATUS' => \CBPTaskUserStatus::Waiting],
                false,
                false,
                ['ID', 'USER_ID']
            );
            while($task = $tasks->fetch()){
                $currentUserId = 1;
                $taskService = new Bizproc\Api\Service\TaskService(
                    new Bizproc\Api\Service\TaskAccessService($currentUserId)
                );

                $tasksRequest = new Bizproc\Api\Request\TaskService\DelegateTasksRequest([$task['ID']], $task['USER_ID'], $arFields['ASSIGNED_BY_ID'], $currentUserId);
                $delegateTaskResult = $taskService->delegateTasks($tasksRequest);
                if (!$delegateTaskResult->isSuccess())
                {
                    Debug::writeToFile($delegateTaskResult->getErrors(), 'delegate');
                }
            }

            foreach ($handlers as $handler) {
                $eventManager->AddEventHandler($handler['FROM_MODULE_ID'], $handler['MESSAGE_ID'], $handler['CALLBACK']);
            }
        }
    }

    public static function ProhibitionOfModification(){
        global $APPLICATION;
        if (preg_match('~^/crm/type/(\d+)/details/(\d+)(?:/|$)~', $APPLICATION->GetCurPage(), $matches)) {
            $typeIdMatch = $matches[1];
			$elemIdMatch = $matches[2];
            if($elemIdMatch == 0)
                return;
            if ($typeIdMatch == 1032 && $elemIdMatch) {

                $container = Service\Container::getInstance();
                $factory = $container->getFactory($typeIdMatch);
                if (!$factory)
                    return;

                $item = $factory->getItem($elemIdMatch);
                if (!$item)
                    return;
                
                if($item->getCategoryId() != 26)
                    return;
                $stageDefault = 'DT'.$typeIdMatch.'_'.$item->getCategoryId().':6';
                if (!CurrentUser::get()->isAdmin() && !Handler::getGroupsUser()) {
                    $isResponsible = ($item->getAssignedById() == CurrentUser::get()->getId());
                    $isDefaultStage = ($stageDefault === $item->getStageId());

                    if ($stageDefault !== $item->getStageId() || ($isDefaultStage && !$isResponsible)) {
                        \Bitrix\Main\UI\Extension::load('chelbit.prohibitionOfModification');
                    }
                }
            }
        }
    }
}