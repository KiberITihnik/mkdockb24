<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

$request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();

if((int)$request->get('dealId') > 0) {
    $row = \Bitrix\Crm\DealTable::getRow([
        'filter' => ['ID' => (int)$request->get('dealId')],
        'select' => ['COMPANY_ID']
    ]);
    $companyId = $row['COMPANY_ID'] ?? 0;
} elseif((int)$request->get('companyId') > 0) {
    $companyId = (int)$request->get('companyId');
} elseif((int)$request->get('parentTypeId') === ELS_TYPE_ID && (int)$request->get('parentId') > 0) {
    $factoryCompany = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);

    $companyId = $factoryCompany->getItems([
        'filter' => [
            'PARENT_ID_'.ELS_TYPE_ID => (int)$request->get('parentId'),
        ],
        'select' => ['ID']
    ])[0]['ID'] ?? 0;
}

if (!empty($companyId)) {
    $typeAccount = CCrmCompany::GetList([],['ID'=>$companyId, "CHECK_PERMISSIONS"=>"N"],['UF_CRM_1614584657198'],false)->Fetch()['UF_CRM_1614584657198'];
    if (!$typeAccount) {
        header('Content-type: application/json');
        echo json_encode([]);
        die();
    }
    $textType = CUserFieldEnum::GetList(array(), array(
        "ID" => $typeAccount,
    ))->fetch()['VALUE'] ?? '';

    if (!empty($textType)) {
        $dbRes = \CIBlockElement::GetList([], ['IBLOCK_CODE' => 'account_types', 'NAME' => $textType], false, ['nTopCount' => 1], ['ID']);
        if ($arRes = $dbRes->fetch()) {
            header('Content-type: application/json');
            echo json_encode(['id' => $arRes['ID']]);
            die();
        }
    }
}

// возврат пустоты если ничего не сработало
header('Content-type: application/json');
echo json_encode([]);
die();