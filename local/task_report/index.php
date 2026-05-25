<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Отчёт по ЗНИ 712663");
use Lib\Handler;
$list_id = 'Report_ZNI';
$grid_options = new Bitrix\Main\Grid\Options($list_id);
$sort = $grid_options->GetSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
$nav_params = $grid_options->GetNavParams();
$nav = new Bitrix\Main\UI\PageNavigation($list_id);
$pageSize = [
    ["NAME" => "5", "VALUE" => "5"],
    ["NAME" => "10", "VALUE" => "10"],
    ["NAME" => "20", "VALUE" => "20"],
    ["NAME" => "50", "VALUE" => "50"],
    ["NAME" => "100", "VALUE" => "100"],
];
$nav->allowAllRecords(true)
    ->setPageSize($nav_params['nPageSize'])
    ->setPageSizes($pageSize)
    ->initFromUri();

/* -------------------------- параметры фильтрации -------------------------- */
$filterOption = new Bitrix\Main\UI\Filter\Options($list_id);
$filterData = $filterOption->getFilter([]);
$filter = [
    "><CREATED_DATE" => [
        empty($filterData['TASK_DATE_CREATE_from']) ? date("Y-m-d 00:00:00") :$filterData['TASK_DATE_CREATE_from'],
        empty($filterData['TASK_DATE_CREATE_to']) ? date("Y-m-d 23:59:59") :$filterData['TASK_DATE_CREATE_to'],
    ],
    "%UF_CRM_TASK" => !empty($filterData['Deal_ID']) ? "D_".$filterData['Deal_ID'] : "D_",
];

if($filterData['FIO'])
    $filter['FIO'] = '%'.$filterData['FIO'].'%';

if($filterData['TASK_DATE_CLOSE_from'])
    $filter['><CLOSED_DATE'][0] = $filterData['TASK_DATE_CLOSE_from'];

if($filterData['TASK_DATE_CLOSE_to'])
    $filter['><CLOSED_DATE'][1] = $filterData['TASK_DATE_CLOSE_to'];

if($filterData['DEPARTMENT_NAME']){
    $sectionList = \Bitrix\Iblock\SectionTable::getList(array(
        "select" => array("ID"),
        "filter" => array("NAME" => '%'.$filterData['DEPARTMENT_NAME'].'%', 'ACTIVE' => 'Y', 'IBLOCK_ID' => \Bitrix\Main\Config\Option::get('intranet', 'iblock_structure', 0)),
    ))->fetchAll();
    if($sectionList){
        $filter['RESPONSIBLE.UF_DEPARTMENT'] = array_values(array_unique(array_column($sectionList, 'ID')));
    }
}

