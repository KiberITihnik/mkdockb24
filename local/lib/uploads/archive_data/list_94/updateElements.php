<?php

// 00 03 01 03 * /usr/bin/php -f /home/bitrix/www/local/lib/uploads/archive_data/list_94/updateElements.php > /home/bitrix/www/local/log/uploads/archive_data/list_94/resave_elements.log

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

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;

const DIR_LOG = '/home/bitrix/www/local/log/uploads/archive_data/list_94';
if (!is_dir(DIR_LOG)) {
    if (!mkdir(DIR_LOG, 0755, true)) {
        exit(date('d-m-Y H:i:s') . '  |  Ошибка! Не удалось создать папку для записи лога.');
    }
}

try {
    if (!Loader::includeModule('iblock')) exit(date('d-m-Y H:i:s') . '  |  Не удалось подклчюить модуль "iblock".');
} catch (LoaderException $e) {
    exit(date('d-m-Y H:i:s') . '  |  ' . $e->getMessage() . PHP_EOL);
}

$objResult = CIBlockElement::GetList(
    [
        'ID' => 'ASC'
    ],
    [
        'IBLOCK_ID' => 94,
        '>=DATE_CREATE' => '23.09.2024 00:00:00',
        '<=DATE_CREATE' => date('d.m.Y H:i:s'),
    ],
    false,
    false,
    [
        'ID',
        'NAME'
    ]
);

while($arrElement = $objResult->GetNext()) {
    $objElement = new CIBlockElement;
    $objUpdateResult = $objElement->Update($arrElement['ID'], ['NAME' => $arrElement['NAME']]);
    if (!$objUpdateResult) {
        echo date('d-m-Y H:i:s') . '  |  Ошибка! ' . $objElement->LAST_ERROR . PHP_EOL;
    } else {
        echo date('d-m-Y H:i:s') . '  |  Элемент [' . $arrElement['ID'] . '] обновлён.' . PHP_EOL;
    }
}

\CMain::FinalActions();