<?php

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ModuleManager;
use Bitrix\Main\Config\Option;
use App\DealDistribution\Utils\Constants;
use Bitrix\Main\Application;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\EventManager;

Loc::loadMessages(__FILE__);

class bit_dealredactrestriction extends CModule
{
    public function __construct()
    {
        $this->MODULE_ID = "bit.dealredactrestriction";
        $this->MODULE_NAME = Loc::getMessage('APOLLON_ALLOWELAPSEDTIMECHANGE_FUNCTIONAL_NAME');
        $this->MODULE_DESCRIPTION = Loc::getMessage('APOLLON_ALLOWELAPSEDTIMECHANGE_FUNCTIONAL_DESCRIPTION');
        $this->PARTNER_NAME = Loc::getMessage('APOLLON_ALLOWELAPSEDTIMECHANGE_FUNCTIONAL_PARTNER_NAME');
        $this->PARTNER_URI = Loc::getMessage('APOLLON_ALLOWELAPSEDTIMECHANGE_FUNCTIONAL_PARTNER_URI');
        if(is_file(__DIR__ . '/version.php')) {
            include(__DIR__ . '/version.php');
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        } else {
            CAdminMessage::ShowMessage(Loc::getMessage('APOLLON_ALLOWELAPSEDTIMECHANGE_FUNCTIONAL_FILE_NOT_FOUND') . ' version.php');
        }
    }

    /**
     * @throws \Bitrix\Main\LoaderException
     * @throws \Exception
     */
    private function checkModules(): void
    {
    }

    /**
     * @return void
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\SystemException
     */
    public function DoInstall(): void
    {
        $this->checkModules();
        //        $this->InstallFiles();
        $this->InstallDB();
        $this->InstallEvents();
        ModuleManager::registerModule($this->MODULE_ID);
    }

    /**
     * @return void
     */
    public function InstallFiles(): void
    {
        CopyDirFiles(__DIR__ . '/js/', Application::getDocumentRoot() . '/local/js/', true, true);
    }

    /**
     * @return false|void
     * @throws \Bitrix\Main\SystemException
     * @throws \Exception
     */
    public function InstallDB()
    {
    }

    public function InstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->registerEventHandler("main", "OnProlog", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\ProcessController', "ExtensionLoad");
        $eventManager->registerEventHandler("crm", "OnAfterCrmDealUpdate", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\DealController', "onAfterUpdateActionHandler");
        $eventManager->registerEventHandler("crm", "OnBeforeCrmDealUpdate", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\DealController', "onBeforeUpdateActionHandler");
        return true;
    }

    /**
     * @throws \Bitrix\Main\ArgumentNullException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Exception
     */
    public function DoUninstall()
    {
        $this->checkModules();
        //        $this->UnInstallFiles();
        $this->UnInstallDB();
        $this->UnInstallEvents();
        ModuleManager::unRegisterModule($this->MODULE_ID);
    }

    /**
     */
    public function UnInstallFiles()
    {
        Directory::deleteDirectory(Application::getDocumentRoot() . '/local/js/bit/dealredactrestriction');

        Option::delete($this->MODULE_ID);
    }

    /**
     * @throws \Exception
     */
    public function UnInstallDB()
    {
    }

    public function UnInstallEvents()
    {
        $eventManager = EventManager::getInstance();
        $eventManager->unRegisterEventHandler("main", "OnProlog", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\ProcessController', "ExtensionLoad");
        $eventManager->unRegisterEventHandler("crm", "OnAfterCrmDealUpdate", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\DealController', "onAfterUpdateActionHandler");
        $eventManager->unRegisterEventHandler("crm", "OnBeforeCrmDealUpdate", $this->MODULE_ID, '\\Bit\\DealRedactRestriction\\Controller\\DealController', "onBeforeUpdateActionHandler");
        return true;
    }
}