if (\Bitrix\Main\Loader::includeModule('tasks')){
    $TASK_LIST = \Bitrix\Tasks\Internals\TaskTable::GetList(array(
        "filter" => $filter,
        "select" => Array(
            "ID","TITLE", "CREATED_DATE","RESPONSIBLE_ID",
            "RESPONSIBLE2_" => 'RESPONSIBLE', "DEADLINE","CLOSED_DATE","UF_CRM_TASK", "UF_VARIANT_OTVETA",
            'DEPARTMENT' => 'RESPONSIBLE.UF_DEPARTMENT',
            new \Bitrix\Main\ORM\Fields\ExpressionField('FIO', 'CONCAT(%s, " ", %s, " ", %s)', ['RESPONSIBLE.LAST_NAME', 'RESPONSIBLE.NAME', 'RESPONSIBLE.SECOND_NAME']),
        ),
        'group' => ['ID'],
        "order" => Array("CREATED_DATE"=>"DESC"),
        "count_total" => true,
        'limit' => $nav->getLimit(),
        'offset' => $nav->getOffset(),
    ));
    $nav->setRecordCount($TASK_LIST->getCount());
    while($TASK = $TASK_LIST->fetch()){
        $user_data = \Bitrix\Main\UserTable::getList(array(
            "select"=> Array("NAME","SECOND_NAME","LAST_NAME","UF_DEPARTMENT"),
            "filter"=> Array("=ID" => intval($TASK["RESPONSIBLE_ID"])),
            "order" => Array("ID" => "ASC")
        ))->fetch();

        $TASK_RESPONSIBLE_ID = $user_data["NAME"]." ".$user_data["SECOND_NAME"]." ".$user_data["LAST_NAME"];
        $DepNames = \Bitrix\Main\UserUtils::getDepartmentNames($user_data["UF_DEPARTMENT"]);

        Bitrix\Main\Loader::includeModule('crm');
        $Obrash_Filter = ["=ID"=> Handler::getDealUfCrmTask($TASK["UF_CRM_TASK"]), "CHECK_PERMISSIONS"=>"N"];
        $Obrash_Select = Array(
            "ID",
            "TITLE",
            "BEGINDATE",
            "ASSIGNED_BY_ID",
            "UF_CRM_1616430648614",
            "UF_CRM_1614588720886",
            "UF_CRM_1614588731051",
            "UF_CRM_1614588736293",
            "UF_CRM_1615483178917", //-- код услуги
            "UF_CRM_GROUP_THEME",
            "UF_CRM_THEME_OBRASHCHENIYA",
            "COMMENTS",
            "COMPANY_ID",
            "STAGE_ID",
            "CATEGORY_ID",
            "STAGE_SEMANTIC_ID",
            "UF_RESPONSE_METHOD",
            'UF_CRM_DEAL_AUTOANSWER_STATUS'
        );
        $Obrash_data = CCrmDeal::GetList(Array(), $Obrash_Filter, $Obrash_Select)->Fetch();
        /* ----------------- по "UF_CRM_GROUP_THEME" и "UF_CRM_THEME_OBRASHCHENIYA"," получаем названия   ---------------- */
        $UF_CRM_GROUP_THEME = \Bitrix\Iblock\ElementTable::getList([
            'select' => ['NAME'],
            'order' => ['NAME' => 'ASC'],
            'filter' => ['IBLOCK_ID' => 54, 'ID' => $Obrash_data["UF_CRM_GROUP_THEME"]]
        ])->fetch();

        $UF_CRM_THEME_OBRASHCHENIYA = \Bitrix\Iblock\ElementTable::getList([
            'select' => ['NAME'],
            'order' => ['NAME' => 'ASC'],
            'filter' => ['IBLOCK_ID' => 55, 'ID' => $Obrash_data["UF_CRM_THEME_OBRASHCHENIYA"]]
        ])->fetch();

        /* ----------------- по "COMPANY_ID" получаем данные объекта ---------------- */
        $Company_Filter = Array("ID"=> $Obrash_data["COMPANY_ID"], "CHECK_PERMISSIONS"=>"N");
        $Company_Select = Array("ID", "TITLE", "UF_CRM_1618837700008", "UF_CRM_1624979509");

        $Company_date = CCrmCompany::GetList(Array(),$Company_Filter,$Company_Select)->Fetch();

        /* ----------------- по "STAGE_ID и CATEGORY_ID" получаем название стадии обращения  ---------------- */
        $StageList = \Bitrix\Crm\Category\DealCategory::getStageList($Obrash_data["CATEGORY_ID"]);
        if ($StageList == "1")
            continue;

        $OBRASH_STAGE = $StageList[$Obrash_data["STAGE_ID"]];

        /* ----------------- по "ASSIGNED_BY_ID" получаем ФИО ответственного за обращение  ---------------- */
        $ASSIGNED_BY_ID = \Bitrix\Main\UserTable::getById($Obrash_data["ASSIGNED_BY_ID"])->fetch();
        $OBRASH_FIO = $ASSIGNED_BY_ID["NAME"]." ".$ASSIGNED_BY_ID["SECOND_NAME"]." ".$ASSIGNED_BY_ID["LAST_NAME"];

        /* ----------------- Разбираем полученный массив по столбцам ---------------- */
        $daysDiff = null;
        if(!empty($TASK["CLOSED_DATE"])){
            $dateStart = new \Bitrix\Main\Type\DateTime($Obrash_data['BEGINDATE']);
            $interval = $TASK["CLOSED_DATE"]->getTimestamp() - $dateStart->getTimestamp();
            $daysDiff = floor($interval / (60 * 60 * 24));
        }

        $countResult = Bitrix\Crm\DealTable::getCount(
            array(
                'UF_CRM_1614588720886' => $Obrash_data["UF_CRM_1614588720886"],
                'UF_CRM_THEME_OBRASHCHENIYA' => $Obrash_data['UF_CRM_THEME_OBRASHCHENIYA'],
                "><DATE_CREATE" => [
                    (new \Bitrix\Main\Type\DateTime($Obrash_data["BEGINDATE"]))->add('-3 months')->format('d.m.Y'),
                    $Obrash_data["BEGINDATE"],
                ],
            )
        );
        $list[] = [
            "data" => [
                "OBRASH_ID" => $Obrash_data["ID"],
                "OBRASH_BEGINDATE" => str_replace(' 00:00:00','',$Obrash_data["BEGINDATE"]),
                "OBRASH_ASSIGNED_BY_ID" => $OBRASH_FIO,
                "OBRASH_UF_CRM_1616430648614" => $Obrash_data["UF_CRM_1616430648614"],
                "Company_UF_CRM_1618837700008" => $Company_date["UF_CRM_1618837700008"],
                "OBRASH_UF_CRM_1614588720886" => $Obrash_data["UF_CRM_1614588720886"],
                "OBRASH_UF_CRM_1614588731051" => $Obrash_data["UF_CRM_1614588731051"],
                "OBRASH_UF_CRM_1614588736293" => $Obrash_data["UF_CRM_1614588736293"],
                "OBRASH_UF_CRM_1615483178917" => $Obrash_data["UF_CRM_1615483178917"], // -- код услуги
                "OBRASH_UF_CRM_GROUP_THEME" => $UF_CRM_GROUP_THEME["NAME"],
                "OBRASH_UF_CRM_THEME_OBRASHCHENIYA" => $UF_CRM_THEME_OBRASHCHENIYA["NAME"],
                "OBRASH_COMMENTS" => $Obrash_data["COMMENTS"],
                "TASK_CREATED_DATE" => $TASK["CREATED_DATE"],
                "DepNames" => $DepNames[1]["NAME"].' / '.$DepNames[0]["NAME"],
                "TASK_RESPONSIBLE_ID" => $TASK_RESPONSIBLE_ID,
                "TASK_DEADLINE" => $TASK["DEADLINE"],
                "TASK_CLOSEDDATE" => $TASK["CLOSED_DATE"],
                "OBRASH_STAGE" => $OBRASH_STAGE,
                "Company_UF_CRM_1624979509" => $Company_date["UF_CRM_1624979509"],
                'UF_RESPONSE_METHOD' => $Obrash_data['UF_RESPONSE_METHOD'],
                'CLOSE_10' => $daysDiff !== null & $daysDiff <= 10 ? 'Да' : '',
                'CLOSE_30' => $daysDiff !== null & $daysDiff >= 10 && $daysDiff <=30 ? 'Да' : '',
                'CLOSE_MORE_30' => $daysDiff !== null & $daysDiff > 30 ? 'Да' : '',
                'INTERMEDIATE_RESPONSE' => $Obrash_data['UF_CRM_DEAL_AUTOANSWER_STATUS'] ? 'Да' : '',
                'REPEATED_REQUESTS' => $countResult > 0  ? 'Да' : '',
            ]
        ];
    }
}

