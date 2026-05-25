<?php

namespace ChelBit\Base\Installer\Core;

use Bitrix\Main\UserFieldTable;

class UserFieldInstaller extends BaseInstaller
{
    protected $requiredParameters = [
        'FIELD_NAME',
        'ENTITY_ID',
        'USER_TYPE_ID',
    ];

    /**
     * Устанавлиает пользовательское поле
     * @param array $userField Пользовательское поле в формате аргумента CUserTypeEntity->Add()
     * @param bool $deleteData Удалять данные при вызове метода удаления
     * @throws \Exception
     */
    public function __construct(
        protected readonly array $userField,
        protected readonly bool $deleteData = false,
    )
    {
        $this->validateUserField($userField);
    }


    public function install(): void
    {
        $this->result = $this->getExistsUserField() ?: $this->addUserField();

        parent::install();
    }

    public function addUserField() {
        $userField = new \CUserTypeEntity();
        $addResult = $userField->Add($this->userField);

        return $addResult ?: throw new \Exception("Failed on add user field");
    }

    public function deleteUserField(int $fieldId) {
        $userField = new \CUserTypeEntity();
        $userField->Delete($fieldId);
    }

    public function uninstall(): void
    {
        $this->result = $fieldId = $this->getExistsUserField();

        if($this->deleteData)
            $this->deleteUserField($fieldId);

        parent::uninstall();
    }

    public function getExistsUserField() {
        $userField = UserFieldTable::getList([
            'filter' => [
                "FIELD_NAME" => $this->userField["FIELD_NAME"],
                "ENTITY_ID" => $this->userField["ENTITY_ID"],
            ],
        ])->fetch();
        return is_array($userField) ? $userField : false;
    }

    public function validateUserField(array $userField) {
        foreach($this->requiredParameters as $requiredParameter) {
            if(!array_key_exists($requiredParameter, $userField) || empty($userField[$requiredParameter]))
                throw new \Exception($requiredParameter . ' parameter is required');
        }

        if(!str_contains($userField["FIELD_NAME"], 'UF_'))
            throw new \Exception("FIELD_NAME should begins with \"UF_\"");
    }
}