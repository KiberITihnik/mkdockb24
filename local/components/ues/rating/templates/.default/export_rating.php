<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");

$APPLICATION->SetTitle("Сводный отчёт по ЗНИ 712663");
$this->addExternalJS($templateFolder . '/assets/script.js');
$this->addExternalCss($templateFolder . '/assets/styles.css');
use \Bitrix\Crm;
use Bitrix\Main\UI\Buttons\Button;
use Bitrix\Main\UI\Buttons\Color;
use Bitrix\Main\Application;

define('COMPANY_FILTER_VALUE', '120');
$reportGrid = 'Report_ZNI';

/* ----------------------------- Таблица -- Grid ---------------------------- */
$gridOptions = new Bitrix\Main\Grid\Options($reportGrid);

global $DB; //подключаем базу
/* ---------------------------- Наименование показателя UF_CRM_1629717377021 ---------------------------- */
$arNamePokazatel = $DB->Query("SELECT DISTINCT UF_CRM_1629717377021 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629717377021 IS NOT NULL AND b_uts_crm_company.UF_CRM_1614705167584 = '" . COMPANY_FILTER_VALUE . "';");
$namePokazatelItems = [];
while ($rowNamePokazatel = $arNamePokazatel->Fetch()) {
    $namePokazatelItems[$rowNamePokazatel['UF_CRM_1629717377021']] = $rowNamePokazatel['UF_CRM_1629717377021'];
}

$arFilter = array(
    ["UF_CRM_1629718584095" => '5/5'], //Регистрация в ЛК (5)
    ["UF_CRM_1629719748959" => '5/5'], //Заполнен e-mail (5)
    ["UF_CRM_1629720570337" => '6/6'], //Передача показаний (6)
    ["UF_CRM_1629723731940" => '6/6'], //Передача показаний через ЛК (6)
    ["UF_CRM_1629742063706" => '18/18'], //Полная оплата до 11 числа (18)
    ["UF_CRM_1629809321689" => '18/18'], //Полная оплата до 01 числа (18)
    ["UF_CRM_1629810627314" => '12/12'], //Оплата произведена через ЛК (12)
    ["UF_CRM_1629870870109" => '30/30'], //Установлен признак получать счета на e-mail (30)
);

$objects = [];
foreach ($namePokazatelItems as $namePokazatel) {
    $pokazatel = ["UF_CRM_1629717377021" => $namePokazatel];

    foreach ($arFilter as $pole) {
        $filter = [$pokazatel, $pole];
        $sball = (int)explode('/', implode($filter[1]))[0];

        $objects[$namePokazatel][key($pole)] = Crm\CompanyTable::getList(array(
                "filter" => $filter,
                "select" => ["ID"],
                "order" => [],
                "count_total" => true,
                'limit' => 1,
            )
        )->getCount();

        $objects[$namePokazatel]['All'] += $objects[$namePokazatel][key($pole)];
        $objects[$namePokazatel]['Ballov'] += $objects[$namePokazatel][key($pole)] * $sball;
    }
}

$allSegment = array_sum(array_column($objects, 'All'));
$allBallov = array_sum(array_column($objects, 'Ballov'));

/* ---------------------------- По всем сегментам --------------------------- */
$list[] = [
    "depth" => 1000,
    "data" => [
        'Name_segment' => 'По всем сегментам',
        'Name_pokazatel' => 'Всего',
        'Count_clients' => $allSegment,
        'Procent_ot_all' => number_format($allSegment * 100 / $allSegment, 2) . '%',
        'Summa_ballov' => $allBallov,
        'Procent_ballov' => number_format($allBallov * 100 / $allBallov, 2) . '%',
        'Srednii_ball' => number_format($allBallov / $allSegment, 1),
    ]
];

