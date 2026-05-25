<?
/**
 * @author [Danis Zaripov]
 * @email [zaripov.dan74@gmail.com]
 * @create date 2022-11-30 17:06:55
 */

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

$APPLICATION->SetTitle("Сводный отчёт по ЗНИ 712663");

// use \Bitrix\Main\UserTable;
use \Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\PageNavigation;
$ReportGrid = 'Report_ZNI';

    /* ----------------------------- Таблица -- Grid ---------------------------- */
        $grid_options = new Bitrix\Main\Grid\Options($ReportGrid);

        /* -------------------------- параметры сортировки -------------------------- */
        // $sort = $grid_options->GetSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
        
        /* ------------------------- постраничная навигация ------------------------- */
        // $nav_params = $grid_options->GetNavParams();

        // $nav = new Bitrix\Main\UI\PageNavigation($ReportGrid);
        // $nav->allowAllRecords(true)
        //     ->setPageSize($nav_params['nPageSize'])
        //     ->initFromUri();
            
        // if ($nav->allRecordsShown()) {
        //     $nav_params = false;
        // } else {
        //     $nav_params['iNumPage'] = $nav->getCurrentPage();
        // }

        /* -------------------------- параметры фильтрации -------------------------- */
        // $filterOption = new Bitrix\Main\UI\Filter\Options($ReportGrid);
        // $filterData = $filterOption->getFilter([]);
        // echo "<pre>";
        // echo "Getfilter".PHP_EOL;
        // echo $filterData['TASK_DATE_CREATE_from'].PHP_EOL;
        // echo $filterData['TASK_DATE_CREATE_to'].PHP_EOL;
        // var_dump($filterOption->getFilter([]));
        // d($filterData);
        
        // $arFilter = Array();
        // if (isset($filterData['Otdelenie'])) $arFilter["UF_CRM_1613911308229"] = $filterData['Otdelenie'];
        // if (isset($filterData['Rajon'])) $arFilter["UF_CRM_1618837700008"] = $filterData['Rajon'];
        // if (isset($filterData['Name_Pokazatel'])) $arFilter["UF_CRM_1629717377021"] = $filterData['Name_Pokazatel'];
        // if (isset($filterData['LK'])) $arFilter["UF_CRM_1629718584095"] = ($filterData['LK']);
        // print_r($arFilter);
        
        // "UF_CRM_1629717377021", //Наименование рейтинга (столбец M - 12) 

        global $DB; //подключаем базу
        
            /* ---------------------------- Наименование показателя UF_CRM_1629717377021 ---------------------------- */
            $arName_Pokazatel = $DB->Query("SELECT DISTINCT UF_CRM_1629717377021 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629717377021 IS NOT NULL;");
            $Name_Pokazatel_items=[];
            while($row_Name_Pokazatel = $arName_Pokazatel->Fetch()){
                $Name_Pokazatel_items[$row_Name_Pokazatel['UF_CRM_1629717377021']] = $row_Name_Pokazatel['UF_CRM_1629717377021'];
            }
            // d($Name_Pokazatel_items);
        
        $arFilter = Array(
            ["UF_CRM_1629718584095" => '5/5'], //Регистрация в ЛК (5)
            ["UF_CRM_1629719748959" => '5/5'], //Заполнен e-mail (5)
            ["UF_CRM_1629720570337" => '6/6'], //Передача показаний (6)
            ["UF_CRM_1629723731940" => '6/6'], //Передача показаний через ЛК (6)
            ["UF_CRM_1629742063706" => '18/18'], //Полная оплата до 11 числа (18)
            ["UF_CRM_1629809321689" => '18/18'], //Полная оплата до 01 числа (18)
            ["UF_CRM_1629810627314" => '12/12'], //Оплата произведена через ЛК (12)
            ["UF_CRM_1629870870109" => '30/30'], //Установлен признак получать счета на e-mail (30)
        );
        // d($arFilter);
            
        use \Bitrix\Crm;
        $Objects=[];
        foreach ($Name_Pokazatel_items as $Name_Pokazatel){
            $Pokazatel = ["UF_CRM_1629717377021" => $Name_Pokazatel];
            
            foreach ($arFilter as $Pole) {
                $Filter = [$Pokazatel, $Pole];
                // d($Filter);
                // d(
                    $Sball = (int)explode('/', implode($Filter[1]))[0]
                // )
                ;
                
                $Objects[$Name_Pokazatel][key($Pole)] = Crm\CompanyTable::getList(array(
                    "filter" => $Filter,
                    "select" => ["ID"],
                    "order" => [],
                
                    "count_total" => true,
                    'limit' => 1,
                    // 'offset' => $nav->getOffset(),
                    // 'params' => Array("USER_ID" => 1)
                    )
                )->getCount();

                $Objects[$Name_Pokazatel]['All'] += $Objects[$Name_Pokazatel][key($Pole)];
                // $Objects[$Name_Pokazatel]['Ball'] = $Sball;
                $Objects[$Name_Pokazatel]['Ballov'] += $Objects[$Name_Pokazatel][key($Pole)] * $Sball;

                // $nav->setRecordCount($Objects->getCount());
                // echo "<pre>";
                // var_dump($TASK_LIST->fetch());
                // echo "-------------While---------------".PHP_EOL;
                // var_dump($TASK_LIST->getCount());

                // $ROW_ID = 1;
                // while($Object = $Objects->fetch()){
            }
        }
        // d($Objects);
        // d(
            $All_Segment = array_sum(array_column($Objects, 'All'))
        // )
        ;
        // d(
            $All_Ballov = array_sum(array_column($Objects, 'Ballov'))
        // )
        ;

        /* ---------------------------- По всем сегментам --------------------------- */

        $list[] = [
                "depth" => 1000,
                "data" => [
                    'Name_segment' => 'По всем сегментам',
                    'Name_pokazatel' => 'Всего',
                    'Count_clients' => $All_Segment,
                    'Procent_ot_all'=> number_format($All_Segment * 100 / $All_Segment, 2).'%',
                    'Summa_ballov' => $All_Ballov,
                    'Procent_ballov' => number_format($All_Ballov * 100 / $All_Ballov, 2).'%',
                    ]
                ];
                // 'Sredniy_bal' => number_format($All_Ballov / $All_Segment, 2),
                
        /* ----------------------------- Данные сегмента ---------------------------- */

        foreach ($Objects as $Object => $Segment) {
                // d($Object);
                // d($Segment);
                // $Sum_Segment = array_sum($Segment);
                // d($Sum_Segment);

                $list[] = [
                    "depth" => 100,
                    "data" => [
                        'Name_segment' => $Object,
                        'Name_pokazatel' => 'Итого по сегменту '.$Object,
                        'Count_clients' => $Segment['All'],
                        'Procent_ot_all'=> number_format($Segment['All'] * 100 / $All_Segment, 2).'%',
                        'Summa_ballov' => $Segment['Ballov'],
                        'Procent_ballov' => number_format($Segment['Ballov'] * 100 / $All_Ballov, 2).'%',
                        ]
                    ];
                    // 'Sredniy_bal' => number_format($Segment['Ballov'] / $Segment['All'], 2),

        /* ------------------------------- Показатели ------------------------------- */
                foreach ($Segment as $Segment_name => $Count_clients) {

                if (($Segment_name != 'All') && ($Segment_name != 'Ballov')) {

                    switch ($Segment_name) {
                        case 'UF_CRM_1629718584095':
                                $Segment_name = 'Регистрация в ЛК (5)';
                                $Segment_Ball = 5;
                                break;
                        case 'UF_CRM_1629719748959':
                                $Segment_name = 'Заполнен e-mail (5)';
                                $Segment_Ball = 5;
                                break;
                        case 'UF_CRM_1629720570337':
                                $Segment_name = 'Передача показаний (6)';
                                $Segment_Ball = 6;
                                break;
                        case 'UF_CRM_1629723731940':
                                $Segment_name = 'Передача показаний через ЛК (6)';
                                $Segment_Ball = 6;
                                break;
                        case 'UF_CRM_1629742063706':
                                $Segment_name = 'Полная оплата до 11 числа (18)';
                                $Segment_Ball = 18;
                                break;
                        case 'UF_CRM_1629809321689':
                                $Segment_name = 'Полная оплата до 01 числа (18)';
                                $Segment_Ball = 18;
                                break;
                        case 'UF_CRM_1629810627314':
                                $Segment_name = 'Оплата произведена через ЛК (12)';
                                $Segment_Ball = 12;
                                break;
                        case 'UF_CRM_1629870870109':
                            $Segment_name = 'Установлен признак получать счета на e-mail (30)';
                            $Segment_Ball = 30;
                            break;
                            }
                            $list[] = [
                                "depth" => 10,
                                "data" => [
                                    'Name_segment' => $Object,
                                    'Name_pokazatel' => $Segment_name,
                                    'Count_clients' => $Count_clients,
                                    'Procent_ot_all'=> number_format($Count_clients * 100 / $Segment['All'], 2).'%',
                                    'Summa_ballov' => $Count_clients * $Segment_Ball,
                                    'Procent_ballov' => number_format($Count_clients * $Segment_Ball * 100 / $Segment['Ballov'], 2).'%',
                                    ]
                                    /* ------------------- добавление действий в строке списка ------------------ */
                                    // 'Sredniy_bal' => ( number_format($Count_clients * $Segment_Ball / $Count_clients, 0) == 'nan') ? '0' : number_format($Count_clients * $Segment_Ball / $Count_clients, 2),
                                // 'actions' => [
                                    //     [
                                        //         'text'    => 'Просмотр',
                                        //         'default' => true,
                                        //         'onclick' => 'document.location.href="?op=view&id='.$Task_row['ID'].'"'
                                        //     ], [
                                            //         'text'    => 'Удалить',
                                            //         'default' => true,
                                            //         'onclick' => 'if(confirm("Точно?")){document.location.href="?op=delete&id='.$Task_row['ID'].'"}'
                                            //     ]
                                            // ]
                                        ];
                }
                                        // $ROW_ID++;
            }  

        }
        /* ----------------------------- Колонки таблицы ---------------------------- */
        $TABLE_COLUMNS = [
            ['id' => 'Name_segment', 'name' => 'Наименование сегмента', 'default' => true], 
            ['id' => 'Name_pokazatel', 'name' => 'Наименование показателя (макс.балл)', 'default' => true],
            ['id' => 'Count_clients', 'name' => 'Количество клиентов', 'default' => true],
            ['id' => 'Procent_ot_all', 'name' => '% от общего количества клиентов', 'default' => true],
            ['id' => 'Summa_ballov', 'name' => 'Сумма баллов', 'sort' => 'Сумма баллов', 'default' => true],
            ['id' => 'Procent_ballov', 'name' => '% от общего количества баллов', 'default' => true],
        ]; 
        // ['id' => 'Sredniy_bal', 'name' => 'Средний балл по показателю', 'default' => true],
                
        
            // $ui_filter = [
            //     /* -------------------------- Набор полей в фильтре ------------------------- */
            //     ['id' => 'Otdelenie', 'name' => 'Отделение (ОСЭ)', 'type' => 'list', 'items' => $Otdelenie_items, 'params' => ['multiple' => 'Y']],
            //     ['id' => 'Rajon', 'name' => 'Муниципальный район', 'type' => 'list', 'items' => $Rajon_items, 'params' => ['multiple' => 'Y']],
            //     ['id' => 'Name_Pokazatel', 'name' => 'Наименование показателя', 'type' => 'list', 'items' => $Name_Pokazatel_items, 'params' => ['multiple' => 'Y']],
            //     ['id' => 'LK', 'name' => 'Регистрация в ЛК', 'type' => 'list', 'items' => $LK_items, 'params' => ['multiple' => 'Y']],
            // ];
            
                /* -------------------------- Параметры фильтра по-умолчанию ------------------------- */
            // $ui_filter_preset = [
            //     "name" => 'Сегодня',
            //     "default" => 'true', // если true - пресет по умолчанию
            //     "fields" => [
            //         "TASK_DATE_CREATE" => "CURRENT DAY"
            //         ]
            // ];

    ?>
            <!-- <h2>Фильтр</h2> -->
            <div>
                <?
                // $APPLICATION->IncludeComponent('bitrix:main.ui.filter', '', [
                //     \Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([    
                //     'FILTER_ID' => $ReportGrid,
                //     'GRID_ID' => $ReportGrid,
                //     'FILTER' => $ui_filter,
                //     // 'FILTER_PRESETS' => $ui_filter_preset,
                //     'ENABLE_LIVE_SEARCH' => true,
                //     'ENABLE_LABEL' => true
                // ]);
                
                use Bitrix\Main\Application,
                    Bitrix\Main\Web\Uri;
                $request = Application::getInstance()->getContext()->getRequest();
                $redirect = $request->getRequestedPageDirectory();
                
                //кнопка-ссылка Сводный отчёт
                $ReportButton = new \Bitrix\UI\Buttons\Button([
                    "link" => $redirect."index.php",
                    "text" => "Отчёт по рейтингам",
                    "color" => \Bitrix\UI\Buttons\Color::LIGHT_BORDER,
                    "icon" => \Bitrix\UI\Buttons\Icon::BACK,
                ]);
                \Bitrix\UI\Toolbar\Facade\Toolbar::addButton($ReportButton);
                
                //кнопка-ссылка
                $linkButton = new \Bitrix\UI\Buttons\SaveButton([
                    "link" => $redirect."Export_RatingReport.php",
                    "text" => "Экспорт в Excel"
                ]);
                \Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkButton);
                
                
                ?>
            </div>
            <div style="clear: both;"></div>
            
            <!-- <hr> -->
            
            
            <!-- <h2>Таблица</h2> -->
            <style>
                  .main-ui-pagination-pages, .main-ui-pagination-label, .main-ui-pagination-pages-list, .main-ui-pagination-page, .main-ui-pagination-arrows, .main-ui-pagination-arrow {
                        display: inline-flex;
                    }
                    .main-grid-row-head {
                        background-color: #a5adb3b3;
                    }
                    .main-grid-cell-left {
                        text-align: center;
                    }
                    tr.main-grid-row[data-depth="1000"]>.main-grid-cell{
                        background-color: #a5adb370 !important;
                        font-weight: bold;
                    }
                    tr.main-grid-row[data-depth="100"]>.main-grid-cell{
                        background-color: #a5adb31c !important;
                        font-weight: bold;
                    }
                    .main-grid-head-title {
                        font-weight: bold;
                    }
            </style>
    <?php

        $APPLICATION->IncludeComponent(
            'bitrix:main.ui.grid',
            '',
            [
            'GRID_ID' => $ReportGrid, 
            'COLUMNS' => $TABLE_COLUMNS,
            'ROWS' => $list, // Массив данных для таблицы
            
            'SHOW_ROW_CHECKBOXES' => false, 
            // 'NAV_OBJECT' => $nav, 
            // 'AJAX_MODE' => 'Y', 
            // 'AJAX_ID' => \CAjax::getComponentID('bitrix:main.ui.grid', '.default', ''), 
            // 'PAGE_SIZES' => [ 
            //     ['NAME' => "5", 'VALUE' => '5'], 
            //     ['NAME' => '10', 'VALUE' => '10'], 
            //     ['NAME' => '20', 'VALUE' => '20'], 
            //     ['NAME' => '50', 'VALUE' => '50'], 
            //     ['NAME' => '100', 'VALUE' => '100'] 
            // ], 
            'AJAX_OPTION_JUMP'          => 'N', 
            'SHOW_CHECK_ALL_CHECKBOXES' => false, 
            'SHOW_ROW_ACTIONS_MENU'     => false, 
            'SHOW_GRID_SETTINGS_MENU'   => false, 
            // 'SHOW_NAVIGATION_PANEL'     => true, 
            // 'SHOW_PAGINATION'           => true, 
            'SHOW_SELECTED_COUNTER'     => false, 
            'SHOW_TOTAL_COUNTER'        => false,
            "TOTAL_ROWS_COUNT"          => false, 
            // 'SHOW_PAGESIZE'             => true, 
            // 'SHOW_ACTION_PANEL'         => false, 
            // 'ACTION_PANEL'              => [ 
            //     'GROUPS' => [ 
            //         'TYPE' => [ 
            //             'ITEMS' => [ 
            //                 [ 
            //                     'ID'    => 'set-type', 
            //                     'TYPE'  => 'DROPDOWN', 
            //                     'ITEMS' => [ 
            //                         ['VALUE' => '', 'NAME' => '- Выбрать -'], 
            //                         ['VALUE' => 'plus', 'NAME' => 'Поступление'], 
            //                         ['VALUE' => 'minus', 'NAME' => 'Списание'] 
            //                     ] 
            //                 ], 
            //             ], 
            //         ] 
            //     ], 
            // ], 
            'ALLOW_COLUMNS_SORT'        => false, 
            'ALLOW_COLUMNS_RESIZE'      => true, 
            'ALLOW_HORIZONTAL_SCROLL'   => true, 
            'ALLOW_SORT'                => false, 
            'ALLOW_PIN_HEADER'          => false, 
            'AJAX_OPTION_HISTORY'       => 'N',
            // 'OPTIONS_HANDLER_URL'       => '/local/reports/index.php?date_task="10.12.2021 10:10:00"&date_task_finish="10.12.2021 10:15:00"',
            // 'BACKEND_URL'               => '/local/reports/index.php?date_task="10.12.2021 10:10:00"&date_task_finish="10.12.2021 10:15:00"',
            // "NAV_OBJECT"=>$nav,
            // "NAV_PARAMS"=>array(
            //     "SEF_MODE" => "Y"
            // ),
            ]
        );
        // $APPLICATION->IncludeComponent(
        //     "bitrix:main.pagenavigation",
        //     "",
        //     array(
        //         "NAV_OBJECT" => $nav,
        //         "SEF_MODE" => "Y",
        //     ),
        //     false
        // );
?>

<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>