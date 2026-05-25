<?php

namespace ChelBit\Base\Entity;

class Lead extends CrmEntity
{
    protected static ?int $entityId = \CCrmOwnerType::Lead;
    protected static \Bitrix\Crm\Service\Factory $entityFactory;
}