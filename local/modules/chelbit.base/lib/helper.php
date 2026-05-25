<?php

namespace ChelBit\Base;

use \Bitrix\Main\Config\Option;

class Helper
{
    static protected string $vendor = 'chelbit';
    static protected string $moduleId = 'chelbit.base';
    static function getModuleInstallDir() : string
    {
        return __DIR__ . '/../install';
    }

    static function getVendor() : string {
        return self::$vendor;
    }

    static function getModuleId() : string {
        return self::$moduleId;
    }

    static function getModulePath() : string {
        return dirname(__DIR__.'..');
    }
}