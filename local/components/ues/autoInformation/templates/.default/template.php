<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

global $APPLICATION;
Header('Content-Type: text/html; charset=' . LANG_CHARSET);

\Bitrix\Main\Loader::includeModule('ui');
$APPLICATION->SetTitle("Поиск автоинформирования");
\Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([
    'GRID_ID' => $arResult['GRID']['ID'],
    'FILTER_ID' => $arResult['FILTER']['FILTER_ID'],
    'FILTER' => $arResult['FILTER']['FILTER'],
    'THEME' => Bitrix\Main\UI\Filter\Theme::LIGHT,
    'ENABLE_LABEL' => true,
]);
$filterOption = new Bitrix\Main\UI\Filter\Options($arResult['FILTER']['FILTER_ID']);
$filterData = $filterOption->getFilter([]);
$f = json_encode($filterData, JSON_UNESCAPED_UNICODE);

//var_dump($filterData);

$listAction = [];
$listAction[] = array(
    "text" => 'saveExcel',
    "click" => new \Bitrix\UI\Buttons\JsCode(
        "BX.DownloadExcelAutoInformation.main($f)"
    ),
);
$linkCsvBtn = new \Bitrix\UI\Buttons\SaveButton([
    "click" => new \Bitrix\UI\Buttons\JsCode("BX.DownloadExcelAutoInformation.downloadFile('csv', $f)"),
    "text" => "Сохранить в CSV"
]);

$linkExcelBtn = new \Bitrix\UI\Buttons\SaveButton([
    "click" => new \Bitrix\UI\Buttons\JsCode("BX.DownloadExcelAutoInformation.downloadFile('excel', $f)"),
    "text" => "Сохранить в Excel"
]);

\Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkCsvBtn);
\Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkExcelBtn);
$APPLICATION->IncludeComponent(
    'bitrix:main.ui.grid',
    '',
    [
        'GRID_ID' => $arResult['GRID']['ID'],
        'COLUMNS' => $arResult['COLUMNS'],
        'ROWS' => $arResult['ROW'],
        'FILTER' => $arResult['COLUMNS'],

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
        'SHOW_ROW_ACTIONS_MENU'     => true,
        'SHOW_GRID_SETTINGS_MENU'   => false,
        'SHOW_NAVIGATION_PANEL'     => true,
        'SHOW_PAGINATION'           => true,
        'SHOW_SELECTED_COUNTER'     => false,
        'SHOW_TOTAL_COUNTER'        => true,
        "TOTAL_ROWS_COUNT"          => $arResult['NAV']->getRecordCount(),
        'SHOW_PAGESIZE'             => true,
        'SHOW_ACTION_PANEL'         => false,
        'ALLOW_COLUMNS_SORT'        => true,
        'ALLOW_COLUMNS_RESIZE'      => true,
        'ALLOW_HORIZONTAL_SCROLL'   => true,
        'ALLOW_SORT'                => true,
        'ALLOW_PIN_HEADER'          => true,
        'AJAX_OPTION_HISTORY'       => 'Y',
    ],
    $this->getComponent()
);
?>