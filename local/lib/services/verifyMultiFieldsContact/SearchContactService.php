<?php

namespace Local\Services\VerifyMultiFieldsContact;

use Bitrix\Main\Application;
use Bitrix\Crm\ContactTable;
use Bitrix\Crm\FieldMultiTable;
use Bitrix\Crm\FieldMulti;
use Bitrix\Highloadblock\HighloadBlockTable;
use CCrmOwnerType;
use CCrmFieldMulti;
use Bitrix\Main\Entity;
use Bitrix\Main\DB\SqlExpression;

class SearchContactService
{
    private const HIGHLOAD_BLOCK = 5;
    private const TECHNICAL_CONTACT_ID = "4287072";

    public function getContacts($char)
    {
        if (strpos($char, '@') === false) {
            return $this->getContactsBySearch($char);
        } else {
            return $this->getContactsByEmail($char);
        }
    }

    private function getContactsBySearch($char)
    {
        /*$contacts = ContactTable::getList([
            'select' => ['ID', 'FULL_NAME'],
            'filter' => [
                '%SEARCH_CONTENT' => $char,
                '!ID' => self::TECHNICAL_CONTACT_ID,
                '=OPENED' => 'Y'
            ],
            'limit' => 15,
        ])->fetchAll();*/

        $contacts = ContactTable::getList([
            'select' => ['ID', 'FULL_NAME'],
            'runtime' => [
                new Entity\ExpressionField('dummy', '1'),
            ],
            'filter' => [
                '=dummy' => new SqlExpression(
                    "1 AND MATCH(SEARCH_CONTENT) AGAINST('+" . implode(' +', [$char]) . "' IN BOOLEAN MODE)"
                ),
                '!ID' => self::TECHNICAL_CONTACT_ID,
                '=OPENED' => 'Y',
            ],
            'limit' => 15,
        ])->fetchAll();

        foreach ($contacts as &$contact) {
            $resFieldMulti = FieldMultiTable::getList([
                'filter' => [
                    '=ENTITY_ID' => CCrmOwnerType::ContactName,
                    '=ELEMENT_ID' => $contact['ID'],
                    '=TYPE_ID' => [CCrmFieldMulti::PHONE, CCrmFieldMulti::EMAIL],
                ]
            ]);

            $contact['FIELD_MULTI'] = [];

            while ($multifield = $resFieldMulti->fetch()) {
                $contact['FIELD_MULTI'][] = [
                    'ID' => $multifield['ID'],
                    'TYPE_ID' => $multifield['TYPE_ID'],
                    'VALUE' => $multifield['VALUE']
                ];
            }
        }

        return $contacts;
    }

    private function getContactsByEmail($searchQuery)
    {
        $sql = "
            SELECT c.ID, c.FULL_NAME
            FROM b_crm_contact c
            LEFT JOIN b_crm_field_multi fm ON c.ID = fm.ELEMENT_ID
            WHERE fm.ENTITY_ID = 'CONTACT'
                AND fm.TYPE_ID = 'EMAIL'
                AND fm.VALUE LIKE '%$searchQuery%'
                AND c.OPENED = 'Y'
            LIMIT 15;
        ";

        $connection = Application::getConnection();
        $recordset = $connection->query($sql);
        $contacts = [];

        if ($recordset !== false) {
            while ($row = $recordset->fetch()) {
                $contacts[] = [
                    'ID' => $row['ID'],
                    'FULL_NAME' => $row['FULL_NAME'],
                    'FIELD_MULTI' => [],
                ];
            }
        }

        if (!empty($contacts)) {
            $contactIds = array_column($contacts, 'ID');
            $contactIdsStr = implode(',', $contactIds);

            $emailAndPhoneSql = "
                SELECT DISTINCT VALUE, ELEMENT_ID, TYPE_ID
                FROM b_crm_field_multi
                WHERE ENTITY_ID = 'CONTACT'
                    AND (TYPE_ID IN ('EMAIL', 'PHONE'))
                    AND ELEMENT_ID IN ({$contactIdsStr})
            ";

            $emailResult = $connection->query($emailAndPhoneSql);

            if ($emailResult !== false) {
                while ($emailRow = $emailResult->fetch()) {
                    $contactKey = array_search($emailRow['ELEMENT_ID'], array_column($contacts, 'ID'));
                    $contacts[$contactKey]['FIELD_MULTI'][] = [
                        'ID' => $emailRow['ELEMENT_ID'],
                        'TYPE_ID' => $emailRow['TYPE_ID'],
                        'VALUE' => $emailRow['VALUE'],
                        'VERIFY' => 0
                    ];
                }
            }
        }

        return $contacts;
    }

    public function addVerificationInfo($contacts)
    {
        $hlblock = HighloadBlockTable::getById(self::HIGHLOAD_BLOCK)->fetch();

        if ($hlblock) {
            foreach ($contacts as &$contact) {
                foreach ($contact['FIELD_MULTI'] as &$field) {
                    $entity = HighloadBlockTable::compileEntity($hlblock);
                    $entityDataClass = $entity->getDataClass();
                    $row = $entityDataClass::getList([
                        'filter' => [
                            '=UF_CONTACT_ID' => $contact['ID'],
                            '=UF_VALUE' => $field['VALUE']
                        ]
                    ])->fetch();

                    $field['VERIFY'] = ($row) ? $row['UF_VERIFY'] : 0;
                }
            }
        }

        return $contacts;
    }
}
