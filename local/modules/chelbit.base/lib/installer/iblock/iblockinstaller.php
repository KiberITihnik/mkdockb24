<?php

namespace ChelBit\Base\Installer\Iblock;

use Bitrix\Iblock\IblockTable;
use Bitrix\Main\Config\Option;
use \Bitrix\Main\IO;
use \ChelBit\Base\IblockHelper;
use \ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/classes/general/wizard.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/install/wizard_sol/utils.php");

abstract class IblockInstaller extends BaseInstaller
{
    protected array $errors = [];
    protected array $installRights = [];
    protected static array $installedIds = [];
    protected static \Closure|\Generator $searchIblockGeneratorTemplate;
    protected static array $searchIblockIdGenerators = [];

    /**
     * Устанавливает инфоблок
     * @param string $iblockTypeId Тип инфоблока
     * @param string $iblockCode Символьный код инфоблока
     * @param string|array $siteId ID сайта(ов), к которым будет установлен инфоблок
     * @param bool $deleteData Удалять данные при вызове метода удаления
     * @throws InstallerException
     */
    public function __construct(
        protected string $iblockTypeId,
        protected string $iblockCode,
        protected string|array $siteId,
        protected bool $deleteData = false,
    )
    {
        if(!\Bitrix\Main\Loader::includeModule('iblock')) {
            throw new InstallerException("Module iblock not installed");
        }
        if (empty($this->iblockTypeId)) {
            throw new InstallerException("IBlock type id empty");
        }

        if (empty($this->iblockCode)) {
            throw new InstallerException("IBlock code empty");
        }

        if (empty($this->siteId)) {
            throw new InstallerException("IBlock code empty");
        }

    }

    public function install(): void
    {
        $existsIblockId = $this->getExistsIblockId();

        \Bitrix\Main\Diag\Debug::dumpToFile([
            $existsIblockId,
        ]);

        if(!$existsIblockId) {
            $connection = \Bitrix\Main\Application::getConnection();
            try {
                $connection->startTransaction();
                \Bitrix\Main\Diag\Debug::dumpToFile([
                    'install internal',
                ]);
                $result = $this->installInternal();
                $connection->commitTransaction();
            } catch(\Exception $e) {
                $connection->rollbackTransaction();
                throw new InstallerException($e->getMessage());
            }

            if(!$result) {
                throw new InstallerException("Ошибка установки инфоблока {$this->iblockCode}");
            }

            if(is_int($result)) {
                $this->result = +$result;
            }
        }
        else {
            $connection = \Bitrix\Main\Application::getConnection();
            try {
                $connection->startTransaction();
                \Bitrix\Main\Diag\Debug::dumpToFile([
                    'update internal',
                ]);
                $this->result = $this->updateInternal($existsIblockId);
                $connection->commitTransaction();
            } catch(\Exception $e) {
                $connection->rollbackTransaction();
                throw new InstallerException($e->getMessage());
            }

        }

        self::addInstalledIblock($this->iblockCode, +$this->result);

        parent::install();
    }

    abstract protected function installInternal();

    abstract protected function updateInternal(int $existsId);

    public static function addInstalledIblock(string $code, int $id) {
        self::$installedIds[$code] = $id;

        foreach(self::$searchIblockIdGenerators as $generator) {
            $generator->send([$code => $id]);
        }
    }


    public function uninstall(): void
    {
        $this->result = $iblockId = $this->getExistsIblockId() ?: null;

        if($this->deleteData && $iblockId) {
            $this->uninstallInternal($iblockId);
        }

        parent::uninstall();
    }

    protected function uninstallInternal(int $iblockId)
    {
        IblockTable::delete($iblockId);
    }


    public function getExistsIblockId() : int|null {
        $existsIblock = IblockTable::getRow([
            'select' => ['ID'],
            'filter' => ['IBLOCK_TYPE_ID' => $this->iblockTypeId, 'CODE' => $this->iblockCode]
        ]);

        if(($existsIblockId = intval($existsIblock["ID"])) && $existsIblockId > 0) {
            return $existsIblockId;
        }
        return null;
    }

    /**
     * Задаёт массив прав, который будет применён при установке инфоблока
     * @param array $rights
     * @return void
     */
    public function setInstallRights(array $rights) {
        $this->installRights = $rights;
    }
}