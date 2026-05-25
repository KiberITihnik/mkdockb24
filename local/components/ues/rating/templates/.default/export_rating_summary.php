<?php
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
$APPLICATION->SetTitle("Отчёт по ЗНИ 719624");

$this->addExternalJS($templateFolder . '/assets/script.js');
$this->addExternalCss($templateFolder . '/assets/styles.css');
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Crm\CompanyTable;

$listId = 'Report_ZNI';

$gridOptions = new Bitrix\Main\Grid\Options($listId);
$sort = $gridOptions->getSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
$navParams = $gridOptions->getNavParams();

$nav = new PageNavigation($listId);
$nav->allowAllRecords(true)
    ->setPageSize($navParams['nPageSize'])
    ->initFromUri();

$filterOptions = new FilterOptions($listId);
$filterData = $filterOptions->getFilter([]);

$arFilter = [];
$arFilter = ['UF_CRM_1614705167584' => '120'];
if (isset($filterData['Otdelenie'])) $arFilter["UF_CRM_1613911308229"] = $filterData['Otdelenie'];
if (isset($filterData['Rajon'])) $arFilter["UF_CRM_1618837700008"] = $filterData['Rajon'];
if (isset($filterData['Name_Pokazatel'])) $arFilter["UF_CRM_1629717377021"] = $filterData['Name_Pokazatel'];
if (isset($filterData['LK'])) $arFilter["UF_CRM_1629718584095"] = $filterData['LK'];

$objects = CompanyTable::getList([
    "filter" => $arFilter,
    "select" => [
        "ID",
        "TITLE",
        "UF_CRM_1624979509",    //ЕЛС
        "UF_CRM_1613911308229", //Отделение
        "UF_CRM_1618837700008", //код района
        "UF_CRM_1613911957469", //Район/участок
        "UF_CRM_1629717377021", //Наименование рейтинга (столбец M - 12)
        "UF_CRM_1629718584095", //Регистрация в ЛК, балл (столбец Е - 4)
        "UF_CRM_1629719748959", //Подтвержденный e-mail, балл (столбец F - 5)
        "UF_CRM_1629720570337", //Наличие переданных показаний по 25 число 23:59:59, балл (столбец G - 6)
        "UF_CRM_1629723731940", //Наличие переданных показаний через ЛК, балл (столбец H - 7)
        "UF_CRM_1629742063706", //Полная оплата по 10 число 23:59:59, балл (столбец I - 8)
        "UF_CRM_1629809321689", //Полный аванс до конца расчетного месяца, балл (столбец J - 9)
        "UF_CRM_1629810627314", //Полная оплата по 10 число 23:59:59 через ЛК, балл (столбец K - 10)
        "UF_CRM_1629870870109", //Отказ от бумажной квитанции, балл (столбец L - 11)
    ],
    "order" => [
        "UF_CRM_1624979509" => "DESC"
    ],
    "count_total" => true,
    'limit' => $nav->getLimit(),
    'offset' => $nav->getOffset(),
]);

$nav->setRecordCount($objects->getCount());

$list = [];
while ($object = $objects->fetch()) {
    $list[] = [
        "data" => [
            'Company_LS' => $object["UF_CRM_1624979509"],
            'Company_Otdelenie' => $object["UF_CRM_1613911308229"],
            'Company_Code_Rajon' => $object["UF_CRM_1618837700008"],
            'Company_Municipal_Rajon' => $object["UF_CRM_1613911957469"],
            'Company_Name_Segment' => $object["UF_CRM_1629717377021"],
            'Company_Registr_v_LK' => $object["UF_CRM_1629718584095"],
            'Company_Podtvergdenie_Email' => $object["UF_CRM_1629719748959"],
            'Company_Pokazaniya_25' => $object["UF_CRM_1629720570337"],
            'Company_Pokazaniya_v_LK' => $object["UF_CRM_1629723731940"],
            'Company_Polnaya_Oplata_10' => $object["UF_CRM_1629742063706"],
            'Company_Polniy_Avans' => $object["UF_CRM_1629809321689"],
            'Company_Polnaya_Oplata_10_v_LK' => $object["UF_CRM_1629810627314"],
            'Company_Bez_Bumag' => $object["UF_CRM_1629870870109"],
        ]
    ];
}

