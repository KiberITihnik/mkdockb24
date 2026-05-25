<?php

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Web\Json;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}

/**
 * Bitrix vars
 * @global CUser $USER
 * @global CMain $APPLICATION
 * @var array $arParams
 * @var array $arResult
 * @var CBitrixComponent $component
 */

try {
    if (!Loader::includeModule('ui')) {
        exit('Не удалось подключить модуль "ui".');
    }
} catch (LoaderException $exception) {
    exit($exception->getMessage());
}

$includeComponentParams = [
    'GRID_ID' => $arResult['GRID_ID'],
    'COLUMNS' => $arResult['COLUMNS'],
    'ROWS' => $arResult['ROWS'],
    'TOTAL_ROWS_COUNT' => $arResult['TOTAL_ROWS_COUNT'], // Количество строк на всех страницах.
    'AJAX_MODE' => 'Y', // В значении обязательно должно быть указано Y.
    'AJAX_ID' => CAjax::GetComponentID('bitrix:main.ui.grid', '.default', ''),
    'AJAX_OPTION_JUMP' => 'N', // В значении обязательно должно быть указано N.
    'SHOW_ROW_CHECKBOXES' => false, // Разрешает отображение чекбоксов для строк.
    'SHOW_CHECK_ALL_CHECKBOXES' => false, // Разрешает отображение чекбоксов "Выбрать все".
    'SHOW_ROW_ACTIONS_MENU' => false, // Разрешает отображение меню действий строки.
    'SHOW_GRID_SETTINGS_MENU' => true, // Разрешает отображение меню настройки грида (кнопка с шестеренкой).
    'SHOW_NAVIGATION_PANEL' => true, // Разрешает отображение кнопки панели навигации. (Постраничка, размер страницы и т. д.)
    'SHOW_PAGINATION' => false, // Разрешает отображение постраничной навигации.
    'SHOW_SELECTED_COUNTER' => false, // Разрешает отображение счетчика выделенных строк.
    'SHOW_TOTAL_COUNTER' => true, // Разрешает отображение счетчика общего количества строк на всех страницах.
    'SHOW_PAGESIZE' => false, // Разрешает отображение выпадающего списка с выбором размера страницы.
    'SHOW_ACTION_PANEL' => false, // Разрешает отображение панели групповых действий.
    'ALLOW_COLUMNS_SORT' => true, // Разрешает сортировку колонок перетаскиванием.
    'ALLOW_COLUMNS_RESIZE' => true, // Разрешает изменение размера колонок.
    'ALLOW_HORIZONTAL_SCROLL' => true, // Разрешает горизонтальную прокрутку, если грид не помещается по ширине.
    'ALLOW_SORT' => true, // Разрешает сортировку по клику на заголовок колонки.
    'SORT' => $arResult['SORT'], // Текущие параметры сортировки
    'SORT_VARS' => $arResult['SORT_VARS'], // Параметры для сохранения состояния
    'ALLOW_PIN_HEADER' => true, // Разрешает закрепление шапки грида к верху окна браузера при прокрутке.
    'AJAX_OPTION_HISTORY' => 'N', // В значении обязательно должно быть указано N.
    'ENABLE_COLLAPSIBLE_ROWS' => false
];
if (empty($arResult['ROWS'])) {
    $includeComponentParams['STUB'] = [
        'title' => 'Ничего не найдено',
        'description' => 'Информация по приборам учёта для данного объекта отсутствует',
    ];
}

$APPLICATION->IncludeComponent('bitrix:main.ui.grid', '', $includeComponentParams, $component);

if (!empty($arParams['AJAX_LOADER'])) { ?>
    <script>
        BX.addCustomEvent('Grid::beforeRequest', function (gridData, argse) {
            if (argse.gridId !== '<?=$arResult['GRID_ID'];?>') {
                return;
            }

            argse.method = 'POST';
            argse.data = <?php try {
                echo Json::encode($arParams['AJAX_LOADER']['data']);
            } catch (ArgumentException $exception) {
                exit($exception->getMessage());
            } ?>;
            if (!argse.url) {
                argse.url = '/local/components/ues/metering_devices.grid/lazyload.ajax.php?site=<?=SITE_ID?>&sessid=<?=bitrix_sessid();?>';
            }
        });
    </script>
<?php } ?>