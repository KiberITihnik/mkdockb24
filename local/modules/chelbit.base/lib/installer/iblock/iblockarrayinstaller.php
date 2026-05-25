<?php

namespace ChelBit\Base\Installer\Iblock;

use Bitrix\Iblock\Iblock;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Main\Config\Option;
use \Bitrix\Main\IO;
use \ChelBit\Base\IblockHelper;
use \ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/classes/general/wizard.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/install/wizard_sol/utils.php");

class IblockArrayInstaller extends IblockInstaller
{
    private array $existsProperties = [];

    /**
     * Устанавливает инфоблок из структуры в виде массива, так, как он передавался бы в \CIBlock::Add|Update. В ключе PROPERTIES передаются пользовательские свойства инфоблока так, как они бы передавались в \CIBlockProperty::Add|Update. Ключ должен быть текстовым.
     * TODO на данный момент не выполняется проверка на изменение структуры по сравнению с текущей, если ИБ существует, то метод Update выполнится. Нужно исправить
     * @param array $structure Структура инфоблока
     * @param string $iblockTypeId Тип инфоблока
     * @param string $iblockCode Символьный код инфоблока
     * @param string|array $siteId ID сайта(ов), к которым будет установлен инфоблок
     * @param bool $deleteData Удалять данные при вызове метода удаления
     * @throws InstallerException
     */
    public function __construct(
        protected array $structure,
        protected string $iblockTypeId,
        protected string $iblockCode,
        protected string|array $siteId,
        protected bool $deleteData = false,
    )
    {
        if (empty($this->structure)) {
            throw new InstallerException("IBlock structure empty");
        }

        if (empty($this->iblockTypeId)) {
            throw new InstallerException("IBlock type id empty");
        }

        if (empty($this->iblockCode)) {
            throw new InstallerException("IBlock code empty");
        }

        if (empty($this->siteId)) {
            throw new InstallerException("IBlock site id empty");
        }

        parent::__construct($this->iblockTypeId, $this->iblockCode, $this->siteId, $this->deleteData);

    }


    private function validateStructure(): void {
        if (empty($this->structure['NAME'])) {
            throw new InstallerException("IBlock name empty");
        }

        foreach($this->structure["PROPERTIES"] as $property) {
            if(!is_array($property))
                throw new InstallerException("Свойство должно быть массивом");

            if(!is_string($property["CODE"]))
                throw new InstallerException("Код свойства должен быть строковым значением");
        }
    }

    private function createIblock(): int {
        $fields = $this->getIblockFields();

        $iblock = new \CIBlock();
        $addId = $iblock->Add($fields);
        if (!is_int($addId) || !empty($iblock->LAST_ERROR)) {
            throw new InstallerException("Ошибка создания инфоблока: ".$iblock->LAST_ERROR);
        }

        return $addId;
    }

    private function changeIblock(int $id): int {
        $fields = $this->getIblockFields();

        $iblock = new \CIBlock();
        $updateId = $iblock->Update($id, $fields);
        \Bitrix\Main\Diag\Debug::dumpToFile('updating iblock');
        \Bitrix\Main\Diag\Debug::dumpToFile($iblock);
        \Bitrix\Main\Diag\Debug::dumpToFile($updateId);
        if (!is_bool($updateId) || !empty($iblock->LAST_ERROR)) {
            throw new InstallerException("Ошибка изменения инфоблока: ".$iblock->LAST_ERROR);
        }

        return $updateId;
    }

    protected function getIblockFields() {
        $fields = [
            'ACTIVE' => $this->structure['ACTIVE'] ?: 'Y',
            'CODE' => $this->iblockCode,
            'IBLOCK_TYPE_ID' => $this->iblockTypeId,
            'SITE_ID' => is_array($this->siteId) ? $this->siteId : [$this->siteId],
        ];

        return array_merge($this->structure, $fields);
    }

    protected function installInternal(): int {
        $this->validateStructure();

        $iblockId = $this->createIblock();
        $this->migrateIblockProperties($iblockId, $this->structure["PROPERTIES"] ?: []);
//        $this->setIblockSites($iblockId, $this->siteId);

        return $iblockId;
    }

    protected function updateInternal(int $existsId) {
        $this->validateStructure();

        $this->changeIblock($existsId);
        $this->loadExistsProperties($existsId);
        $this->migrateIblockProperties($existsId, $this->structure["PROPERTIES"] ?: []);
//        $this->setIblockSites($existsId, $this->siteId);

        return $existsId;
    }


