<?php

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

// Bitrix\Main\Diag\Debug::writeToFile(array('post'=> $_POST, 'get'=> $_GET ),"contact-section-visibility.php","test.log");
// если в посте пришли данные
//
if (!$_GET['contactId']){
header('Content-type: application/json');
echo json_encode(['sections' => []]);
die();

}
if (isset($_GET['contactId']) && isset($_POST['sectionId']) && isset($_POST['sectionVisibility'])) {
    // Bitrix\Main\Diag\Debug::writeToFile(array('message'=> "post test" ),"contact-section-visibility.php","test.log");
    // Получение настроек контакта
    $arSettings = CCrmProductRow::LoadSettings('C', $_GET['contactId']);
    // Bitrix\Main\Diag\Debug::writeToFile(array('settings'=> $arSettings ),"contact-section-visibility.php","test.log");
    if (!isset($arSettings['SECTIONS_VISIBILITY_SETTINGS'])) {
        $arSettings['SECTIONS_VISIBILITY_SETTINGS'] = [];
    }
    // добавляем статус видимости секции
    if (!isset($arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']]) || !is_array($arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']])) {
        $arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']] = [];
    }
    $arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']]['visibility'] = $_POST['sectionVisibility'];
    // Сохранение настроек контакта
    // Bitrix\Main\Diag\Debug::writeToFile(array('settings edited'=> $arSettings ),"contact-section-visibility.php","test.log");
    $arSettings = CCrmProductRow::SaveSettings('C', $_GET['contactId'], $arSettings);
}
// Bitrix\Main\Diag\Debug::writeToFile(array('post'=> $_POST, 'get'=> $_GET ),"contact-section-visibility.php","test.log");
// если в посте пришли данные о обновлении полей
if (isset($_GET['contactId']) && isset($_POST['sectionId']) && isset($_POST['sectionFieldUpdated'])) {
    // Bitrix\Main\Diag\Debug::writeToFile(array('message'=> "post test" ),"contact-section-visibility.php","test.log");
    // Получение настроек контакта
    $arSettings = CCrmProductRow::LoadSettings('C', $_GET['contactId']);
    // Bitrix\Main\Diag\Debug::writeToFile(array('settings'=> $arSettings ),"contact-section-visibility.php","test.log");
    if (!isset($arSettings['SECTIONS_VISIBILITY_SETTINGS'])) {
        $arSettings['SECTIONS_VISIBILITY_SETTINGS'] = [];
    }
    // добавляем статус видимости секции
    if (!isset($arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']]) || !is_array($arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']])) {
        $arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']] = [];
    }
    $arSettings['SECTIONS_VISIBILITY_SETTINGS'][$_POST['sectionId']]['dateUpdate'] = date("d/m/Y");
    // Сохранение настроек контакта
    // Bitrix\Main\Diag\Debug::writeToFile(array('settings edited'=> $arSettings ),"contact-section-visibility.php","test.log");
    $arSettings = CCrmProductRow::SaveSettings('C', $_GET['contactId'], $arSettings);
}
// если в строке запроса есть contactId - возвращаем настройки видмости по этому контакту
if (isset($_GET['contactId'])) {
    // Получение настроек контакта
    // Bitrix\Main\Diag\Debug::writeToFile(array('message'=> "get test" ),"contact-section-visibility.php","test.log");
    $arSettings = CCrmProductRow::LoadSettings('C', $_GET['contactId']);
    // Bitrix\Main\Diag\Debug::writeToFile(array('settings'=> $arSettings ),"contact-section-visibility.php","test.log");
    if (isset($arSettings['SECTIONS_VISIBILITY_SETTINGS'])) {
        header('Content-type: application/json');
        echo json_encode(['sections' => $arSettings['SECTIONS_VISIBILITY_SETTINGS']]);
        die();
    }
}
// возврат пустоты если ничего не сработало
header('Content-type: application/json');
echo json_encode(['sections' => []]);
die();

