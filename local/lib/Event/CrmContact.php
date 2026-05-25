<?php

namespace Lib\Event;

use Bitrix\Crm\Service\Container;
use Bitrix\Main\Localization\Loc;
use CCrmOwnerType;

class CrmContact
{
    public static function nameChange(array &$arFields): void
    {
        $number = ($arFields['ID'] > 0) ? $arFields['ID'] : '';

        $defaultTitleTemplate = Loc::getMessage('CRM_CONTACT_DEFAULT_TITLE_TEMPLATE', ['%NUMBER%' => $number]);

        if ($arFields['LAST_NAME'] === $defaultTitleTemplate) {
            $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);
            if (empty($contactFactory)) return;

            $contactItem = $contactFactory->getItem($number, ['ID']);
            if (empty($contactItem)) return;

            $contactItem->setLastName(null);
            $contactItem->setName($defaultTitleTemplate);

            $updateOperation = $contactFactory->getUpdateOperation($contactItem)
                ->disableAutomation()
                ->disableBizProc()
                ->disableCheckAccess()
                ->disableCheckFields()
                ->disableCheckRequiredUserFields()
                ->disableFieldProcession()
                ->disableSaveToHistory()
                ->disableBeforeSaveActions()
                ->disableAfterSaveActions()
                ->disableCheckWorkflows();

            $updateOperation->launch();
        }
    }
}