<?php

namespace ChelBit\Base\Entity;

use Bitrix\Crm\Item;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\UserTable;

class Contact extends CrmEntity
{
    protected static ?int $entityId = \CCrmOwnerType::Contact;
    protected static \Bitrix\Crm\Service\Factory $entityFactory;

    public static function getUserContact(int $userId): Item|false
    {
        $user = UserTable::getList([
            'filter' => [
                'ID' => $userId,
            ],
            'select' => [
                'CONTACT_ID' => 'UF_LK_USER'
            ]
        ])->fetch();


        return !empty($user["CONTACT_ID"]) ? Container::getInstance()->getFactory(\CCrmOwnerType::Contact)?->getItem($user['CONTACT_ID']) : false;
    }
}