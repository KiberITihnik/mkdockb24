<?php

use Bitrix\UI\Buttons\JsCode;
use Bitrix\UI\Buttons\SaveButton;
use Bitrix\UI\Toolbar\Facade\Toolbar;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {
    die();
}
CJSCore::Init(['jquery', 'popup']);
$APPLICATION->SetTitle("Сбор обратной связи клиента при очном обслуживании ЗНИ 4194045");
$gridId = $arResult['GRID']['GRID_ID'];
$columns = $arResult['GRID']['COLUMNS'];
$actionPanel = $arResult['GRID']['ACTION_PANEL'];
$nav = $arResult['PAGINATION'];

Toolbar::addFilter([
    'FILTER_ID' => $arResult['FILTER_ID'],
    'GRID_ID' => $gridId,
    'FILTER' => $arResult['FILTER_FIELDS'],
    'ENABLE_LIVE_SEARCH' => true,
    'ENABLE_LABEL' => true
]);

$linkButton = new SaveButton([
    "click" => new JsCode("BX.Custom.gridManager.downloadExcel()"),
    "text" => "Выгрузить в Excel"
]);

Toolbar::addButton($linkButton);
$arIncludeComponentParams = [
    'GRID_ID' => $gridId,
    'COLUMNS' => $columns,
    'ROWS' => $arResult['ROWS'],
    'AJAX_MODE' => 'Y',
    'AJAX_ID' => CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
    'PAGE_SIZES' => $arResult['PAGE_SIZE'],
    'AJAX_OPTION_JUMP' => 'N',
    'SHOW_ROW_ACTIONS_MENU' => false,
    'SHOW_GRID_SETTINGS_MENU' => true,
    'SHOW_TOTAL_COUNTER' => true,
    'SHOW_PAGESIZE' => true,
    'ALLOW_COLUMNS_SORT' => true,
    'ALLOW_COLUMNS_RESIZE' => true,
    'ALLOW_HORIZONTAL_SCROLL' => true,
    'ALLOW_SORT' => true,
    'ALLOW_PIN_HEADER' => true,
    'AJAX_OPTION_HISTORY' => 'N',
    'ACTION_PANEL' => $actionPanel,

    'NAV_OBJECT' => $arResult['PAGINATION'],
    'TOTAL_ROWS_COUNT' => $arResult['GRADE_COUNT'],
    'SHOW_PAGINATION' => true,

    'SHOW_SELECTED_COUNTER' => false,
    'SHOW_ROW_CHECKBOXES' => false,
    'SHOW_CHECK_ALL_CHECKBOXES' => false,
    'SHOW_ACTION_PANEL' => false,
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
