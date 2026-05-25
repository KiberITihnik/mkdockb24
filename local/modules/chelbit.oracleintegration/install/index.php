<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use ChelBit\Base\Helper;

use ChelBit\Base\Installer\Core\GroupInstaller;
use ChelBit\Base\Installer\Core\InstallerException;
use ChelBit\Base\Installer\Core\EventsInstaller;
use ChelBit\Base\Installer\Core\InstallMode;
use ChelBit\Base\Installer\Core\UrlRewriteInstaller;
use ChelBit\Base\Installer\File\FileCopyInstaller;
use ChelBit\Base\Installer\File\FileSymlinkInstaller;
use ChelBit\Base\Installer\Iblock\IblockInstaller;
use ChelBit\Base\Installer\Iblock\IblockRightsInstaller;
use ChelBit\Base\Module\ModuleInstaller;

class_exists('\ChelBit\Base\Module\ModuleInstaller') ?: include($_SERVER["DOCUMENT_ROOT"].'/local/modules/chelbit.base/lib/module/moduleinstaller.php');
class_exists('\ChelBit\Base\Module\ModuleInstaller') ?: include($_SERVER["DOCUMENT_ROOT"].'/bitrix/modules/chelbit.base/lib/module/moduleinstaller.php');

if(!class_exists('\ChelBit\Base\Module\ModuleInstaller'))
    return;

class ChelBit_OracleIntegration extends ModuleInstaller
{
    public $MODULE_NAME = "Первый БИТ. Интеграция с Oracle";
    public $MODULE_DESCRIPTION = "";
    public $PARTNER_NAME = "«Первый Бит» (Челябинск)";
    public $PARTNER_URI = "https://chelyabinsk.1cbit.ru/";

    protected string $vendor = 'chelbit';
    protected string $module = 'oracleintegration';
    protected string $moduleVersionPath = __DIR__.'/version.php';


    /**
     * @throws InstallerException
     */
    protected function initInstallers(): void
    {
        $this->installers = [

        ];
    }
}