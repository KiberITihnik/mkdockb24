<?php

namespace ChelBit\Base\Entity;

use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Service\Factory;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\SystemException;

/**
 * Класс для операций с CRM сущностями напрямую через статический вызов методов
 */
abstract class CrmEntity {
    protected static ?int $entityId = null;

    /**
     * @throws LoaderException
     */
    public static function getFactory()
    {
        if(!(Loader::includeModule('crm')))
            throw new SystemException("CRM module not included");

        if(empty(static::$entityFactory)) {
            $container = Container::getInstance();

            if(empty(static::$entityId)) {
                throw new SystemException("Empty entity ID in ".static::class." factory class");
            }

            static::$entityFactory = $container->getFactory(static::$entityId);
            if (empty(static::$entityFactory)) {
                throw new SystemException("Error in get ".static::class." factory");
            }
        }

        return static::$entityFactory;
    }

    public static function getItems(array $parameters = []) {
        return static::getFactory()->getItems($parameters);
    }

    public static function getItem(int $id) {
        return static::getFactory()->getItem($id);
    }

    public static function getDataClass() {
        return static::getFactory()->getDataClass();
    }
}