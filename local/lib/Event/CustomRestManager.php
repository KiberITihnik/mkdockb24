<?php

namespace Lib\Event;

class CustomRestManager
{
    /**
     * @return array[]
     */
    public static function OnRestServiceBuildDescription(): array
    {
        return [
            'crm' => [
                'crm.companybyphone.list' => [
                    'callback' => ['Local\Service\CustomRest\CrmCompanyListByPhone', 'getCompanyListByPhone'],
                    'options' => [],
                ],
                'crm.contactbyphone.list' => [
                    'callback' => ['Local\Service\CustomRest\CrmContactListByPhone', 'getContactListByPhone'],
                    'options' => [],
                ],
                'crm.contact.customlist' => [
                    'callback' => ['Local\Service\CustomRest\CrmContactCustomList', 'getContactList'],
                    'options' => [],
                ],
                'crm.entity.customMergeBatch' => [
                    'callback' => ['Local\Service\CustomRest\CrmEntityCustomMergeBatch', 'mergeBatch'],
                    'options' => [],
                ],
            ]
        ];
    }
}