global $DB; //подключаем базу

$arOtdelenie = $DB->Query("SELECT DISTINCT UF_CRM_1613911308229 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1613911308229 LIKE '%ОСЭ%';");
$otdelenieItems = [];
while ($rowOtd = $arOtdelenie->Fetch()) {
    $otdelenieItems[$rowOtd['UF_CRM_1613911308229']] = $rowOtd['UF_CRM_1613911308229'];
}
$arRajon = $DB->Query("SELECT DISTINCT UF_CRM_1618837700008, UF_CRM_1613911957469 FROM `b_uts_crm_company` WHERE UF_CRM_1618837700008 IS NOT NULL AND UF_CRM_1618837700008 <> '' AND UF_CRM_1618837700008 REGEXP '[0-9][0-9]' ORDER BY UF_CRM_1618837700008 ASC;");
$rajonItems = [];
while ($rowRajon = $arRajon->Fetch()) {
    $rajonItems[$rowRajon['UF_CRM_1618837700008']] = "[" . $rowRajon['UF_CRM_1618837700008'] . "] " . $rowRajon['UF_CRM_1613911957469'];
}
$arNamePokazatel = $DB->Query("SELECT DISTINCT UF_CRM_1629717377021 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629717377021 IS NOT NULL;");
$namePokazatelItems = [];
while ($rowNamePokazatel = $arNamePokazatel->Fetch()) {
    $namePokazatelItems[$rowNamePokazatel['UF_CRM_1629717377021']] = $rowNamePokazatel['UF_CRM_1629717377021'];
}
$arLk = $DB->Query("SELECT DISTINCT UF_CRM_1629718584095 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629718584095 IS NOT NULL;");
$lkItems = [];
while ($rowLk = $arLk->Fetch()) {
    $lkItems[$rowLk['UF_CRM_1629718584095']] = $rowLk['UF_CRM_1629718584095'];
}

$uiFilter = [
    ['id' => 'Otdelenie', 'name' => 'Отделение (ОСЭ)', 'type' => 'list', 'items' => $otdelenieItems, 'params' => ['multiple' => 'Y']],
    ['id' => 'Rajon', 'name' => 'Муниципальный район', 'type' => 'list', 'items' => $rajonItems, 'params' => ['multiple' => 'Y']],
    ['id' => 'Name_Pokazatel', 'name' => 'Наименование показателя', 'type' => 'list', 'items' => $namePokazatelItems, 'params' => ['multiple' => 'Y']],
    ['id' => 'LK', 'name' => 'Регистрация в ЛК', 'type' => 'list', 'items' => $lkItems, 'params' => ['multiple' => 'Y']],];

