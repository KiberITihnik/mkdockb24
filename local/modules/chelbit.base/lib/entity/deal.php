<?php

namespace ChelBit\Base\Entity;

class Deal extends CrmEntity
{
    protected static ?int $entityId = \CCrmOwnerType::Deal;
    protected static \Bitrix\Crm\Service\Factory $entityFactory;
}