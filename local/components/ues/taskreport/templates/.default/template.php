<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

global $APPLICATION;
Header('Content-Type: text/html; charset=' . LANG_CHARSET);

\Bitrix\Main\Loader::includeModule('ui');
$APPLICATION->SetTitle("Отчёт по ЗНИ 712663");
\Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([
    'GRID_ID' => $arResult['GRID']['ID'],
    'FILTER_ID' => $arResult['FILTER']['FILTER_ID'],
    'FILTER' => $arResult['FILTER']['FILTER'],
    //'FILTER_PRESETS' => $arResult['FILTER']['FILTER_PRESETS'],
    'THEME' => Bitrix\Main\UI\Filter\Theme::LIGHT,
    //'ENABLE_LIVE_SEARCH' => $arResult['FILTER']['ENABLE_LIVE_SEARCH'],
    'ENABLE_LABEL' => true,
    //'RESET_TO_DEFAULT_MODE' => $arResult['FILTER']['RESET_TO_DEFAULT_MODE'],
]);
$filterOption = new Bitrix\Main\UI\Filter\Options($arResult['FILTER']['FILTER_ID']);
$filterData = $filterOption->getFilter();
$f = json_encode($filterData);
$listAction = [];
$listAction[] = array(
    "text" => 'saveExcel',
    "click" => new \Bitrix\UI\Buttons\JsCode(
        "BX.DownloadExcelTaskReport.main($f)" //событие, которое выполнится при клике на кнопку
    ),
);


$linkButton = new \Bitrix\UI\Buttons\SaveButton([
    "click" => new \Bitrix\UI\Buttons\JsCode("BX.DownloadExcelTaskReport.main($f)"),
    "text" => "Сохранить в Excel"
]);

\Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkButton);
/*\Bitrix\UI\Toolbar\Facade\Toolbar::addButton(
    (new \Bitrix\UI\Buttons\SettingsButton([
        'menu' => [
            'items' => $listAction,
        ],
    ]))->setDataRole('worktime-grid-config-btn')
);*/
$APPLICATION->IncludeComponent(
    'bitrix:main.ui.grid',
    '',
    [
        'GRID_ID' => $arResult['GRID']['ID'],
        'COLUMNS' => $arResult['COLUMNS'],
        'ROWS' => $arResult['ROW'], // Массив данных для таблицы

        'SHOW_ROW_CHECKBOXES' => false,
        'NAV_OBJECT' => $arResult['NAV'],
        'AJAX_MODE' => 'Y',
        'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
        'PAGE_SIZES' => [
            ['NAME' => "5", 'VALUE' => '5'],
            ['NAME' => '10', 'VALUE' => '10'],
            ['NAME' => '20', 'VALUE' => '20'],
            ['NAME' => '50', 'VALUE' => '50'],
            ['NAME' => '100', 'VALUE' => '100']
        ],
        'AJAX_OPTION_JUMP'          => 'N',
        'SHOW_CHECK_ALL_CHECKBOXES' => false,
        'SHOW_ROW_ACTIONS_MENU'     => false,
        'SHOW_GRID_SETTINGS_MENU'   => false,
        'SHOW_NAVIGATION_PANEL'     => true,
        'SHOW_PAGINATION'           => true,
        'SHOW_SELECTED_COUNTER'     => false,
        'SHOW_TOTAL_COUNTER'        => true,
        "TOTAL_ROWS_COUNT"          => $arResult['NAV']->getRecordCount(),
        'SHOW_PAGESIZE'             => true,
        'SHOW_ACTION_PANEL'         => false,
        'ALLOW_COLUMNS_SORT'        => false,
        'ALLOW_COLUMNS_RESIZE'      => true,
        'ALLOW_HORIZONTAL_SCROLL'   => true,
        'ALLOW_SORT'                => false,
        'ALLOW_PIN_HEADER'          => true,
        'AJAX_OPTION_HISTORY'       => 'N',
    ],
    $this->getComponent()
);
?>

