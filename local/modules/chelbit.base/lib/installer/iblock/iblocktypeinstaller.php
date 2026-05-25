<?php

namespace ChelBit\Base\Installer\Iblock;

use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\TypeLanguageTable;
use Bitrix\Iblock\TypeTable;
use \Bitrix\Main\IO;
use \ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/classes/general/wizard.php");
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/install/wizard_sol/utils.php");

class IblockTypeInstaller extends BaseInstaller
{
    protected array $errors = [];

    /**
     * Устанавливает тип инфоблока
     * @param string $iblockTypeCode Код типа инфоблока
     * @param array $iblockTypeLangArray Массив языковых настроек для типа инфоблока
     */
    public function __construct(
        protected readonly string $iblockTypeCode,
        protected readonly array $iblockTypeLangArray,
    )
    {

    }

    public function install(): void
    {
        $iblockType = $this->getIblockType();

        if(!$iblockType) {
            $result = TypeTable::add([
                'ID' => $this->iblockTypeCode,
            ]);

            if(!$result)
                throw new InstallerException("Ошибка установки типа инфоблока {$this->iblockTypeCode}");

            foreach($this->iblockTypeLangArray as $languageId => $languageVariables) {
                if(!is_string($languageId) || strlen($languageId) <> 2)
                    continue;

                TypeLanguageTable::add([
                    'LANGUAGE_ID' => $languageId,
                    'IBLOCK_TYPE_ID' => $this->iblockTypeCode,
                    'NAME' => $languageVariables["NAME"] ?: '',
                    'SECTIONS_NAME' => $languageVariables["SECTIONS_NAME"] ?: '',
                    'ELEMENTS_NAME' => $languageVariables["ELEMENTS_NAME"] ?: '',
                ]);
            }
        }

        $this->result = $this->iblockTypeCode;

        parent::install();
    }

    public function uninstall(): void
    {
        $this->result = $this->iblockTypeCode;
        parent::uninstall();
    }


    public function getIblockType() : array|null {
        return TypeTable::getRow([
            'select' => ['ID'],
            'filter' => ['ID' => $this->iblockTypeCode,],
        ]);
    }
}