<?php

namespace ChelBit\Base;

use Bitrix\Iblock\IblockTable;
use \Bitrix\Main\Config\Option;

class IblockHelper
{

    static function getIblockIdByCode(string $code) : int|false {
        if(empty($code))
            throw new \Exception("Iblock code is empty");

        $iblock = IblockTable::getList([
            'filter' => [
                'CODE' => $code
            ],
            'select' => [
                "ID"
            ],
        ])->fetch();

        return $iblock && $iblock["ID"] ? +$iblock["ID"] : false;
    }

    static function getIblockClassByCode(string $code) : string|false {
        $iblockId = self::getIblockIdByCode($code);
        return $iblockId ? self::getIblockClassById($iblockId) : false;
    }

    static function getIblockClassById(int $iblockId) : string|false {
        return $iblockId > 0 ? \Bitrix\Iblock\Iblock::wakeUp($iblockId)->getEntityDataClass() : false;
    }


    static function getFieldIdByCode(int $iblockId, string $code) : string {
        if(!\Bitrix\Main\Loader::includeModule('iblock'))
            throw new \Exception('Module iblock is not installed');

        $field = \Bitrix\Iblock\PropertyTable::getRow([
            'filter' => [
                'IBLOCK_ID' => $iblockId,
                'CODE' => $code,
            ],
            'select' => ['ID'],
        ]);

        return $field ? (string) $field["ID"] : '';
    }
}