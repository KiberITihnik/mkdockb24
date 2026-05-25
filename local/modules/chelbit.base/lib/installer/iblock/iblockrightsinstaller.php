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

class IblockRightsInstaller extends BaseInstaller
{
    protected array $errors = [];

    /**
     * Устанавливает права на инфоблок
     * @param int $iblockId ID инфоблока
     * @param array $rights Массив прав в формате аргумента при вызове CIBlock::SetGroupPermissions()
     * @param bool $replaceCurrentRights Заменять текущие права
     * @param bool $deleteRightsOnUninstall Удалять права при вызове метода удаления
     */
    public function __construct(
        protected readonly int $iblockId,
        protected readonly array $rights,
        protected readonly bool $replaceCurrentRights = true,
        protected readonly bool $deleteRightsOnUninstall = false,
    )
    {

    }

    public function install(): void
    {
        $this->setIblockRights($this->rights);

        parent::install();
    }

    public function setIblockRights(array $rights) {
        $defaultIblockGroupRights = \CIBlock::GetGroupPermissions($this->iblockId);
        foreach($rights as $groupId => $right) {
            if(!is_int($groupId) || !is_string($right) || empty($right))
                throw new \Exception("Error in iblock rights structure");
        }

        \CIBlock::SetPermission($this->iblockId, $this->replaceCurrentRights ? $rights : array_merge($defaultIblockGroupRights, $rights));
    }

    public function uninstall(): void
    {
        if($this->deleteRightsOnUninstall) {
            $this->setIblockRights([]);
        }

        parent::uninstall();
    }
}