<?php
namespace Local\Service;


use Bitrix\Crm\Binding\ContactCompanyTable;
use Bitrix\Main\ArgumentTypeException;
use http\Exception\InvalidArgumentException;
use Bitrix\Main;

class CrmContactService
{
    /**
     * @param string $phone
     *
     * @return array
     * @throws ArgumentTypeException
     * @throws Main\Db\SqlQueryException
     */
    public function getItems(string $phone): array
    {
        if (!$phone) {
            throw new InvalidArgumentException('Phone is not defined');
        }
        /* Ищем все контакты, связанные с номером телефона */
      $contactIds = $this->searchContactByPhone($phone);

        if (!$contactIds) {
            return [];
        }
        $arResult = [];

        /* получаем карточки контактов */
        $filterContact = [
            'ID' => $contactIds
        ];
        $contacts = $this->searchContactById($filterContact);

        $contactIds = array_keys($contacts);
        if (!$contactIds) {
            return [];
        }
        /* ищем компании по контактам */
        $filterCompany = [
            '@CONTACT_ID' => $contactIds,
        ];
        $companiesIds = $this->searchCompanyByContact($filterCompany);

        /* ищем контакты с другим номером телефона в найденных компаниях */
        $contactsOtherIds = [];
        $otherContacts = (new CrmCompanyService)->getOtherContactsForCompany(array_keys($companiesIds), $contactIds);
        if ($otherContacts) {
            foreach ($otherContacts as $otherContact) {
                foreach ($otherContact as $c) {
                    $contactsOtherIds[] = $c['CONTACT_ID'];
                }
            }
        }

        /* получаем карточки для других контактов */
        $filterOtherContact = [
            'ID' => $contactsOtherIds
        ];
        $contacts +=  $this->searchContactById($filterOtherContact);
        /* получаем карточки компаний */
        $filter = [
            'ID' => array_keys($companiesIds)
        ];
        $companies = (new CrmCompanyService)->searchCompanyByIds($filter);
        $arResult['CARD_INFO'] = $companiesIds;
        $arResult['COMPANY_INFO'] = $companies;
        $arResult['CONTACT_INFO'] = $contacts;

        $arResult['OTHER_COMPANY_CONTACTS'] = $otherContacts;
        /* контакты без компаний */
        foreach ($contacts as $contactId => $contact) {
            if (!$contact['COMPANY_ID']) {
                $arResult['CONTACT_WITHOUT_COMPANY'][] = $contact;
            }
        }
        return $arResult;

    }

    public function searchContactByPhone($phone): array
    {
        $phoneNorm = $this->normalizerPhone($phone);
        $workDupPhone = [];

        // получим все телефоны дубликатов
        $dbResMultiFields = \CCrmFieldMulti::GetListEx(
            ['ID' => 'asc'],
            ['ENTITY_ID' => 'CONTACT', 'TYPE_ID' => 'PHONE', '@VALUE' => $phoneNorm]
        );
        while($arMultiFields = $dbResMultiFields->Fetch())
        {
            $workDupPhone[] =  $arMultiFields['ELEMENT_ID'];
        }

        return $workDupPhone;
    }

    /**
     * @param array $filter
     *
     * @return array
     */
    private function searchContactById(array $filter): array
    {
        if (!$filter['ID']) {
            return [];
        }
        $contacts = [];
        $filter['CHECK_PERMISSIONS'] = 'N';
        $select = [
            'ID',
            'NAME',
            'LAST_NAME',
            'SECOND_NAME',
            'FULL_NAME',
            'COMPANY_ID',
            'DATE_CREATE',
        ];
        \CCrmContact::PrepareFilter($filter);

        $dbRes = \CCrmContact::GetListEx(['DATE_CREATE' => 'ASC'], $filter, $select);
        while ($arRes = $dbRes->Fetch()) {
            $contacts[$arRes['ID']] = $arRes;
       }

        return $contacts;
    }

    /**
     * @param array $filter
     *
     * @return array
     * @throws Main\ArgumentException
     * @throws Main\ObjectPropertyException
     * @throws Main\SystemException
     */
    private function searchCompanyByContact(array $filter): array
    {
        if (!$filter) {
            return [];
        }
        $idsCompanyByContact = [];
        $arr = ContactCompanyTable::getList(['filter' => $filter]);
        while($ary = $arr->fetch())
        {
            $idsCompanyByContact[$ary['COMPANY_ID']][] = $ary;
        }
        return $idsCompanyByContact;
    }

    private function normalizerPhone(string $phone): array
    {
        $arPhones = [];
        $pattern = '/[^0-9]/';
        $trimPhone = preg_replace($pattern, "", $phone);
        $arPhones[] = $trimPhone;

        $s = mb_str_split($trimPhone);
        switch ($trimPhone[0]) {
            case '7':
                $arPhones[] = '8'.substr($trimPhone, 1);
                $arPhones[] = '+'.$trimPhone;
                $arPhones[] = $s[0].'('.$s[1].$s[2].$s[3].')'.$s[4].$s[5].$s[6].'-'.$s[7].$s[8].'-'.$s[9].$s[10];
                break;
            case '8':
                $arPhones[] = '7'.substr($trimPhone, 1);
                $arPhones[] = '+7'.substr($trimPhone, 2);
                $arPhones[] = $s[0].'('.$s[1].$s[2].$s[3].')'.$s[4].$s[5].$s[6].'-'.$s[7].$s[8].'-'.$s[9].$s[10];
                break;
            default:
                break;
        }
        return $arPhones;
    }
}