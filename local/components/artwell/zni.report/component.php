<?php
$filter = [];
$filterOptions = new Bitrix\Main\UI\Filter\Options('report_list');
$arFilter = $filterOptions->getFilter([]);
$arFilterDefaults = $filterOptions->getUsedFields();
$options = $filterOptions->fetchOptions('report_list');

CModule::IncludeModule('crm');
$entityFilter = Bitrix\Crm\Filter\Factory::createEntityFilter(
    new Bitrix\Crm\Filter\DealSettings(
        array(
            'ID' => 'report_list',
            'categoryID' => '1',
            'categoryAccess' => [
                'CREATE' => [0, 2],
                'READ' => [0, 2],
                'UPDATE' => [0, 2]
            ],

        )
    )
);
$fields = $entityFilter->getFields();
foreach ($fields as $field)
{
    $arResult['FILTER'][] = $field->toArray();
}




if(empty($arFilter))
{
    $arFilterDefaults = $entityFilter->getDefaultFieldIDs();
}



foreach ($arFilter as $k => $v) {
    $filter[$k] = $v;
}

$arResult['FILTER2LOGIC'] = ['TITLE','COMMENTS'];
foreach ($arFilter as $k => $v)
{
    $arMatch = array();
    if($k === 'ORIGINATOR_ID')
    {
        // HACK: build filter by internal entities
        $arFilter['=ORIGINATOR_ID'] = $v !== '__INTERNAL' ? $v : null;
        unset($arFilter[$k]);
    }
    elseif (preg_match('/(.*)_from$/i'.BX_UTF_PCRE_MODIFIER, $k, $arMatch))
    {
        if ($arMatch[1] === 'ACTIVE_TIME_PERIOD')
        {
            continue;
        }

        \Bitrix\Crm\UI\Filter\Range::prepareFrom($arFilter, $arMatch[1], $v);
    }
    elseif (preg_match('/(.*)_to$/i'.BX_UTF_PCRE_MODIFIER, $k, $arMatch))
    {
        if ($arMatch[1] === 'ACTIVE_TIME_PERIOD')
        {
            continue;
        }

        if ($v != '' && ($arMatch[1] == 'DATE_CREATE' || $arMatch[1] == 'DATE_MODIFY') && !preg_match('/\d{1,2}:\d{1,2}(:\d{1,2})?$/'.BX_UTF_PCRE_MODIFIER, $v))
        {
            $v = CCrmDateTimeHelper::SetMaxDayTime($v);
        }
        \Bitrix\Crm\UI\Filter\Range::prepareTo($arFilter, $arMatch[1], $v);
    }
    elseif (in_array($k, $arResult['FILTER2LOGIC']))
    {
        // Bugfix #26956 - skip empty values in logical filter
        $v = trim($v);
        if($v !== '')
        {
            $arFilter['?'.$k] = $v;
        }
        unset($arFilter[$k]);
    }
    elseif ($k != 'ID' && $k != 'LOGIC' && $k != '__INNER_FILTER' && $k != '__JOINS' && $k != '__CONDITIONS' && mb_strpos($k, 'UF_') !== 0 && preg_match('/^[^\=\%\?\>\<]{1}/', $k) === 1)
    {
        $arFilter['%'.$k] = $v;
        unset($arFilter[$k]);
    }
}


if(CModule::includeModule('crm')){
    $dealProvider = new CCrmDeal(false);
    if($arParams['NO_FILTER'] !== 'Y'){
        $arFilter['!UF_CRM_1619119279356'] = '';
    }

    $arFilter['CHECK_PERMISSIONS'] = 'N';
    $arFilter['CATEGORY_ID'] = '1';

    $dealsDB = $dealProvider->GetListEx([],$arFilter,false, false,['*','UF_*']);
    while($deal = $dealsDB->Fetch()){
        $deals[] = $deal;
    }

}
//$deals =[];
foreach ($deals as $dealK => $deal){
    $deals[$dealK]['DEPARTMENT'] = array_values(CIntranetUtils::GetDepartmentsData([CUser::GetByID($deal['CREATED_BY'])->Fetch()['UF_DEPARTMENT'][0]]))[0];
    $deals[$dealK]['DIRECTION'] = CUserFieldEnum::GetList([],['ID'=>$deal['UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI']])->Fetch()['VALUE'];
    $deals[$dealK]['DEPARTMENTS'] = CUserFieldEnum::GetList([],['ID'=>$deal['UF_CRM_1611763968591']])->Fetch()['VALUE'];
}
$arResult['DEALS'] = $deals;





$this->includeComponentTemplate();