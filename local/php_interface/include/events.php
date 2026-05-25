<?php
use Bitrix\Main;
use Lib\Crm\Deal\DealController;
use Local\Tools\Extension\ExtensionManager;

$eventManager = Main\EventManager::getInstance();

$eventManager->AddEventHandler('im', 'OnAfterMessagesAdd', ['Lib\Event\IMMessenger', 'handleOnAfterMessagesAdd']);

$eventManager->AddEventHandler('crm', 'OnBeforeCrmDealUpdate', ['Lib\Event\CrmDeal', 'OnBeforeCrmDealUpdate']);
$eventManager->AddEventHandler('crm', 'OnBeforeCrmDealUpdate', ['Lib\Event\CrmDeal', 'checkCompanyBind']);

$eventManager->AddEventHandler('tasks', 'OnTaskUpdate', ['Lib\Event\Task', 'OnTaskUpdate']);
$eventManager->addEventHandler('tasks', 'OnBeforeTaskUpdate', ['Lib\Event\Task', 'userCustomAccessTask']);
//$eventManager->AddEventHandler("tasks", "OnTaskAdd", Array("tasks", "OnTaskAdd"));
$eventManager->addEventHandler('tasks', 'OnTaskAdd', ['Lib\Event\Task', 'onTaskAddNew']);
//$eventManager->addEventHandler('tasks', 'Bitrix\Tasks\Internals\Task::OnAfterAdd', ['Lib\Event\Task', 'onTaskAddNew']);
$eventManager->AddEventHandler("bizproc", "OnTaskDelegate", Array("bizproc", "OnTaskDelegate"));

// Временное решение отправки уведомлений о делегировании, после исправления можно удалить.
$eventManager->addEventHandler('tasks', 'OnTaskUpdate', ['Lib\Event\TaskDelegateNotifyFix', 'onTaskUpdate']);

$eventManager->AddEventHandler("iblock", "OnIBlockPropertyBuildList", ['Lib\UserType\CUserTypeCrmSourceList', 'GetUserTypeDescription']);

$eventManager->AddEventHandler("main", "OnBeforeUserTypeUpdate", Array("UfChangeControl", "OnTryUserFieldUpdate"));
$eventManager->AddEventHandler("main", "OnBeforeUserTypeAdd", Array("UfChangeControl", "OnTryUserFieldAdd"));
$eventManager->AddEventHandler("main", "OnBeforeUserTypeDelete", Array("UfChangeControl", "OnTryUserFieldDelete"));
$eventManager->AddEventHandler("main", "OnAfterUserTypeUpdate", Array("UfChangeControl", "OnUserFieldUpdate"));
$eventManager->AddEventHandler("main", "OnAfterUserTypeAdd", Array("UfChangeControl", "OnUserFieldAdd"));
$eventManager->AddEventHandler("main", "OnAfterUserTypeDelete", Array("UfChangeControl", "OnUserFieldDelete"));

$eventManager->addEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Lib\UserType\CUserTypeStageDeal', 'GetUserTypeDescription']);
$eventManager->addEventHandler('crm', 'OnAfterCrmDealUpdate', ['Lib\Event\CrmDeal', 'OnAfterCrmDealUpdateHandler']);
$eventManager->AddEventHandler("crm", "OnBeforeCrmDealAdd", ["Lib\Event\UpdateAppeal", "ChelBitOnBeforeCrmDealAddHandler"]);
$eventManager->AddEventHandler("crm", "OnAfterCrmDealAdd", ["Lib\Event\UpdateAppeal", "ChelBitOnAfterCrmDealAddHandler"]);
$eventManager->addEventHandler('crm', 'OnAfterCrmDealAdd', ['Lib\Event\CrmDeal', 'OnAfterCrmDealUpdateHandler']);
$eventManager->addEventHandler('crm', 'OnAfterCrmDealAdd', ['Lib\Event\InsElsStopList', 'handleOnAfterCrmDealAdd']);
$eventManager->addEventHandler('crm', 'OnAfterCrmDealUpdate', ['Lib\Event\CrmDeal', 'LogDateChange']);
$eventManager->addEventHandler('crm', 'OnBeforeCrmDealUpdate', ['Lib\Event\CrmDeal', 'SaveOldDealData']);
$eventManager->addEventHandler('voximplant', 'onCallEnd', ['Lib\Event\Itgrix', 'onCallEndHandler']);
$eventManager->addEventHandler('voximplant', 'onCallStart', ['Lib\Event\Itgrix', 'onCallStartHandler']);

$eventManager->addEventHandler('rest', 'OnRestServiceBuildDescription', ['Lib\Event\CustomRestManager', 'OnRestServiceBuildDescription']);

$eventManager->addEventHandler('tasks', 'OnTaskUpdate', ['Lib\Event\Task', 'OnTaskUpdateHandler']);
$eventManager->addEventHandler('tasks', 'OnTaskUpdate', ['Lib\Event\Task', 'OnTaskUpdateVariantOtveta']);

