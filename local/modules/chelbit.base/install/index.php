<?php

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Localization\Loc;
use ChelBit\Base\Installer\Core\EventsInstaller;
use ChelBit\Base\Installer\Core\InstallerException;
use ChelBit\Base\Module\ModuleInstaller;

require(__DIR__.'/../autoload.php');

class ChelBit_Base extends ModuleInstaller
{
    public $MODULE_NAME = "Первый БИТ. Базовый модуль";
    public $PARTNER_NAME = "«Первый Бит» (Челябинск)";
    public $PARTNER_URI = "https://chelyabinsk.1cbit.ru/";

    protected string $vendor = 'chelbit';
    protected string $module = 'base';
    protected string $moduleVersionPath = __DIR__.'/version.php';

}