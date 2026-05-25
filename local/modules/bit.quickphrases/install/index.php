<?php

use \Bitrix\Main\Application;
use \Bitrix\Main\EventManager;
use \Bitrix\Main\Loader;
use \Bitrix\Main\ModuleManager;
use \Bitrix\Main\Config\Option;
use \Bitrix\Main\Entity\Base;
use \Bitrix\Main\IO\Directory;
use \Bitrix\Iblock\IblockTable;
use \BIT\QuickPhrases\Helpers\QuickPhrasesIblock;

global $MESS;

IncludeModuleLangFile(__FILE__);

class bit_quickphrases extends CModule
{
    const MIN_VERSION = '14.00.00';

    public function __construct()
    {
        $arModuleVersion = [];
        include(__DIR__ . '/version.php');

        $this->MODULE_NAME = GetMessage('BIT_QUICKPHRASES_MODULE_NAME');
        $this->MODULE_DESCRIPTION = GetMessage('BIT_QUICKPHRASES_MODULE_DESCRIPTION');
        $this->MODULE_VERSION = $arModuleVersion['VERSION'];
        $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
        $this->MODULE_ID = 'bit.quickphrases';
        $this->MODULE_SORT = 100;
        $this->SHOW_SUPER_ADMIN_GROUP_RIGHTS = 'N';
        $this->MODULE_GROUP_RIGHTS = 'N';
        $this->PARTNER_NAME = GetMessage('BIT_QUICKPHRASES_PARTNER_NAME');
        $this->PARTNER_URI = GetMessage('BIT_QUICKPHRASES_PARTNER_URI');
    }

    public function DoInstall()
    {
        if (!check_bitrix_sessid() || !CheckVersion(ModuleManager::getVersion('main'), self::MIN_VERSION)) {
            return false;
        }

        ModuleManager::registerModule($this->MODULE_ID);

        $this->InstallDB();
        $this->InstallEvents();
        $this->InstallFiles();

        Loader::includeModule($this->MODULE_ID);
    }

    public function DoUninstall()
    {
        if (!check_bitrix_sessid()) {
            return false;
        }

        Loader::includeModule($this->MODULE_ID);

        $this->UnInstallFiles();
        $this->UnInstallEvents();
        $this->UnInstallDB();
        
        ModuleManager::unRegisterModule($this->MODULE_ID);

        return true;
    }

    public function InstallDB()
    {
        $moduleId = $this->MODULE_ID;

        Loader::includeModule($moduleId);

        $iblockId = QuickPhrasesIblock::createQuickPhrasesIblock();
        Option::set($this->MODULE_ID, 'iblock_id', $iblockId);
        
        return true;
    }

    public function UnInstallDB()
    {
        $moduleId = $this->MODULE_ID;
        Loader::includeModule($moduleId);

        QuickPhrasesIblock::deleteQuickPhrasesIblock();
        Option::delete($moduleId);

        return true;
    }

    public function InstallFiles()
    {
        CopyDirFiles(
            $_SERVER['DOCUMENT_ROOT'] . '/local/modules/' . $this->MODULE_ID . '/install/js/',
            $_SERVER['DOCUMENT_ROOT'] . '/local/js',
            true, 
            true
        );
        return true;
    }

    public function UnInstallFiles()
    {
        Directory::deleteDirectory($_SERVER['DOCUMENT_ROOT'] . '/local/js/' . $this->MODULE_ID);
        return true;
    }

    public function InstallEvents()
	{
        EventManager::getInstance()->registerEventHandler(
            'main',
            'OnEpilog',
            $this->MODULE_ID,
            '\\Bit\\QuickPhrases\\EventHandlers\\Main\\Handler',
            'initJSExtenstions'
        );
        EventManager::getInstance()->registerEventHandler(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            '\\Bit\\QuickPhrases\\EventHandlers\\Iblock\\UserGroupIblockProperty',
            'GetUserTypeDescription'
        );
	}

	public function UnInstallEvents()
	{
        EventManager::getInstance()->unRegisterEventHandler(
            'main',
            'OnEpilog',
            $this->MODULE_ID,
            '\\Bit\\QuickPhrases\\EventHandlers\\Main\\Handler',
            'initJSExtenstions'
        );
        EventManager::getInstance()->unRegisterEventHandler(
            'iblock',
            'OnIBlockPropertyBuildList',
            $this->MODULE_ID,
            '\\Bit\\QuickPhrases\\EventHandlers\\Iblock\\UserGroupIblockProperty',
            'GetUserTypeDescription'
        );
	}
}