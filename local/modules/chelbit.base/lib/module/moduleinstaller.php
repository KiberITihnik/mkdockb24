<?php

namespace ChelBit\Base\Module;

use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use ChelBit\Base\Installer\Core\InstallerException;

abstract class ModuleInstaller extends \CModule
{
    public $MODULE_ID;
    public $MODULE_VERSION;
    public $MODULE_VERSION_DATE;
    public $MODULE_NAME;
    public $MODULE_DESCRIPTION;
    public $PARTNER_NAME;
    public $PARTNER_URI;

    /**
     * @var string Пространство имён модуля
     */
    protected string $vendor;
    /**
     * @var string Наименование модуля
     */
    protected string $module;
    /**
     * @var string Путь до файла с версией модуля
     */
    protected string $moduleVersionPath = '';

    /**
     * @var array Массив установщиков модуля
     */
    protected array $installers = [];

    public function __construct()
    {
        if(!$this->MODULE_ID && (!$this->vendor || !$this->module))
            throw new InstallerException("Module ID not set");

        $this->MODULE_ID = "$this->vendor.$this->module";

        if($this->moduleVersionPath) {
            $arModuleVersion = [];
            include($this->moduleVersionPath);

            $this->MODULE_VERSION = $arModuleVersion["VERSION"];
            $this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
        }
    }

    /**
     * @throws LoaderException
     */
    public function DoInstall()
    {
        global $APPLICATION;
        try {
            $this->MODULE_ID === 'chelbit.base' || Loader::includeModule('chelbit.base') ?: throw new \Exception("Требуется установленный модуль 'chelbit.base'");
            RegisterModule($this->MODULE_ID);
            Loader::includeModule($this->MODULE_ID);

            $this->initInstallers();

            foreach ($this->installers as $installer) {
                $installer->install();
            }

            $this->customInstall();

        } catch (\Exception $exception) {
            UnRegisterModule($this->MODULE_ID);
            $APPLICATION->ThrowException($exception->getMessage());
            return false;
        }
    }

    protected function customInstall() {}

    /**
     * @throws LoaderException
     */
    public function DoUninstall()
    {
        global $APPLICATION;
        try {
            Loader::includeModule($this->MODULE_ID);

            $this->initInstallers();

            foreach ($this->installers as $installer) {
                $installer->uninstall();
            }

            $this->customUninstall();

            UnRegisterModule($this->MODULE_ID);
        } catch (\Exception $exception) {
            $APPLICATION->ThrowException($exception->getMessage());
            return false;
        }
    }

    protected function customUninstall() {}

    /**
     * Подгружает объекты установщиков модуля
     * @throws InstallerException
     */
    protected function initInstallers() {}
}