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

class IblockXmlInstaller extends IblockInstaller
{

    /**
     * Устанавливает инфоблок из файла XML
     * @param string $xmlFilePath Путь к файлу XML
     * @param string $iblockTypeId Тип инфоблока
     * @param string $iblockCode Символьный код инфоблока
     * @param string|array $siteId ID сайта(ов), к которым будет установлен инфоблок
     * @param bool $deleteData Удалять данные при вызове метода удаления
     * @throws InstallerException
     */
    public function __construct(
        protected string $xmlFilePath,
        protected string $iblockTypeId,
        protected string $iblockCode,
        protected string|array $siteId,
        protected bool $deleteData = false,
    )
    {
        if (empty($this->xmlFilePath)) {
            throw new InstallerException("XML file path empty");
        }

        if(!file_exists($this->xmlFilePath)) {
            throw new InstallerException("XML file not found at $this->xmlFilePath");
        }

        parent::__construct(
            $this->iblockTypeId,
            $this->iblockCode,
            $this->siteId,
            $this->deleteData
        );
    }


    protected function installInternal()
    {
        return \WizardServices::ImportIBlockFromXML(
            $this->xmlFilePath,
            $this->iblockCode,
            $this->iblockTypeId,
            $this->siteId,
            $this->installRights ?: [1 => 'X', 2 => 'R'],
        );
    }

    protected function updateInternal(int $existsId)
    {
        // TODO: Implement updateInternal() method.
    }

    public static function addIblockElementProperty(string $code, $searchingCode) {
        if(isset(self::$installedIds[$code]))
            return self::$installedIds[$code];

        \Bitrix\Main\Diag\Debug::dumpToFile('pre search generator');

        self::$searchIblockIdGenerators[] = (function () use ($code, $searchingCode) {
            $foundId = null;

            while(!is_int($foundId)) {
                $installedIds = self::$installedIds;
                \Bitrix\Main\Diag\Debug::dumpToFile([
                    '$installedIds' => $installedIds
                ]);
                if(($sendedValue = (yield)) && !empty($sendedValue)) {
                    if(is_array($sendedValue)) {
                        \Bitrix\Main\Diag\Debug::dumpToFile([
                            '$installedIds search' => $installedIds,
                            '$code' => $sendedValue,
                            '$id' => $sendedValue
                        ]);

                        foreach($sendedValue as $addedCode => $addedId) {
                            if($code === $addedCode) {
                                $foundId = $addedId;
                            }
                        }
                    }
                }
            }

            \Bitrix\Main\Diag\Debug::dumpToFile([
                '$foundId' => $foundId,
                '$foundCode' => $code,
                '$searchingCode' => $searchingCode,
            ]);

            // TODO $id найден / добавлен, добавляем свойство

        })();
    }
}