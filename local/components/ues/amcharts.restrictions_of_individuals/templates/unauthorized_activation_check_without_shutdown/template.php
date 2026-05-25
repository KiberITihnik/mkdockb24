<?php

use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\UI\Extension;
use Bitrix\UI\Buttons\Button;
use Bitrix\UI\Toolbar\Facade\Toolbar;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true || empty($arResult) || empty($APPLICATION)) {
    die();
}
Extension::load(['amcharts4_theme_animated', 'amcharts4_plugin_sunburst']);
try {
    if (!Loader::includeModule('ui')) {
        die('Не удалось подключить модуль [ui].');
    }
} catch (LoaderException $e) {
    die($e->getMessage());
}

// Устанавливаем заголовок для страницы
$APPLICATION->SetTitle('Проверка на самовольное включение ЮЛ');

// Добавляем на страницу фильтр.
Toolbar::addFilter($arResult['TOOLBAR_FILTER']);

// Выпадающее меню из кнопки, структура аналогична BX.PopupMenuWindow.
$menuButton = new Button($arResult['MENU_BUTTON']);
Toolbar::addButton($menuButton);
?>
<div id="<?=$arResult['FILTER_ID']?>">
    <div id="chartdiv"></div>
    <div style="font-size: 1.8em;">
        <span>Всего количество работ: </span>
        <span><?php echo $arResult['ITEMS_COUNT_TOTAL'] ?></span>
    </div>
    <div style="font-size: 1.8em;">
        <span>Выполнено: </span>
        <span><?php echo $arResult['ITEMS_COUNT_COMPLETE'] ?></span>
    </div>
    <script>
        BX.ready(function(){
            let chartData = '<?=$arResult['chartData']?>';
            createChart(chartData);
        });
    </script>
</div>