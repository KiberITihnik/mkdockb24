<?php

namespace Lib\Event;

use Bitrix\Crm;
use Bitrix\Crm\ActivityTable;
use Bitrix\Crm\DealTable;
use Bitrix\Main\Loader;
use Bitrix\Crm\Timeline\TimelineManager;

class Itgrix
{
    public static function onCallEndHandler($arFields)
    {
        if (empty($arFields['CALL_ID'])
            || $arFields['CALL_FAILED_CODE'] != 200
            || ($arFields['CALL_TYPE'] != 2 && $arFields['CALL_TYPE'] != 3)
        ) {
            return;
        }

        // Находим ID дела звонка
        $activity = ActivityTable::getRow([
            'filter' => [
                '=PROVIDER_ID' => 'VOXIMPLANT_CALL',
                '=ORIGIN_ID' => 'VI_'.$arFields['CALL_ID']
            ],
            'select' => ['ID']
        ]);

        if (empty($activity['ID'])) {
            return;
        }

        // Находим сделку, к которой привязан данный звонок
        $deal = DealTable::getRow([
            'filter' => [
                '=UF_CRM_1751962122844' => $arFields['CALL_ID'],
            ],
            'select' => ['ID', 'CONTACT_ID']
        ]);

        if (empty($deal['ID'])) {
            return;
        }

        $bindings = [
            ['OWNER_ID' => $deal['ID'], 'OWNER_TYPE_ID' => \CCrmOwnerType::Deal],
        ];

        if (!empty($deal['CONTACT_ID'])) {
            $bindings[] = ['OWNER_ID' => $deal['CONTACT_ID'], 'OWNER_TYPE_ID' => \CCrmOwnerType::Contact];
        }

        // Обновляем привязку
        \CCrmActivity::Update(
            $activity['ID'],
            [
                'BINDINGS' => $bindings
            ],
            false,
            true
        );
    }

    public static function onCallStartHandler($arFields)
    {

        if (empty($arFields['CALL_ID']) || empty($arFields['USER_ID'])) {
            return;
        }

        if (!Loader::includeModule('voximplant') || !Loader::includeModule('crm')) {
            return;
        }

        $crmEntity = \Bitrix\Voximplant\Model\CallCrmEntityTable::getRow([
            'select' => ['ENTITY_TYPE', 'ENTITY_ID'],
            'filter' => [
                '=CALL_ID' => $arFields['CALL_ID'],
                '=IS_PRIMARY' => 'Y'
            ]
        ]);

        if (!$crmEntity) {
            $crmEntity = \Bitrix\Voximplant\Model\CallCrmEntityTable::getRow([
                'select' => ['ENTITY_TYPE', 'ENTITY_ID'],
                'filter' => [
                    '=CALL_ID' => $arFields['CALL_ID']
                ]
            ]);
        }

        if (!$crmEntity) {
            return;
        }

        $contactId = 0;
        $entityType = $crmEntity['ENTITY_TYPE'];
        $entityId = $crmEntity['ENTITY_ID'];

        if ($entityType === \CCrmOwnerType::ContactName && $entityId > 0) {
            $contactId = $entityId;
        } elseif ($entityType === \CCrmOwnerType::DealName && $entityId > 0) {
            $deal = DealTable::getRow([
                'filter' => ['=ID' => $entityId],
                'select' => ['CONTACT_ID']
            ]);
            if ($deal && !empty($deal['CONTACT_ID'])) {
                $contactId = $deal['CONTACT_ID'];
            }
        }

        if ($contactId > 0) {
            try {
                $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Contact);
                if ($factory) {
                    $item = $factory->getItem($contactId);
                    if ($item) {
                        $item->setAssignedById($arFields['USER_ID']);

                        $operation = $factory->getUpdateOperation($item);
                        $operation->disableCheckAccess();
                        $operation->disableCheckFields();
                        $operation->disableSaveToHistory();
                        $operation->disableSaveToTimeline();


                        $operation->removeAction(
                            \Bitrix\Crm\Service\Operation::ACTION_AFTER_SAVE,
                            \Bitrix\Crm\Service\Operation\Action\Compatible\SocialNetwork\ProcessSendNotification\WhenUpdatingEntity::class
                        );

                        $operation->launch();
                    }
                }
            } catch (\Throwable $e) {
                file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/onCallStart_change_contact_assigned.log', ("Itgrix onCallStartHandler Error: " . $e->getMessage()), FILE_APPEND);
            }
        }
    }
}