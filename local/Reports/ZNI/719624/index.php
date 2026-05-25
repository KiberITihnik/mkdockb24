 /**
 * @author [Danis Zaripov]
 * @email [zaripov.dan74@gmail.com]
 * @create date 2022-11-30 17:06:55
 */
<?



require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

$APPLICATION->SetTitle("Отчёт по ЗНИ 719624");

// use \Bitrix\Main\UserTable;
use \Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\UI\PageNavigation;
$list_id = 'Report_ZNI';

    /* ----------------------------- Таблица -- Grid ---------------------------- */
        $grid_options = new Bitrix\Main\Grid\Options($list_id);

        /* -------------------------- параметры сортировки -------------------------- */
        $sort = $grid_options->GetSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
        
        /* ------------------------- постраничная навигация ------------------------- */
        $nav_params = $grid_options->GetNavParams();

        $nav = new Bitrix\Main\UI\PageNavigation($list_id);
        $nav->allowAllRecords(true)
            ->setPageSize($nav_params['nPageSize'])
            ->initFromUri();
            
        // if ($nav->allRecordsShown()) {
        //     $nav_params = false;
        // } else {
        //     $nav_params['iNumPage'] = $nav->getCurrentPage();
        // }

        /* -------------------------- параметры фильтрации -------------------------- */
        $filterOption = new Bitrix\Main\UI\Filter\Options($list_id);
        $filterData = $filterOption->getFilter([]);
        // echo "<pre>";
        // echo "Getfilter".PHP_EOL;
        // echo $filterData['TASK_DATE_CREATE_from'].PHP_EOL;
        // echo $filterData['TASK_DATE_CREATE_to'].PHP_EOL;
        // var_dump($filterOption->getFilter([]));
        // d($filterData);
        
        $arFilter = Array();
        if (isset($filterData['Otdelenie'])) $arFilter["UF_CRM_1613911308229"] = $filterData['Otdelenie'];
        if (isset($filterData['Rajon'])) $arFilter["UF_CRM_1618837700008"] = $filterData['Rajon'];
        if (isset($filterData['Name_Pokazatel'])) $arFilter["UF_CRM_1629717377021"] = $filterData['Name_Pokazatel'];
        if (isset($filterData['LK'])) $arFilter["UF_CRM_1629718584095"] = ($filterData['LK']);
        // print_r($arFilter);

    use \Bitrix\Crm;

    $Objects = Crm\CompanyTable::getList(array(
                "filter" => $arFilter,
                "select" => Array(
                    // "*"
                    // "ID","TITLE",
                    "UF_CRM_1624979509",    //ЕЛС
                    "UF_CRM_1613911308229", //Отделение
                    "UF_CRM_1618837700008", //код района
                    "UF_CRM_1613911957469", //Район/участок
                                            //Город
                    "UF_CRM_1629717377021", //Наименование рейтинга (столбец M - 12) 
                    "UF_CRM_1629718584095", //Регистрация в ЛК, балл (столбец Е - 4)
                    "UF_CRM_1629719748959", //Подтвержденный e-mail, балл (столбец F - 5) 						
                	"UF_CRM_1629720570337", //Наличие переданных показаний по 25 число 23:59:59, балл (столбец G - 6) 					
		            "UF_CRM_1629723731940", //Наличие переданных показаний через ЛК, балл (столбец H - 7) 				
			        "UF_CRM_1629742063706", //Полная оплата по 10 число 23:59:59, балл (столбец I - 8) 			
				    "UF_CRM_1629809321689", //Полный аванс до конца расчетного месяца, балл (столбец J - 9) 		
					"UF_CRM_1629810627314", //Полная оплата по 10 число 23:59:59 через ЛК, балл (столбец K - 10) 	
					"UF_CRM_1629870870109", //Отказ от бумажной квитанции, балл (столбец L - 11) 	
                    
                ),
                "order" => Array
                (
                    "UF_CRM_1624979509"=>"DESC"
            ),
                "count_total" => true,
                'limit' => $nav->getLimit(),
                'offset' => $nav->getOffset(),
                // 'params' => Array("USER_ID" => 1)
                )
            );

            $nav->setRecordCount($Objects->getCount());
            // echo "<pre>";
            // var_dump($TASK_LIST->fetch());
            // echo "-------------While---------------".PHP_EOL;
            // var_dump($TASK_LIST->getCount());

            // $ROW_ID = 1;
            while($Object = $Objects->fetch()){
                // d($Object);
                
                    /* ----------------- Разбираем полученный массив по столбцам ---------------- */
                    //TODO   здесь надо обработать данные всех запросов или собрать один массив до этого, чтобы тут по элементам идти
                    
                            $list[] = [
                                /* --------------------- наполняем данными строки списка -------------------- */
                                "data" => [
                                    'Company_LS' => $Object["UF_CRM_1624979509"],
                                    'Company_Otdelenie' => $Object["UF_CRM_1613911308229"],
                                    'Company_Code_Rajon' => $Object["UF_CRM_1618837700008"],
                                    'Company_Municipal_Rajon' => $Object["UF_CRM_1613911957469"],
                                    // 'Company_Gorod' => $Object[""],  //Город
                                    'Company_Name_Segment' => $Object["UF_CRM_1629717377021"],
                                    'Company_Registr_v_LK' => $Object["UF_CRM_1629718584095"],
                                    'Company_Podtvergdenie_Email' => $Object["UF_CRM_1629719748959"],
                                    'Company_Pokazaniya_25' => $Object["UF_CRM_1629720570337"],
                                    'Company_Pokazaniya_v_LK' => $Object["UF_CRM_1629723731940"],
                                    'Company_Polnaya_Oplata_10' => $Object["UF_CRM_1629742063706"],
                                    'Company_Polniy_Avans' => $Object["UF_CRM_1629809321689"],
                                    'Company_Polnaya_Oplata_10_v_LK' => $Object["UF_CRM_1629810627314"],
                                    'Company_Bez_Bumag' => $Object["UF_CRM_1629870870109"],
                                ]
                                /* ------------------- добавление действий в строке списка ------------------ */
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
                        // $ROW_ID++;
        }  

        // }
        /* ---------------- формируем массивы items для полей фильтра --------------- */
        global $DB; //подключаем базу
        
        /* -------------------------------- Отделение ------------------------------- */
        $arOtdelenie = $DB->Query("SELECT DISTINCT UF_CRM_1613911308229 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1613911308229 LIKE '%ОСЭ%';");
        $Otdelenie_items=[];
            while($row_otd = $arOtdelenie->Fetch()){
                $Otdelenie_items[$row_otd['UF_CRM_1613911308229']] = $row_otd['UF_CRM_1613911308229'];
            }
            // echo '<pre>'; print_r($Otdelenie_items); echo '</pre>';  
            /* ---------------------------------- район --------------------------------- */
            $arRajon = $DB->Query("SELECT DISTINCT UF_CRM_1618837700008, UF_CRM_1613911957469 FROM `b_uts_crm_company` WHERE UF_CRM_1618837700008 IS NOT NULL AND UF_CRM_1618837700008 <> '' AND UF_CRM_1618837700008 REGEXP '[0-9][0-9]' ORDER BY UF_CRM_1618837700008 ASC;");
            $Rajon_items=[];
            while($row_rajon = $arRajon->Fetch()){
                $Rajon_items[$row_rajon['UF_CRM_1618837700008']] = "[".$row_rajon['UF_CRM_1618837700008']."] ".$row_rajon['UF_CRM_1613911957469'];
            }
            /* ---------------------------- Наименование показателя UF_CRM_1629717377021 ---------------------------- */
            $arName_Pokazatel = $DB->Query("SELECT DISTINCT UF_CRM_1629717377021 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629717377021 IS NOT NULL;");
            $Name_Pokazatel_items=[];
            while($row_Name_Pokazatel = $arName_Pokazatel->Fetch()){
                $Name_Pokazatel_items[$row_Name_Pokazatel['UF_CRM_1629717377021']] = $row_Name_Pokazatel['UF_CRM_1629717377021'];
            }
            // echo '<pre>'; print_r($Name_Pokazatel_items); echo '</pre>';  
        /* ---------------------------- Регистрация в ЛК UF_CRM_1629718584095 ---------------------------- */
        $arLK = $DB->Query("SELECT DISTINCT UF_CRM_1629718584095 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629718584095 IS NOT NULL;");
        $LK_items=[];
            while($row_LK = $arLK->Fetch()){
                    $LK_items[$row_LK['UF_CRM_1629718584095']] = $row_LK['UF_CRM_1629718584095'];
            }
        /* -------------------------- Подтвержденный e-mail ------------------------- */
        // $arPodtvergdenie_Email = $DB->Query("SELECT DISTINCT UF_CRM_1629719748959 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629719748959 IS NOT NULL;");
        // $Podtvergdenie_Email_items=[];
        //     while($row_Podtvergdenie_Email = $arPodtvergdenie_Email->Fetch()){
        //             $Podtvergdenie_Email_items[$row_Podtvergdenie_Email['UF_CRM_1629719748959']] = $row_Podtvergdenie_Email['UF_CRM_1629719748959'];
        //     }
        /* ------------ Наличие переданных показаний по 25 число 23:59:59 ----------- */
        // $arPokazaniya_25 = $DB->Query("SELECT DISTINCT UF_CRM_1629720570337 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629720570337 IS NOT NULL;");
        // $Pokazaniya_25_items=[];
        //     while($row_Pokazaniya_25 = $arPokazaniya_25->Fetch()){
        //             $Pokazaniya_25_items[$row_Pokazaniya_25['UF_CRM_1629720570337']] = $row_Pokazaniya_25['UF_CRM_1629720570337'];
        //     }
        /* ------- Наличие переданных показаний через ЛК UF_CRM_1629723731940 ------- */
        // $arPokazaniya_v_LK = $DB->Query("SELECT DISTINCT UF_CRM_1629723731940 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629723731940 IS NOT NULL;");
        // $Pokazaniya_v_LK_items=[];
        //     while($row_Pokazaniya_v_LK = $arPokazaniya_v_LK->Fetch()){
        //             $Pokazaniya_v_LK_items[$row_Pokazaniya_v_LK['UF_CRM_1629723731940']] = $row_Pokazaniya_v_LK['UF_CRM_1629723731940'];
        //     }
        /* --------- Полная оплата по 10 число 23:59:59 UF_CRM_1629742063706 -------- */
        // $arPolnaya_Oplata_10 = $DB->Query("SELECT DISTINCT UF_CRM_1629742063706 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629742063706 IS NOT NULL;");
        // $Polnaya_Oplata_10_items=[];
        //     while($row_Polnaya_Oplata_10 = $arPolnaya_Oplata_10->Fetch()){
        //             $Polnaya_Oplata_10_items[$row_Polnaya_Oplata_10['UF_CRM_1629742063706']] = $row_Polnaya_Oplata_10['UF_CRM_1629742063706'];
        //     }
        /* ----------------- Полный аванс до конца расчетного месяца ---------------- */
        // $arPolniy_Avans = $DB->Query("SELECT DISTINCT UF_CRM_1629742063706 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629742063706 IS NOT NULL;");
        // $Polniy_Avans_items=[];
        //     while($row_Polniy_Avans = $arPolniy_Avans->Fetch()){
        //             $Polniy_Avans_items[$row_Polniy_Avans['UF_CRM_1629742063706']] = $row_Polniy_Avans['UF_CRM_1629742063706'];
        //     }
        /* ---- Полная оплата по 10 число 23:59:59 через ЛК UF_CRM_1629810627314 ---- */
        // $arPolnaya_Oplata_10_v_LK = $DB->Query("SELECT DISTINCT UF_CRM_1629810627314 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629810627314 IS NOT NULL;");
        // $Polnaya_Oplata_10_v_LK_items=[];
        //     while($row_Polnaya_Oplata_10_v_LK = $arPolnaya_Oplata_10_v_LK->Fetch()){
        //             $Polnaya_Oplata_10_v_LK_items[$row_Polnaya_Oplata_10_v_LK['UF_CRM_1629810627314']] = $row_Polnaya_Oplata_10_v_LK['UF_CRM_1629810627314'];
        //     }
        /* ------------ Отказ от бумажной квитанции UF_CRM_1629870870109 ------------ */
        // $arBez_Bumag = $DB->Query("SELECT DISTINCT UF_CRM_1629870870109 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629870870109 IS NOT NULL;");
        // $Bez_Bumag_items=[];
        //     while($row_Bez_Bumag = $arBez_Bumag->Fetch()){
        //             $Bez_Bumag_items[$row_Bez_Bumag['UF_CRM_1629870870109']] = $row_Bez_Bumag['UF_CRM_1629870870109'];
        //     }
                
        
            $ui_filter = [
                /* -------------------------- Набор полей в фильтре ------------------------- */
                ['id' => 'Otdelenie', 'name' => 'Отделение (ОСЭ)', 'type' => 'list', 'items' => $Otdelenie_items, 'params' => ['multiple' => 'Y']],
                ['id' => 'Rajon', 'name' => 'Муниципальный район', 'type' => 'list', 'items' => $Rajon_items, 'params' => ['multiple' => 'Y']],
                ['id' => 'Name_Pokazatel', 'name' => 'Наименование показателя', 'type' => 'list', 'items' => $Name_Pokazatel_items, 'params' => ['multiple' => 'Y']],
                ['id' => 'LK', 'name' => 'Регистрация в ЛК', 'type' => 'list', 'items' => $LK_items, 'params' => ['multiple' => 'Y']],
            ];
            
                /* -------------------------- Параметры фильтра по-умолчанию ------------------------- */
            // $ui_filter_preset = [
            //     "name" => 'Сегодня',
            //     "default" => 'true', // если true - пресет по умолчанию
            //     "fields" => [
            //         "TASK_DATE_CREATE" => "CURRENT DAY"
            //         ]
            // ];

            /* ----------------------------- Колонки таблицы ---------------------------- */
            $TABLE_COLUMNS = [
                // ['id' => 'ID', 'name' => 'ID', 'sort' => 'ID', 'default' => true], 
                // ['id' => 'NAME', 'name' => 'NAME', 'sort' => 'NAME', 'default' => true], 
                
                ['id' => 'Company_LS', 'name' => 'Лицевой счет клиента', 'sort' => 'Company_LS', 'default' => true], 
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
            <!-- <h2>Фильтр</h2> -->
            <div>
                <?
                // $APPLICATION->IncludeComponent('bitrix:main.ui.filter', '', [
                    \Bitrix\UI\Toolbar\Facade\Toolbar::addFilter([    
                    'FILTER_ID' => $list_id,
                    'GRID_ID' => $list_id,
                    'FILTER' => $ui_filter,
                    // 'FILTER_PRESETS' => $ui_filter_preset,
                    'ENABLE_LIVE_SEARCH' => true,
                    'ENABLE_LABEL' => true
                ]);

                use Bitrix\Main\Application,
                    Bitrix\Main\Web\Uri;
                $request = Application::getInstance()->getContext()->getRequest();
                $redirect = $request->getRequestedPageDirectory();

                //кнопка-ссылка Сводный отчёт
                $ReportButton = new \Bitrix\UI\Buttons\Button([
                    "link" => $redirect."RatingReport.php",
                    "text" => "Сводный отчёт",
                    "color" => \Bitrix\UI\Buttons\Color::LIGHT_BORDER,
                    "icon" => \Bitrix\UI\Buttons\Icon::BACK,
                ]);
                \Bitrix\UI\Toolbar\Facade\Toolbar::addButton($ReportButton);
                
                //кнопка-ссылка
                $linkButton = new \Bitrix\UI\Buttons\SaveButton([
                    "link" => $redirect."Export_EXCEL.php",
                    "text" => "Сохранить в Excel"
                ]);
                \Bitrix\UI\Toolbar\Facade\Toolbar::addButton($linkButton);
                // d($linkButton);
                
                ?>
            </div>
            <div style="clear: both;"></div>
            
            <!-- <hr> -->
            
            
            <!-- <h2>Таблица</h2> -->
            <style>
                  .main-ui-pagination-pages, .main-ui-pagination-label, .main-ui-pagination-pages-list, .main-ui-pagination-page, .main-ui-pagination-arrows, .main-ui-pagination-arrow {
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
            "TOTAL_ROWS_COUNT"          => $nav->getRecordCount(), 
            'SHOW_PAGESIZE'             => true, 
            'SHOW_ACTION_PANEL'         => false, 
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
            'ALLOW_PIN_HEADER'          => true, 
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