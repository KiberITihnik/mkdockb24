<?php

use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;
use Bitrix\Main\Web\Json;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
CJSCore::Init(['jquery', 'popup']);
$APPLICATION->SetTitle("Оценка обращений");
$gridId = $arResult['GRID']['GRID_ID'];
$columns = $arResult['GRID']['COLUMNS'];
$actionPanel = $arResult['GRID']['ACTION_PANEL'];
$nav = $arResult['PAGINATION'];

\Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([
    'FILTER_ID' => $arResult['FILTER_ID'],
    'GRID_ID' => $gridId,
    'FILTER' => $arResult['FILTER_FIELDS'],
    'ENABLE_LIVE_SEARCH' => true,
    'ENABLE_LABEL' => true
]);

$linkButton = new \Bitrix\UI\Buttons\SaveButton([
    "click" => new \Bitrix\UI\Buttons\JsCode("BX.Custom.gridManager.downloadExcel()"),
    "text" => "Выгрузить в Excel"
]);

\Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkButton);
$arIncludeComponentParams = [
    'GRID_ID' => $gridId,
    'COLUMNS' => $columns,
    'ROWS' => $arResult['ROWS'],
    'TOTAL_ROWS_COUNT' => $arResult['GRADE_COUNT'],
    'SHOW_ROW_CHECKBOXES' => false,
    'NAV_OBJECT' => $nav,
    'AJAX_MODE' => 'Y',
    'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
    'PAGE_SIZES' => $arResult['PAGE_SIZE'],
    'AJAX_OPTION_JUMP' => 'N',
    'SHOW_CHECK_ALL_CHECKBOXES' => false,
    'SHOW_ROW_ACTIONS_MENU' => false,
    'SHOW_GRID_SETTINGS_MENU' => true,
    'SHOW_TOTAL_COUNTER' => true,
    'SHOW_PAGESIZE' => true,
    'SHOW_ACTION_PANEL' => true,
    'ALLOW_COLUMNS_SORT' => true,
    'ALLOW_COLUMNS_RESIZE' => true,
    'ALLOW_HORIZONTAL_SCROLL' => true,
    'ALLOW_SORT' => true,
    'ALLOW_PIN_HEADER' => true,
    'AJAX_OPTION_HISTORY' => 'N',
    'ACTION_PANEL' => $actionPanel
];
if (empty($arResult['ROWS'])) {
    $arIncludeComponentParams['STUB'] = [
        'title' => 'Пустой фильтр',
        'description' => 'Необходимо настроить фильтр',
    ];
}
?>
<div class="crm-report-container">
    <?php
    $APPLICATION->IncludeComponent(
        'bitrix:main.ui.grid',
        '',
        $arIncludeComponentParams
    ); ?>
</div>

<script>
    BX.namespace("BX.Custom");
    document.addEventListener('DOMContentLoaded', () => {
        try {
            const gridId = '<?=$gridId?>';
            BX.Custom.gridManager = new GridManager(gridId);
        } catch (error) {
            console.error(error.message);
        }
    });
</script>