/* ----------------------------- Данные сегмента ---------------------------- */
foreach ($objects as $object => $segment) {
    $list[] = [
        "depth" => 100,
        "data" => [
            'Name_segment' => $object,
            'Name_pokazatel' => 'Итого по сегменту ' . $object,
            'Count_clients' => $segment['All'],
            'Procent_ot_all' => number_format($segment['All'] * 100 / $allSegment, 2) . '%',
            'Summa_ballov' => $segment['Ballov'],
            'Procent_ballov' => number_format($segment['Ballov'] * 100 / $allBallov, 2) . '%',
            'Srednii_ball' => number_format($segment['Ballov'] / $segment['All'], 1),
        ]
    ];

    /* ------------------------------- Показатели ------------------------------- */
    foreach ($segment as $segmentName => $countClients) {
        if (($segmentName != 'All') && ($segmentName != 'Ballov')) {
            switch ($segmentName) {
                case 'UF_CRM_1629718584095':
                    $segmentName = 'Регистрация в ЛК (5)';
                    $segmentBall = 5;
                    break;
                case 'UF_CRM_1629719748959':
                    $segmentName = 'Заполнен e-mail (5)';
                    $segmentBall = 5;
                    break;
                case 'UF_CRM_1629720570337':
                    $segmentName = 'Передача показаний (6)';
                    $segmentBall = 6;
                    break;
                case 'UF_CRM_1629723731940':
                    $segmentName = 'Передача показаний через ЛК (6)';
                    $segmentBall = 6;
                    break;
                case 'UF_CRM_1629742063706':
                    $segmentName = 'Полная оплата до 11 числа (18)';
                    $segmentBall = 18;
                    break;
                case 'UF_CRM_1629809321689':
                    $segmentName = 'Полная оплата до 01 числа (18)';
                    $segmentBall = 18;
                    break;
                case 'UF_CRM_1629810627314':
                    $segmentName = 'Оплата произведена через ЛК (12)';
                    $segmentBall = 12;
                    break;
                case 'UF_CRM_1629870870109':
                    $segmentName = 'Установлен признак получать счета на e-mail (30)';
                    $segmentBall = 30;
                    break;
            }
            $list[] = [
                "depth" => 10,
                "data" => [
                    'Name_segment' => $object,
                    'Name_pokazatel' => $segmentName,
                    'Count_clients' => $countClients,
                    'Procent_ot_all' => number_format($countClients * 100 / $segment['All'], 2) . '%',
                    'Summa_ballov' => $countClients * $segmentBall,
                    'Procent_ballov' => number_format($countClients * $segmentBall * 100 / $segment['Ballov'], 2) . '%',
                    'Srednii_ball' => number_format($countClients * $segmentBall / $countClients, 1),
                ]
            ];
        }
    }
}
/* ----------------------------- Колонки таблицы ---------------------------- */
$tableColumns = [
    ['id' => 'Name_segment', 'name' => 'Наименование сегмента', 'default' => true],
    ['id' => 'Name_pokazatel', 'name' => 'Наименование показателя (макс.балл)', 'default' => true],
    ['id' => 'Count_clients', 'name' => 'Количество клиентов', 'default' => true],
    ['id' => 'Procent_ot_all', 'name' => '% от общего количества клиентов', 'default' => true],
    ['id' => 'Summa_ballov', 'name' => 'Сумма баллов', 'sort' => 'Сумма баллов', 'default' => true],
    ['id' => 'Procent_ballov', 'name' => '% от общего количества баллов', 'default' => true],
    ['id' => 'Srednii_ball', 'name' => 'Средний балл по показателю', 'default' => true],
];
?>
<div>
    <?php
        $request = Application::getInstance()->getContext()->getRequest();
        $redirect = $request->getRequestedPageDirectory();

        //кнопка-ссылка Сводный отчёт
        $reportButton = new \Bitrix\UI\Buttons\Button([
            "link" => $redirect . "export_rating_summary/",
            "text" => "Отчёт по рейтингам",
            "color" => \Bitrix\UI\Buttons\Color::LIGHT_BORDER,
            "icon" => \Bitrix\UI\Buttons\Icon::BACK,
        ]);
        \Bitrix\UI\Toolbar\Facade\Toolbar::addButton($reportButton);
    ?>
</div>
<div style="clear: both;"></div>

<?php
$APPLICATION->IncludeComponent(
    'bitrix:main.ui.grid',
    '',
    [
        'GRID_ID' => $reportGrid,
        'COLUMNS' => $tableColumns,
        'ROWS' => $list, // Массив данных для таблицы
        'SHOW_ROW_CHECKBOXES' => false,
        'AJAX_OPTION_JUMP' => 'N',
        'SHOW_CHECK_ALL_CHECKBOXES' => false,
        'SHOW_ROW_ACTIONS_MENU' => false,
        'SHOW_GRID_SETTINGS_MENU' => false,
        'SHOW_SELECTED_COUNTER' => false,
        'SHOW_TOTAL_COUNTER' => false,
        "TOTAL_ROWS_COUNT" => false,
        'ALLOW_COLUMNS_SORT' => false,
        'ALLOW_COLUMNS_RESIZE' => true,
        'ALLOW_HORIZONTAL_SCROLL' => true,
        'ALLOW_SORT' => false,
        'ALLOW_PIN_HEADER' => false,
        'AJAX_OPTION_HISTORY' => 'N',
    ]
);
?>
<?php require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php"); ?>