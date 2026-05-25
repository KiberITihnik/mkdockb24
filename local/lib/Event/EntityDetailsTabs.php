<?php

namespace Lib\Event;

use Bitrix\Main\EventResult;
use Bitrix\Main\Event;
use Local\Service\CrmCustomTabService;

/**
 * Управление вкладками в детальной карточке элемента сущности "crm".
 */
class EntityDetailsTabs
{
    /**
     * Получение актуальных вкладок элемента CRM.
     * @param Event $event
     * @return EventResult
     */
    public static function setCustomTabs(Event $event): EventResult
    {
        $entityId = $event->getParameter('entityID');
        $entityTypeID = $event->getParameter('entityTypeID');
        $tabs = $event->getParameter('tabs');

        $crmCustomTabService = new CrmCustomTabService();

        $tabs = $crmCustomTabService->getActualEntityTab($entityId, $entityTypeID, $tabs);

        return new EventResult(EventResult::SUCCESS, [
            'tabs' => $tabs,
        ]);
    }
}