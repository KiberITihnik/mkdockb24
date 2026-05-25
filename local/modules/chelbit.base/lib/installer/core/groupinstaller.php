<?php

namespace ChelBit\Base\Installer\Core;

use Bitrix\Main\GroupTable;

class GroupInstaller extends BaseInstaller
{
    /**
     * @param array $groupParameters Параметры группы в формате аргумента для CGroup:Add
     * @param bool $deleteData Удалять данные при вызове метода удаления
     * @throws \Exception
     */
    public function __construct(
        protected readonly array $groupParameters,
        protected readonly bool $deleteData = false,
    )
    {
       $this->validateGroupParameters($groupParameters);
    }


    public function install(): void
    {
        $this->result = $this->getExistsGroupId() ?: $this->addGroup();

        parent::install();
    }

    public function uninstall(): void
    {
        $this->result = $groupId = $this->getExistsGroupId();

        if($this->deleteData && $groupId)
            $this->deleteGroup($groupId);

        parent::uninstall();
    }

    protected function addGroup() {
        $group = new \CGroup();
        $groupId = $group->Add($this->groupParameters);

        return is_int($groupId) && strlen($group->LAST_ERROR) <= 0  ? +$groupId : false;
    }

    protected function deleteGroup($groupId) {
        return \CGroup::Delete($groupId);
    }

    protected function getExistsGroupId() {
        $existsGroup = GroupTable::getList([
            'filter' => [
                'STRING_ID' => $this->groupParameters["STRING_ID"],
            ],
            'select' => [
                'ID'
            ],
        ])->fetch();

        return $existsGroup && $existsGroup["ID"] ? +$existsGroup["ID"] : null;
    }

    protected function validateGroupParameters(array $groupParameters) {
        if(empty($groupParameters["STRING_ID"]))
            throw new \Exception("STRING_ID parameter is required");

        if(empty($groupParameters["NAME"]))
            throw new \Exception("NAME parameter is required");
    }
}