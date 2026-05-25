<?php

namespace ChelBit\Base\Installer\Core;

use \ChelBit\Base\Installer\Core\InstallerException;
use \Bitrix\Main\IO;
use \ChelBit\Base\Installer\Core\Installable;

class InstallMode
{
    public static $install = true;
    public static $uninstall = false;
    public static $installMethod = 'install';
    public static $uninstallMethod = 'uninstall';

    public static function isInstallMethod(string $method) : bool {
        return $method === self::$installMethod;
    }

    public static function isUninstallMethod(string $method) : bool {
        return $method === self::$uninstallMethod;
    }
}