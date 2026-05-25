<?php

require_once('/home/bitrix/www/local/lib/features/ELS/config.php');

$eventManager = Bitrix\Main\EventManager::getInstance();
$eventManager->AddEventHandler('crm', 'OnBeforeCrmCompanyUpdate', 'OnBeforeCrmCompanyUpdateHandler');

function OnBeforeCrmCompanyUpdateHandler(&$arFields): true
{
    $elsTextField = 'UF_CRM_1624979509'; // Объект: ЕЛС

    // Подключаем модуль [crm]
    try {
        if (!\Bitrix\Main\Loader::includeModule('crm')) return true;
    } catch (\Bitrix\Main\LoaderException) {
        return true;
    }

    // Проверяем, есть ли ЕЛС в массиве полученных полей
    if (!array_key_exists($elsTextField, $arFields)) return true;

    $elsId = null;
    if (!empty($arFields[$elsTextField])) { // Если ЕЛС заполнен
        // Получаем фабрику ЕЛС (СП)
        $elsFactory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(ELS_ID);
        if (empty($elsFactory)) return true;

        // Ищем ЕЛС
        $elsItems = $elsFactory->getItems(
            [
                'order' => ['ID' => 'ASC'],
                'filter' => ['=TITLE' => $arFields[$elsTextField]],
                'select' => ['ID'],
                'limit' => 1
            ]
        );
        foreach ($elsItems as $elsItem) $elsId = $elsItem->getId();
    }

    $arFields[PARENT_ID] = $elsId; // Записываем, идентификатор ЕЛС (СП) в объект

    $dealFactory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
    if (empty($dealFactory)) return true;

    $dealItems = $dealFactory->getItems([
        'order' => ['ID' => 'ASC'],
        'filter' => ['=COMPANY_ID' => $arFields['ID'], '!' . PARENT_ID => $elsId],
        'select' => ['ID'],
    ]);

    foreach ($dealItems as $dealItem) {
        try {
            $dealItem->set(PARENT_ID, $elsId);
        } catch (\Bitrix\Main\ArgumentException) {
            return true;
        }

        $dealFactory->getUpdateOperation($dealItem)
            ->disableAutomation()
            ->disableCheckFields()
            ->disableBizProc()
            ->disableCheckAccess()
            ->launch();

    }

    return true;
}
