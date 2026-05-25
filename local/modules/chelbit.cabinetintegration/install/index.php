<?php

use Bitrix\Main\Application;
use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use ChelBit\Base\Helper;

use ChelBit\Base\Installer\Core\CustomInstaller;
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
use ChelBit\CabinetIntegration\Entity\LkFlApiTable;

class_exists('\ChelBit\Base\Module\ModuleInstaller') ?: include($_SERVER["DOCUMENT_ROOT"].'/local/modules/chelbit.base/lib/module/moduleinstaller.php');
class_exists('\ChelBit\Base\Module\ModuleInstaller') ?: include($_SERVER["DOCUMENT_ROOT"].'/bitrix/modules/chelbit.base/lib/module/moduleinstaller.php');

if(!class_exists('\ChelBit\Base\Module\ModuleInstaller'))
    return;

class ChelBit_CabinetIntegration extends ModuleInstaller
{
    public $MODULE_NAME = "Первый БИТ. Интеграция c ЛК ФЛ 2.0";
    public $MODULE_DESCRIPTION = "";
    public $PARTNER_NAME = "«Первый Бит» (Челябинск)";
    public $PARTNER_URI = "https://chelyabinsk.1cbit.ru/";

    protected string $vendor = 'chelbit';
    protected string $module = 'cabinetintegration';
    protected string $moduleVersionPath = __DIR__.'/version.php';


    /**
     * @throws InstallerException
     */
    protected function initInstallers(): void
    {
        $this->installers = [
            new EventsInstaller($this->MODULE_ID, 'ChelBit\\' . ucfirst($this->module), __DIR__ . '/../lib/events'),
            new CustomInstaller(function () {
                if(!Application::getConnection()->isTableExists(LkFlApiTable::getTableName()))
                    LkFlApiTable::getEntity()->createDBTable();
            }, function(){
                if(Application::getConnection()->isTableExists(LkFlApiTable::getTableName()))
                    Application::getConnection()->dropTable(LkFlApiTable::getTableName());
            }),
            new CustomInstaller(function () {
                \CAgent::AddAgent('\\ChelBit\\CabinetIntegration\\Agents\\ClearAgent::run();', $this->MODULE_ID,);
            }, function () {
                \CAgent::RemoveAgent('\\ChelBit\\CabinetIntegration\\Agents\\ClearAgent::run();', $this->MODULE_ID);
            }),
        ];
    }
}