$ui_filter = [
    ['id' => 'Deal_ID', 'name' => 'Номер обращения', 'type'=>'text', 'default' => true],
    ['id' => 'TASK_DATE_CREATE', 'name' => 'Дата создания задачи', 'type'=>'date', "time" => true, 'default' => true],
    ['id' => 'TASK_DATE_CLOSE', 'name' => 'Дата закрытия обращения', 'type'=>'date', "time" => true, 'default' => true],
    ['id' => 'FIO', 'name' => 'по ФИО сотрудника', 'type'=>'text', 'default' => true],
    ['id' => 'DEPARTMENT_NAME', 'name' => 'Наименование подразделения', 'type'=>'text', 'default' => true],
];
/* -------------------------- Параметры фильтра по-умолчанию ------------------------- */
$ui_filter_preset = [
    "name" => 'Сегодня',
    "default" => 'true', // если true - пресет по умолчанию
    "fields" => [
        "TASK_DATE_CREATE" => "CURRENT DAY"
    ]
];

/* ----------------------------- Колонки таблицы ---------------------------- */
$TABLE_COLUMNS = [
    ['id' => 'OBRASH_ID', 'name' => 'Номер обращения потребителя', 'sort' => 'OBRASH_ID', 'default' => true],
    ['id' => 'OBRASH_BEGINDATE', 'name' => 'Дата обращения потребителя', 'sort' => 'OBRASH_BEGINDATE', 'default' => true],
    ['id' => 'OBRASH_ASSIGNED_BY_ID', 'name' => 'ФИО регистратора (фронт- офис)', 'sort' => 'OBRASH_ASSIGNED_BY_ID', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_1616430648614', 'name' => 'Источник поступления обращения (канал связи)', 'sort' => 'OBRASH_UF_CRM_1616430648614', 'default' => true],
    ['id' => 'Company_UF_CRM_1618837700008', 'name' => 'Код района', 'sort' => 'Company_UF_CRM_1618837700008', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_1614588720886', 'name' => 'Лицевой счёт', 'sort' => 'OBRASH_UF_CRM_1614588720886', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_1615483178917', 'name' => 'Код Услуги', 'sort' => 'OBRASH_UF_CRM_1615483178917', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_1614588731051', 'name' => 'ФИО', 'sort' => 'OBRASH_UF_CRM_1614588731051', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_1614588736293', 'name' => 'Адрес', 'sort' => 'OBRASH_UF_CRM_1614588736293', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_GROUP_THEME', 'name' => 'Группа тем', 'sort' => 'OBRASH_UF_CRM_GROUP_THEME', 'default' => true],
    ['id' => 'OBRASH_UF_CRM_THEME_OBRASHCHENIYA', 'name' => 'Тема обращения', 'sort' => 'OBRASH_UF_CRM_THEME_OBRASHCHENIYA', 'default' => true],
    ['id' => 'OBRASH_COMMENTS', 'name' => 'Комментарий', 'sort' => 'OBRASH_COMMENTS', 'default' => true],
    ['id' => 'TASK_CREATED_DATE', 'name' => 'Дата постановки задачи в Бэкофис', 'sort' => 'TASK_CREATED_DATE', 'default' => true],
    ['id' => 'DepNames', 'name' => 'Сектор/группа (маршрут)', 'sort' => 'DepNames', 'default' => true],
    ['id' => 'TASK_RESPONSIBLE_ID', 'name' => 'ФИО ответственного (Бэк-офис)', 'sort' => 'TASK_RESPONSIBLE_ID', 'default' => true],
    ['id' => 'TASK_DEADLINE', 'name' => 'Плановый срок ответа (дата)', 'sort' => 'TASK_DEADLINE', 'default' => true],
    ['id' => 'TASK_CLOSEDDATE', 'name' => 'Фактический срок ответа (дата)', 'sort' => 'TASK_CLOSEDDATE', 'default' => true],
    ['id' => 'OBRASH_STAGE', 'name' => 'Статус обращения (в работе/закрытые)', 'sort' => 'OBRASH_STAGE', 'default' => true],
    ['id' => 'Company_UF_CRM_1624979509', 'name' => 'ЕЛС (единый лицевой счет)', 'sort' => 'Company_UF_CRM_1624979509', 'default' => true],
    ['id' => 'CLOSE_10', 'name' => 'Закрыто в периоде 0-10 дней', 'default' => true],
    ['id' => 'CLOSE_30', 'name' => 'Закрыто в периоде 10-30 дней', 'default' => true],
    ['id' => 'CLOSE_MORE_30', 'name' => 'Закрыто в периоде более 30 дней', 'default' => true],
    ['id' => 'INTERMEDIATE_RESPONSE', 'name' => 'Промежуточный ответ', 'default' => true],
    ['id' => 'REPEATED_REQUESTS', 'name' => 'Повторные обращения по одной теме за последние 3 месяца', 'default' => true],
    ['id' => 'UF_RESPONSE_METHOD', 'name' => 'Способ ответа', 'default' => true],
];
    ?>
<?
\Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([
    'FILTER_ID' => $list_id,
    'GRID_ID' => $list_id,
    'FILTER' => $ui_filter,
    'FILTER_PRESETS' => $ui_filter_preset,
    'ENABLE_LIVE_SEARCH' => true,
    'ENABLE_LABEL' => true
]);
$linkButton = new \Bitrix\UI\Buttons\SaveButton([
    "link" => "https://{$_SERVER['SERVER_NAME']}/local/task_report/Export_EXCEL.php",
    "text" => "Сохранить в Excel"
]);

\Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkButton);

?>
<style>
    .main-ui-pagination-pages, .main-ui-pagination-label,
    .main-ui-pagination-pages-list, .main-ui-pagination-page,
    .main-ui-pagination-arrows, .main-ui-pagination-arrow {
        display: inline-flex;
    }
</style>
<?php
$APPLICATION->IncludeComponent(
    'bitrix:main.ui.grid',
    '',
    [
    'GRID_ID' => $list_id,
    'COLUMNS' => $TABLE_COLUMNS,
    'ROWS' => $list, // Массив данных для таблицы

    'SHOW_ROW_CHECKBOXES' => false,
    'NAV_OBJECT' => $nav,
    'AJAX_MODE' => 'Y',
    'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''),
    'PAGE_SIZES' => $pageSize,
    'AJAX_OPTION_JUMP'          => 'N',
    'SHOW_CHECK_ALL_CHECKBOXES' => false,
    'SHOW_ROW_ACTIONS_MENU'     => false,
    'SHOW_GRID_SETTINGS_MENU'   => false,
    'SHOW_NAVIGATION_PANEL'     => true,
    'SHOW_PAGINATION'           => true,
    'SHOW_SELECTED_COUNTER'     => false,
    'SHOW_TOTAL_COUNTER'        => true,
    "TOTAL_ROWS_COUNT"          => $nav->getRecordCount(),
    'SHOW_PAGESIZE'             => true,
    'SHOW_ACTION_PANEL'         => false,
    'ALLOW_COLUMNS_SORT'        => false,
    'ALLOW_COLUMNS_RESIZE'      => true,
    'ALLOW_HORIZONTAL_SCROLL'   => true,
    'ALLOW_SORT'                => false,
    'ALLOW_PIN_HEADER'          => true,
    'AJAX_OPTION_HISTORY'       => 'N',
    ]
);
?>

<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>