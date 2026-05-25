<?php
declare(strict_types=1);
use \Bitrix\Main\EventManager;
use \Bitrix\Main\ModuleManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
use \Bitrix\Main\IO\File;
use \Bitrix\Main\IO\Directory;
use \Bitrix\Iblock\IblockTable;
use \Bitrix\Main\Config\Option;
Loc::loadMessages(__FILE__);

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/classes/general/wizard.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/install/wizard_sol/utils.php");

class bit_filedownloads extends CModule
{
    private CMain $App;
    public function __construct()
    {
        $this->App = $GLOBALS['APPLICATION'];
        if (file_exists(__DIR__ . '/version.php')) {
            $arModuleVersion = array();
            include_once(__DIR__ . '/version.php');
            $this->MODULE_ID = str_replace('_', '.', get_class($this));
            $this->MODULE_VERSION = $arModuleVersion['VERSION'];
            $this->MODULE_VERSION_DATE = $arModuleVersion['VERSION_DATE'];
            $this->MODULE_NAME = Loc::getMessage(strtoupper(self::class) . '_MODULE_NAME');
            $this->MODULE_DESCRIPTION  = Loc::getMessage(strtoupper(self::class) . '_MODULE_DESCRIPTION');
            $this->PARTNER_NAME = Loc::getMessage(strtoupper(self::class) . '_PARTNER_NAME');
            $this->PARTNER_URI = 'https://chelyabinsk.1cbit.ru/';
        }
        return;
    }

    public function DoInstall()
    {
        global $DBType, $APPLICATION, $DB;

        try {
            ModuleManager::registerModule($this->MODULE_ID);
            Loader::includeModule($this->MODULE_ID);

            CopyDirFiles(__DIR__.'/js/', $_SERVER['DOCUMENT_ROOT'].'/local/js/'.$this->MODULE_ID.'/', true, true);
            
            EventManager::getInstance()->registerEventHandler('main', 'OnProlog', $this->MODULE_ID, '\\Bit\\FileDownloads\\EventManager', 'onProlog');
            \CAgent::AddAgent('\\Bit\\FileDownloads\\EventManager::cleanZipDir();', $this->MODULE_ID, "N", 86400);

            return true;
        } catch (Exception $e){
            $this->App->ThrowException(Loc::getMessage(strtoupper(self::class) . "_INSTALL_ERROR")." - ". $e->getMessage());
            $this->DoUninstall();
            return false;
        }
    }

    public function DoUninstall()
    {
        Loader::includeModule($this->MODULE_ID);
        
        EventManager::getInstance()->unRegisterEventHandler('main', 'OnProlog', $this->MODULE_ID, '\\Bit\\FileDownloads\\EventManager', 'onProlog');
        
        Directory::deleteDirectory($_SERVER["DOCUMENT_ROOT"] . '/local/js/'.$this->MODULE_ID.'/');
        \CAgent::RemoveModuleAgents($this->MODULE_ID);

        ModuleManager::unRegisterModule($this->MODULE_ID);

        return true;
    }
}
