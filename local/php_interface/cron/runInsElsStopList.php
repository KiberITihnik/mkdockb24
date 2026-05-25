<?php

// 00 02 01 * * /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runInsElsStopList.php &> /home/bitrix/www/local/log/services/ins_els_stop_list/cron_result.log

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

try {
    \Bitrix\Main\Loader::requireModule('iblock');
} catch (\Exception $e) {
    die($e->getMessage());
}

$objThemeList = \CIBlockElement::GetList(
    null,
    [
        'IBLOCK_ID' => \Lib\Event\InsElsStopList::DEAL_THEMES_LIST_ID,
        '!PROPERTY_UDZ_CATEGORY_ID' => false
    ],
    null,
    null,
    ['ID']
);

$arrStopListThemes = [];
while ($arrTheme = $objThemeList->Fetch()) {
    if (empty($arrTheme['ID'])) continue;
    $arrStopListThemes[] = $arrTheme['ID'];
}
if (empty($arrStopListThemes)) {
    die('Не удалось получить список тем для стоп-листа.');
} else {
    echo 'Идентификаторы тем для стоп-листа: ' . print_r($arrStopListThemes, true) . PHP_EOL;
}

try {
    \Bitrix\Main\Loader::requireModule('crm');
} catch (\Exception $e) {
    die($e->getMessage());
}

echo 'Под условия фильтра попали следующие обращения: ' . PHP_EOL;
try {
    $arrDealList = \Bitrix\Crm\DealTable::getList(
        [
            'order' => [
                'ID' => 'ASC',
            ],
            'filter' => [
                '<=DATE_CREATE' => date('t.m.Y', strtotime('last month')) . ' 23:59:59',
                '=CATEGORY_ID' => 0,
                '!COMPANY_ID' => false,
                '@STAGE_ID' => ['NEW', '1'],
                '@UF_CRM_THEME_OBRASHCHENIYA' => $arrStopListThemes
            ],
            'select' => ['ID', 'CATEGORY_ID', 'COMPANY_ID', 'UF_CRM_THEME_OBRASHCHENIYA']
        ]
    )->fetchAll();
} catch (\Exception $e) {
    die($e->getMessage());
}

foreach ($arrDealList as $arrDeal) {
    print_r($arrDeal);
    \Lib\Event\InsElsStopList::handleOnAfterCrmDealAdd($arrDeal);
}

\CMain::FinalActions();