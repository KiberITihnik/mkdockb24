<?php
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

Loader::includeModule('lists');

$request = Application::getInstance()->getContext()->getRequest();

$iblockTypeId = $request->getPost('IBLOCK_TYPE_ID');
$iblockId = $request->getPost('IBLOCK_ID');
$filter = $request->getPost('FILTER');
$select = $request->getPost('SELECT') ?? [];
if (!is_array($select)) {
    $select = [];
}
$select = array_merge($select, ['ID', 'NAME']);

$elements = [];
foreach ($filter as $key=> &$fItem) {
    if ($fItem === 'false') {
        $fItem = false;
    }
}
$filter['IBLOCK_ID'] = $iblockId;

if (!empty($request->getPost('OBJECT_ID'))) {
    $obj = \Bitrix\Crm\CompanyTable::getRow([
        'filter' => ['ID' => (int)$request->getPost('OBJECT_ID')],
        'select' => ['ID', 'UF_CRM_1614705167584'],
    ]);

    if ($obj['UF_CRM_1614705167584'] == 120) {
        $filter['!%ID'] = 3311682;
    } else {
        $filter['!%ID'] =  [
            3128950,
            3353707,
        ];
    }
}

$elementsResult = \CIBlockElement::GetList([], $filter, false, false, $select);
while ($element = $elementsResult->Fetch()) {
    $preparedElem = [];
    foreach ($select as $field) {
        $key = $field;
        if (strpos($field, 'PROPERTY_') !== false) {
            if (isset($element[$field.'_ENUM_ID'])) {
                $field .= '_ENUM_ID';
            } else {
                $field .= '_VALUE';
            }
        }
        if (isset($element[$field])) {
            $preparedElem[$key] = $element[$field];
        }
    }
    $elements[] = $preparedElem;
}

echo Json::encode(['data' => $elements]);