$tableColumns = [
    ['id' => 'Company_LS', 'name' => 'Лицевой счет ЭЭ', 'sort' => 'Company_LS', 'default' => true],
    ['id' => 'Company_Otdelenie', 'name' => 'Отделение', 'sort' => 'Company_Otdelenie', 'default' => true],
    ['id' => 'Company_Code_Rajon', 'name' => 'Код района', 'sort' => 'Company_Code_Rajon', 'default' => true],
    ['id' => 'Company_Municipal_Rajon', 'name' => 'Муниципальный район', 'sort' => 'Company_Municipal_Rajon', 'default' => true],
    ['id' => 'Company_Gorod', 'name' => 'Город', 'sort' => 'Company_Gorod', 'default' => true],
    ['id' => 'Company_Name_Segment', 'name' => 'Наименование сегмента', 'sort' => 'Company_Name_Segment', 'default' => true],
    ['id' => 'Company_Registr_v_LK', 'name' => 'Регистрация в ЛК', 'sort' => 'Company_Registr_v_LK', 'default' => true],
    ['id' => 'Company_Podtvergdenie_Email', 'name' => 'Подтвержденный e-mail', 'sort' => 'Company_Podtvergdenie_Email', 'default' => true],
    ['id' => 'Company_Pokazaniya_25', 'name' => 'Наличие переданных показаний по 25 число', 'sort' => 'Company_Pokazaniya_25', 'default' => true],
    ['id' => 'Company_Pokazaniya_v_LK', 'name' => 'Наличие переданных показаний через ЛК', 'sort' => 'Company_Pokazaniya_v_LK', 'default' => true],
    ['id' => 'Company_Polnaya_Oplata_10', 'name' => 'Полная оплата по 10 число', 'sort' => 'Company_Polnaya_Oplata_10', 'default' => true],
    ['id' => 'Company_Polniy_Avans', 'name' => 'Полный аванс до конца расчетного месяца', 'sort' => 'Company_Polniy_Avans', 'default' => true],
    ['id' => 'Company_Polnaya_Oplata_10_v_LK', 'name' => 'Полная оплата по 10 число через ЛК', 'sort' => 'Company_Polnaya_Oplata_10_v_LK', 'default' => true],
    ['id' => 'Company_Bez_Bumag', 'name' => 'Отказ от бумажной квитанции', 'sort' => 'Company_Bez_Bumag', 'default' => true],
];
?>
    <div>
        <?php
        \Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([
            'FILTER_ID' => $listId,
            'GRID_ID' => $listId,
            'FILTER' => $uiFilter,
            'ENABLE_LIVE_SEARCH' => true,
            'ENABLE_LABEL' => true
        ]);

        use Bitrix\Main\Application;

        $request = Application::getInstance()->getContext()->getRequest();
        $redirect = $request->getRequestedPageDirectory();
        $pattern = "/\/export_rating_summary\/$/";
        $replacement = "";
        $result = preg_replace($pattern, $replacement, $redirect);

        //кнопка-ссылка Сводный отчёт
        $reportButton = new \Bitrix\UI\Buttons\Button([
            "link" => $result . '/',
            "text" => "Сводный отчёт",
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
        'GRID_ID' => $listId,
        'COLUMNS' => $tableColumns,
        'ROWS' => $list, // Массив данных для таблицы
        'SHOW_ROW_CHECKBOXES' => false,
        'NAV_OBJECT' => $nav,
        'AJAX_MODE' => 'Y',
        'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
        'PAGE_SIZES' => [
            ['NAME' => "5", 'VALUE' => '5'],
            ['NAME' => '10', 'VALUE' => '10'],
            ['NAME' => '20', 'VALUE' => '20'],
            ['NAME' => '50', 'VALUE' => '50'],
            ['NAME' => '100', 'VALUE' => '100']
        ],
        'AJAX_OPTION_JUMP' => 'Y',
        'SHOW_CHECK_ALL_CHECKBOXES' => true,
        'SHOW_ROW_ACTIONS_MENU' => true,
        'SHOW_GRID_SETTINGS_MENU' => true,
        'SHOW_NAVIGATION_PANEL' => true,
        'SHOW_PAGINATION' => true,
        'SHOW_SELECTED_COUNTER' => true,
        'SHOW_TOTAL_COUNTER' => true,
        "TOTAL_ROWS_COUNT" => $nav->getRecordCount(),
        'SHOW_PAGESIZE' => true,
        'SHOW_ACTION_PANEL' => true,
        'ALLOW_COLUMNS_SORT' => true,
        'ALLOW_COLUMNS_RESIZE' => true,
        'ALLOW_HORIZONTAL_SCROLL' => true,
        'ALLOW_SORT' => false,
        'ALLOW_PIN_HEADER' => true,
        'AJAX_OPTION_HISTORY' => 'N',
    ]
);
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/footer.php");