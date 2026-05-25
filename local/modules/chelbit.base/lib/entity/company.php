<?php

namespace ChelBit\Base\Entity;

class Company extends CrmEntity
{
    protected static \Bitrix\Crm\Service\Factory $entityFactory;
    protected static ?int $entityId = \CCrmOwnerType::Company;
}