    /**
     * Searches for an infoblock with the given code and adds a property to an element of the given infoblock.
     * If the infoblock does not exist, it creates a generator that will be activated when the installer adds the infoblock.
     * @param string $searchIblockCode Code of the infoblock to search for
     * @param int $iblockId ID of the infoblock to add a property to
     * @param mixed $property Property data
     */
    public function addIblockElementProperty(string $searchIblockCode, int $iblockId, mixed $property) {
        if(isset(self::$installedIds[$searchIblockCode]) && self::$installedIds[$searchIblockCode] > 0) {
            $property["LINK_IBLOCK_ID"] = self::$installedIds[$searchIblockCode];
            $this->setIblockProperty($iblockId, $property);
            return;
        }

        if($foundId = \Chelbit\Base\IblockHelper::getIblockIdByCode($searchIblockCode)) {
            $property["LINK_IBLOCK_ID"] = $foundId;
            self::setIblockProperty($iblockId, $property);
            return;
        }

        \Bitrix\Main\Diag\Debug::dumpToFile('pre search generator');

        self::$searchIblockIdGenerators[] = (function () use ($searchIblockCode, $property, $iblockId) {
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
                            if($searchIblockCode === $addedCode) {
                                $foundId = $addedId;
                            }
                        }
                    }
                }
            }

            \Bitrix\Main\Diag\Debug::dumpToFile($foundId);
            \Bitrix\Main\Diag\Debug::dumpToFile($property);

            if($foundId > 0) {
                $property["LINK_IBLOCK_ID"] = $foundId;
                self::setIblockProperty($iblockId, $property);
            }

            \Bitrix\Main\Diag\Debug::dumpToFile([
                '$foundId' => $foundId,
                '$foundCode' => $searchIblockCode,
            ]);

            // TODO $id найден / добавлен, добавляем свойство

        })();
    }

    private function migrateIblockProperties(int $iblockId, array $properties = [])
    {
        $existsProperties = $this->getIblockProperties($iblockId);
        foreach($properties as $property) {
            unset($existsProperties[$property["CODE"]]);
            $this->modifyProperty($property, $iblockId);

            if(empty($property))
                continue;

            self::setIblockProperty($iblockId, $property);
        }

        foreach($existsProperties as $removedProperty) {
            \CIBlockProperty::Delete($removedProperty["ID"]);
        }
    }


    /**
     * Changes or adds a property to the infoblock
     * @param int $iblockId Infoblock ID
     * @param array $property Property data
     * @param int $existsPropertyId ID of the property to change (optional)
     * @return int ID of the changed or added property
     * @throws InstallerException if the operation fails
     */
    private function setIblockProperty(int $iblockId, array $property) : int {
        $prop = new \CIBlockProperty();

        $existsPropertyId = $this->existsProperties[$property["CODE"]] && $this->existsProperties[$property["CODE"]]["ID"] > 0 ? $this->existsProperties[$property["CODE"]]["ID"] : 0;
        if($existsPropertyId > 0) {
            unset($property["IBLOCK_ID"]);
            $result = $prop->Update($existsPropertyId, $property);
            if (!is_bool($result) || !empty($prop->LAST_ERROR)) {
                throw new InstallerException("Ошибка изменения свойства".": ".$prop->LAST_ERROR);
            }
        }
        else {
            $property["IBLOCK_ID"] = $iblockId;
            $result = $prop->Add($property);
            if (!is_int($result) || !empty($prop->LAST_ERROR)) {
                throw new InstallerException("Ошибка создания свойства".": ".$prop->LAST_ERROR);
            }
        }

        return $result;
    }



    /**
     * Modifies a property, that is being added to an infoblock
     * @param array $property Property data
     * @param int $iblockId Infoblock ID
     * @return void
     */
    private function modifyProperty(array &$property, int $iblockId) {
        switch($property["PROPERTY_TYPE"]) {
            case PropertyTable::TYPE_ELEMENT:
            case PropertyTable::TYPE_SECTION:
                $this->addIblockElementProperty($property["LINK_IBLOCK_CODE"], $iblockId, $property);
                break;

            case PropertyTable::TYPE_STRING:

                break;

            case PropertyTable::TYPE_NUMBER:

                break;
        }
    }

    /**
     * Retrieves properties of an infoblock
     * @param int $iblockId Infoblock ID
     * @return array Properties of the infoblock, where key is the property code, and value is the property data
     */
    private function getIblockProperties(int $iblockId)
    {
        $propsResult = \CIBlockProperty::GetList(arFilter:
            [
                'IBLOCK_ID' => $iblockId
            ]);

        $props = [];
        while($prop = $propsResult->Fetch()) {
            $props[$prop['CODE']] = $prop;
        }

        return $props;
    }


//    /**
//     * TODO дописать
//     * @param int $iblockId
//     * @param array|string $siteId
//     * @return true
//     * @throws \Exception
//     */
//    private function setIblockSites(int $iblockId, array|string $siteId)
//    {
//        if(is_string($siteId) && !empty($siteId)) {
//            \Bitrix\Iblock\IblockSiteTable::add(['SITE_ID' => $siteId, 'IBLOCK_ID' => $iblockId]);
//        }
//
//        foreach($siteId as $sId) {
//            \Bitrix\Iblock\IblockSiteTable::add(['SITE_ID' => $sId, 'IBLOCK_ID' => $iblockId]);
//        }
//
//        return true;
//    }
    private function loadExistsProperties(int $iblockId)
    {
        $this->existsProperties = $this->getIblockProperties($iblockId);
    }
}