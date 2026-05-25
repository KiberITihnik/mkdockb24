<?php

namespace Local\Service;


use Bitrix\Crm\Binding\ContactCompanyTable;
use CCrmCompany;
use Bitrix\Main;

class CrmCompanyService
{
    /**
     * @param array $filter
     *
     * @return array
     */
    public function searchCompanyByIds(array $filter): array
    {
        if (!$filter) {
            return [];
        }
        $companies = [];
        $dbRes = CCrmCompany::GetList(array('TITLE' => 'ASC'), $filter, ['ID', 'TITLE']);
        while ($arRes = $dbRes->Fetch()) {
            $companies[$arRes['ID']] = $arRes;
        }

        return $companies;
    }

    /**
     * @param array $filter
     *
     * @return array
     * @throws Main\ArgumentException
     * @throws Main\ObjectPropertyException
     * @throws Main\SystemException
     */
    private function searchContactByCompany(array $filter): array
    {
        if (!$filter) {
            return [];
        }
        $idsContactByCompany = [];
        $arr = ContactCompanyTable::getList(['filter' => $filter]);
        while($ary = $arr->fetch())
        {
            $idsContactByCompany[$ary['COMPANY_ID']][] = $ary;
        }
        return $idsContactByCompany;
    }

    /**
     * @param array $companiesIds
     * @param array $contactIds
     *
     * @return array
     * @throws Main\ArgumentException
     * @throws Main\ObjectPropertyException
     * @throws Main\SystemException
     */
    public function getOtherContactsForCompany(array $companiesIds, array $contactIds): array
    {
        if (!$companiesIds && !$contactIds) {
            return [];
        }
        $filter = [
            '!CONTACT_ID' => $contactIds,
            'COMPANY_ID' => $companiesIds,
        ];
        return $this->searchContactByCompany($filter);
    }

}