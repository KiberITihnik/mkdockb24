<?php

define("NEED_AUTH", false);
define('STOP_STATISTICS', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_BUFFER_USED', true);

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

$request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
use Bitrix\Main\Loader;
use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\UserTable;
use Bitrix\Tasks\Internals\TaskTable;

class YandexFormDataProcessor
{
    public const REQUIRED_FIELDS = ['grade', 'comment', 'date', 'id'];

    /**
     * @param array $data
     * @return void
     * @throws \Bitrix\Main\ArgumentException
     */
    public function processData(array $data)
    {
        $missingFields = array_diff(self::REQUIRED_FIELDS, array_keys($data));

        if (!empty($missingFields)) {
            $this->handleError('Missing required fields: ' . implode(', ', $missingFields));
            return;
        }

        $sanitizedData = $this->sanitizeData($data);

        $updateData = $this->castomizeForDealUpdate($data);

        $dealId = $data['id'];

        $deal = $this->findDealById($dealId);

        if (empty($deal)) {
            $this->handleError('Deal with ID ' . $dealId . ' not found');
            return;
        }

        $recipientsEmails = $this->getRecipientsEmail($deal);

        $this->addTimelineEntry($sanitizedData);
        $this->updateDeal($updateData, $dealId);
        $this->sendMessage($recipientsEmails, $data);
    }

    /**
     * @param $id
     * @return mixed
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getUserEmail($id)
    {
        return UserTable::getList([
            'select' => [
                'EMAIL',
            ],
            'filter' => [
                '=ID' => $id,
            ],
        ])->fetch()["EMAIL"];
    }

    /**
     * @param $deal
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getRecipientsEmail($deal): string
    {
        $assigned = $deal["ASSIGNED_BY_ID"];
        $filterDealId = str_contains($deal["ID"], "D_") ? $deal["ID"] : "D_" . $deal['ID'];
        $dealTask = TaskTable::getList([
            "order" => [
                "ID",
            ],
            "filter" => [
                "=UF_CRM_TASK" => $filterDealId,
            ],
            "select" => [
                "RESPONSIBLE_ID",
            ],
        ])->fetch();

        if(!empty($dealTask)){
            $assigned = $dealTask["RESPONSIBLE_ID"];
        }

        $managers = $this->getUserManagerIDs($assigned);

        $emails = $this->getUserEmail($assigned);

        foreach ($managers as $managerId) {
            $emails .= ", " . $this->getUserEmail($managerId);
        }

        $userGroupData = \Bitrix\Main\UserGroupTable::getList([
            'filter' => [
                "GROUP.STRING_ID" => "customer_experience_experts",
                'USER.ACTIVE' => 'Y',
                "!USER.EMAIL" => false
            ],
            'select' => ['USER_ID', "USER_EMAIL" => 'USER.EMAIL'],
        ]);

        while ($user = $userGroupData->fetch()) {
            $emails .= ", " . $user["USER_EMAIL"];
        }
		
		if ($assigned == 3819 || $assigned == 3842 || $assigned == 2189 || $assigned == 3859) {
			$emails .= ", " . 'Darya.Zhirnova@uralsbyt.ru, Anna.Elfimova@uralsbyt.ru';
		}

        return rtrim($emails, ", ");
    }

    /**
     * @param $recipientsEmails
     * @param $data
     * @return void
     */
    private function sendMessage($recipientsEmails, $data)
    {
        $dealId = $data["id"];
        $viewUrl = CComponentEngine::makePathFromTemplate(
            '/crm/deal/details/#deal_id#/',
            ['deal_id' => $dealId]
        );

        $arEventFields = [
            "ID" => $dealId,
            "EMAIL_TO" => rtrim($recipientsEmails, ', '),
            "DATE" => date("d.m.Y h:i:s"),
            "GRADE" => $data["grade"],
            "COMMENT" => $data["comment"],
            "APPEALURL" => $viewUrl
        ];

        $arLocalFields = [
            "EVENT_NAME" => "YANDEX_FORMS_GRADE",
            "C_FIELDS" => $arEventFields,
            "LID" => \Bitrix\Main\Application::getInstance()->getContext()->getSite(),
        ];

        $result = Event::send($arLocalFields);
    }

    /**
     * @param $userId
     * @return array
     */
    private function getUserManagerIDs($userId): array
    {
        $userData = \CUser::GetByID($userId)->Fetch();
        $headValues = array();
        if ($userData) {
            $customStructure = $userData['UF_CUSTOM_STRUCTURE']; // Получаем значение множественного свойства

            if (!empty($customStructure)) {
                $res = \CIBlockSection::GetList(array(), array('IBLOCK_ID' => \Bitrix\Iblock\IblockTable::getList(['filter'=>['CODE'=>'org_structure']])->Fetch()["ID"], 'ID' => $customStructure), false, array('ID', 'IBLOCK_ID', 'NAME', 'UF_HEAD', 'IBLOCK_SECTION_ID'));

                while ($arFields = $res->GetNext()) {
                    if($arFields['UF_HEAD']){
                        $headValues[$arFields['UF_HEAD']] = $arFields['UF_HEAD'];
                    }else{
                        $ufHead = $this->getSectionHeadUp($arFields['IBLOCK_ID'], $arFields['IBLOCK_SECTION_ID']);
                        if($ufHead){
                            $headValues[$ufHead] = $ufHead;
                        }
                    }
                }
            }
        }
        return array_keys($headValues);
    }

    private function getSectionHeadUp(int $iblock, int $ID): int|null
    {
        $res = \CIBlockSection::GetList(array(), array('IBLOCK_ID'=> $iblock, 'ID' => $ID), false, array('ID', 'IBLOCK_ID', 'NAME', 'UF_HEAD', 'IBLOCK_SECTION_ID'));

        if ($arFields = $res->GetNext()) {
            if($arFields['UF_HEAD']){
                return $arFields['UF_HEAD'];
            }else{
                return $this->getSectionHeadUp($iblock, $arFields['ID']);
            }
        }
        return null;
    }

    /**
     * @param $data
     * @param $dealId
     * @return void
     */
    private function updateDeal($data, $dealId)
    {
        $dealObject = new CCrmDeal(false);
        $dealObject->Update($dealId, $data);
    }

    /**
     * @param array $data
     * @return array
     */
    private function sanitizeData(array $data): array
    {
        return [
            'TEXT' => "<b>Дата создания оценки:</b> " . $data['date'] . "
<b>Оценка:</b> " . $data['grade'] . "
<b>Комментарий:</b> " . $data['comment'],
            'SETTINGS' => [],
            'AUTHOR_ID' => 1,
            'BINDINGS' => [['ENTITY_TYPE_ID' => CCrmOwnerType::Deal, 'ENTITY_ID' => $data['id']]],
        ];
    }

    /**
     * @param array $data
     * @return array
     */
    private function castomizeForDealUpdate(array $data)
    {
        return [
            "UF_CLIENT_GRADE" => $data["grade"],
            "UF_CLIENT_GRADE_DATE" => date("d.m.Y h:i:s"),
            "UF_CUSTOMER_COMMENT" => $data["comment"],
        ];
    }

    /**
     * @param int $dealId
     * @return mixed
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function findDealById(int $dealId)
    {
        return \Bitrix\Crm\DealTable::getList([
            "filter" => [
                "=ID" => $dealId,
            ],
            "select" => [
                "ID",
                "ASSIGNED_BY_ID",
            ],
        ])->fetch();
    }

    /**
     * @param array $data
     * @return int
     * @throws \Bitrix\Main\ArgumentException
     */
    private function addTimelineEntry(array $data)
    {
        return CommentEntry::create($data);
    }

    /**
     * @param string $errorMessage
     * @return void
     */
    private function handleError(string $errorMessage)
    {
        \Bitrix\Main\Diag\Debug::writeToFile(
            $errorMessage,
            'YandexFormDataProcessor',
            basename(__DIR__) . '/yandex_form.log'
        );
    }
}

Loader::includeModule('crm');
Loader::includeModule("tasks");

$data = $request->getPostList()->toArray();
$class = new YandexFormDataProcessor();
$class->processData($data);