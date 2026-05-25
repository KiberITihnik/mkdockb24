<?php

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
$DOCUMENT_ROOT = $_SERVER["DOCUMENT_ROOT"];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = "Y";
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

@set_time_limit(0);
@ignore_user_abort(true);

use Bitrix\Crm\Service\Container;
use Local\Integrations\Tools\Loggers\LogToFile;

if (!is_dir('/home/bitrix/www/local/log')) {
    if (!mkdir('/home/bitrix/www/local/log', 0755, true)) {
        exit('Ошибка! Не удалось создать папку для записи лога.');
    }
}
$objLtf = new LogToFile('/home/bitrix/www/local/log/deals_title_change');
$objDealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
$objDealItems = $objDealFactory->getItems([
    'select' => [
        'ID'
    ],
    'filter' => [
        '>ID' => 3725762,
        'CATEGORY_ID' => 0,
        '>UF_CRM_1737433252' => 0
    ],
    'order' => [
        'ID' => 'ASC'
    ]
]);
$dealUpdateCount = 0;
foreach ($objDealItems as $objDealItem) {
    $objDealItem->setTitle('Обращение #' . $objDealItem->getId());
    $updateOperation = $objDealFactory->getUpdateOperation($objDealItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
    $updateResult = $updateOperation->launch();
    if (!$updateResult->isSuccess()) {
        $objLtf->logData('Ошибка! Не удалось изменить обращение #' . $objDealItem->getId() . '.');
    } else {
        $objLtf->logData('Обращение с идентификатором [' . $objDealItem->getId() . '] успешно обновлено.');
        $dealUpdateCount++;
    }
}
$objLtf->logData('Процесс завершён. Обновлено сделок: ' . $dealUpdateCount . '.');

\CMain::FinalActions();