$eventManager->addEventHandler('crm', 'onCrmEntityEditorInitialize', ['Local\UserTypes\CUserTypeAdditionalThemesList', 'onCrmEntityEditorInitialize']);
$eventManager->addEventHandler('iblock', 'OnIBlockPropertyBuildList', ['Local\UserTypes\CUserTypeStringWithList', 'GetUserTypeDescription']);
//$eventManager->addEventHandler('main', 'OnUserTypeBuildList', ['Local\UserTypes\CUserTypeTwoLevelList', 'GetUserTypeDescription']);

$eventManager->addEventHandler('crm', 'onCrmEntityEditorInitialize', ['Local\Services\VerifyMultiFieldsContact\AddVerifyDealCardService', 'onCrmEntityEditorInitializeVerify']);

//Журнал качества энергии
$eventManager->addEventHandler('iblock', 'OnBeforeIBlockElementUpdate', ['serviceJornal', 'resetRequiresAttentionField']);
$eventManager->addEventHandler('iblock', 'OnAfterIBlockElementUpdate', ['serviceJornal', 'sendDataToExternalSite']);
$eventManager->addEventHandler('iblock', 'OnAfterIBlockElementAdd', ['serviceJornal', 'sendDataToExternalSite']);

$eventManager->addEventHandler('socialnetwork', 'OnBeforeSocNetGroupUpdate', ['Lib\Event\CriticalGroup', 'OnGroupCritical']);

/**
 * two comment
 */

$eventManager->AddEventHandler('forum', 'onBeforeMessageAdd', Array("two_comment_task", "OnTaskCommentAddEvent"));

/**
 * дополнение обращений
 */
$eventManager->AddEventHandler("crm", "OnAfterCrmDealUpdate", Array("dubleDeal", "OnBeforeCrmDealUpdateDopolnenieObrashenie"));
$eventManager->addEventHandler('crm', 'OnAfterCrmDealAdd', Array('dubleDeal', 'CheckOnAfterCrmDealUpdate'));
$eventManager->addEventHandler('crm', 'OnAfterCrmDealUpdate', Array('dubleDeal', 'SelectedOnAfterCrmDealUpdate'));
$eventManager->addEventHandler('crm', 'OnBeforeCrmDealUpdate', Array('dubleDeal', 'CorrectOnBeforeCrmDealUpdate'));

/**
 * sms info feedback
 */
require_once($_SERVER["DOCUMENT_ROOT"]."/local/lib/services/smsInfo/SmsInfo/SmsInfo.php");
$eventManager->addEventHandler("bizproc", "OnWorkflowComplete",
    array("Local\services\smsInfo\SmsInfo\SmsInfo", "smsOnWorkflowComplete"));

$eventManager->addEventHandler('crm', 'OnBeforeCrmDealUpdate', ["Local\services\smsInfo\SmsInfo\SmsInfo", 'RequesterOnBeforeCrmDealUpdate']);

// Включаем обработчик события
$eventManager->AddEventHandler('crm', 'OnBeforeCrmContactDelete', 'blockSpecificContactDeletion');
function blockSpecificContactDeletion($contactId)
{
    //Контакт который нельзя удалять, используется в Верификации контактов при создании обращения
    //WARRNING!!! контакт не удаляется, но чистится телефон/емейл
    if ($contactId == 4287072) {
        global $APPLICATION;
        $APPLICATION->ThrowException('Удаление этого контакта заблокировано.');
        return false;
    }

    return true;
}

$eventManager->AddEventHandler('crm', 'OnBeforeCrmContactUpdate', 'blockSpecificContactUpdate');
function blockSpecificContactUpdate($contactId)
{
    if ($contactId['ID'] == 4287072) {
        global $APPLICATION;
        $APPLICATION->ThrowException('Обновлять Этот контакт нельзя, действие заблокировано.');
        return false;
    }
    return true;
}

$eventManager->AddEventHandler('crm', 'OnAfterCrmContactAdd', ['Lib\Event\CrmContact', 'nameChange']);

// Используется для кастомизации вкладок в детальной карточке элементов CRM (сделки, лиды, контакты и т.д.).
$eventManager->addEventHandler('crm', 'onEntityDetailsTabsInitialized', ['Lib\Event\EntityDetailsTabs', 'setCustomTabs']);

$eventManager->addEventHandler('main', 'OnPageStart', [ExtensionManager::class, 'includeAssets']);

$eventManager->addEventHandler('crm', 'OnBeforeCrmDealUpdate', [DealController::class, 'OnBeforeUpdateActionHandler']);
$eventManager->addEventHandler('crm', 'OnAfterCrmDealUpdate', [DealController::class, 'OnAfterUpdateActionHandler']);

$eventManager->addEventHandler('', "\crm_items_6::onAfterUpdate", ['Lib\Event\YmshEvent', 'DelegateTaskChangeResponse']);
$eventManager->addEventHandler('main', "OnEpilog", ['Lib\Event\YmshEvent', 'ProhibitionOfModification']);