<?php

namespace ChelBit\Base\Installer\Iblock;

use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\TypeLanguageTable;
use Bitrix\Iblock\TypeTable;
use \Bitrix\Main\IO;
use ChelBit\Base\Helper;
use ChelBit\Base\IblockHelper;
use ChelBit\Base\Installer\Core\BaseInstaller;
use \ChelBit\Base\Installer\Core\Installable;
use \ChelBit\Base\Installer\Core\InstallerException;

class IblockFormInstaller extends BaseInstaller
{
    protected array $errors = [];

    /**
     * Устанавливает форму добавления/редактирования элемента инфоблока
     * @param int $iblockId
     * @param array $formParameters
     */
    public function __construct(
        protected readonly int $iblockId,
        protected readonly array $formParameters,
    )
    {

    }

    public function install(): void
    {
        $this->result = $this->setIblockFormSettings();

        parent::install();
    }

    /**
     * Устанавливает настройки формы добавления/редактирования элемента инфоблока
     * @return bool
     */
    public function setIblockFormSettings() {
        return \CUserOptions::SetOption(
            "form",
            "form_element_".$this->iblockId,
            ['tabs' => $this->getFormParametersAsString()],
            $common = true
        );
    }

    /**
     * Возвращает строку, содержащую настройки формы добавления/редактирования элемента инфоблока
     * @return string
     */
    public function getFormParametersAsString(): string {
        $result = '';
        foreach($this->formParameters as $tabId => $tab) {
            $result .= $this->parseTabToString($tabId, $tab);
            $result .= ';--';
        }
        return $result;
    }
    /**
     * Возвращает строку, содержащую настройки вкладки формы добавления/редактирования элемента инфоблока
     * @param string|int $tabId ID вкладки
     * @param array $tab настройки вкладки
     * @return string
     */
    public function parseTabToString(string|int $tabId, array $tab) : string {
        if(empty($tab["NAME"]) || !is_string($tab["NAME"]))
            throw new InstallerException("Tab $tabId name should be of type string");

        if(is_int($tabId))
            $tabId = 'cedit'.$tabId;

        $result = "$tabId--#--$tab[NAME]--";
        foreach($tab["FIELDS"] as $fieldCode => $field) {
            $result .= ',--'.$this->parseFieldToString($fieldCode, $field);
        }
        foreach($tab["SECTIONS"] as $sectionId => $section) {
            $result .= ',--'.$this->parseSectionToString($sectionId, $section);
        }

        return $result;
    }

    /**
     * Возвращает строку, содержащую настройки секции формы добавления/редактирования элемента инфоблока
     * @param string|int $sectionId ID секции
     * @param array $section настройки секции
     * @return string
     */
    public function parseSectionToString(string|int $sectionId, array $section) : string {
        if(empty($section["NAME"]) || !is_string($section["NAME"]))
            throw new InstallerException("Section $sectionId name should be of type string");

        $result = "$sectionId--#----$section[NAME]--";
        foreach($section["FIELDS"] as $fieldCode => $field) {
            $result .= ',--'.$this->parseFieldToString($fieldCode, $field);
        }

        return $result;
    }

    /**
     * Возвращает строку, содержащую настройки поля формы добавления/редактирования элемента инфоблока
     * @param string $fieldCode код поля
     * @param array $field настройки поля
     * @return string
     */
    public function parseFieldToString(string $fieldCode, array $field) : string {
        $propertyName = !empty($fieldId = IblockHelper::getFieldIdByCode($this->iblockId, $fieldCode)) ? "PROPERTY_$fieldId" : $fieldCode;

        return "$propertyName--#--".($field["REQUIRED"]?'*':''). "$field[NAME]--";
    }

    public function uninstall(): void
    {
        $this->result = true;
        parent::uninstall();
    }
}