<?
// set_time_limit(1800);
// ini_set('max_execution_time', '0');
// ini_set('max_input_time', '0');
// ini_set('memory_limit', '-1');
// define("NO_KEEP_STATISTIC", true);
// define("NO_AGENT_CHECK", true);
// define("NO_AGENT_STATISTIC", true);

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
use Bitrix\Main\Diag\Debug;

Debug::startTimeLabel("start");


$APPLICATION->SetTitle("Сводный отчёт по ЗНИ 712663");


$list_id = 'Report_ZNI';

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
        // d($arFilter);
        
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
                // "count_total" => true,
                // 'limit' => $nav->getLimit(),
                // 'offset' => $nav->getOffset(),
                    // 'params' => Array("USER_ID" => 1)
                    )
                );

                // echo "<pre>";
                // var_dump($TASK_LIST->fetch());
                // echo "-------------While---------------".PHP_EOL;
                // var_dump($TASK_LIST->getCount());
                
                // $ROW_ID = 1;
                // d($Objects);
                // Debug::endTimeLabel("start");
                // Debug::startTimeLabel("fetch");
                // $Object = $Objects->fetch();
                
                global $APPLICATION;
                
                    if(include_once 'xlsxwriter.class.php'){
                    
                            $today=
                // new \Bitrix\Main\Type\Date(
                    date('d.m.Y H:i:s')
                    // )
                    ;
                                
                $book = 'Данные о рейтингах клиентов физических лиц ('.$today.')'; //Название книги в файле
                
                $filename = $book.'.xlsx'; //Имя сформированного файла
                $Sheet_name = 'Rating report';
                
                /* ----------------------------- Колонки таблицы ---------------------------- */
                $header = array(
                    'Лицевой счет клиента' => 'string', 
                    'Отделение' => 'string',
                    'Код района' => 'string',
                    'Муниципальный район' => 'string',
                    'Город' => 'string',
                    'Наименование сегмента' => 'string',
                    'Регистрация в ЛК' => 'string',
                    'Подтвержденный e-mail' => 'string',
                    'Наличие переданных показаний по 25 число' => 'string',
                    'Наличие переданных показаний через ЛК' => 'string',
                    'Полная оплата по 10 число' => 'string',
                    'Полный аванс до конца расчетного месяца' => 'string',
                    'Полная оплата по 10 число через ЛК' => 'string',
                    'Отказ от бумажной квитанции' => 'string',
                ); 
                
                $writer = new XLSXWriter();
                $writer->setAuthor('УЭС'); //Автор документа
                
                
                //Добавление строки из ранее сформированного массива
                $row_num = 0;
                $Sheet_num = 0;
                while($Object = $Objects->fetch()){
                    // d($Object);
                    if ($row_num == 0 || $row_num % 1000000 == 0){
                        
                        if ($row_num !== 0 && $row_num % 1000000 == 0){
                            $Sheet_name = 'Rating report';
                            $Sheet_name = $Sheet_name.'('.$Sheet_num++.')';
                        }
                            $writer->writeSheetHeader(
                            $Sheet_name, $header,    //Установка шапки для указанной книги в документе
                            $col_options = ['widths'=>[20,23,12,21,12,22,22,22,40,40,24,40,34,26],    // ширина столбцов
                            //'suppress_row'=>true // убирает заголовки 
                            'height' => 33,
                            'font-size' => 9,
                            'font-style' => 'bold',
                            'halign' => 'center',
                            'valign' => 'center',
                            //  'wrap_text' => true
                            ] 
                        );
                    }
                    /* ----------------- Разбираем полученный массив по столбцам ---------------- */
                        
                            $row = [
                                    /* --------------------- наполняем данными строки списка -------------------- */
                                    // "data" => [
                                    'Company_LS' => $Object["UF_CRM_1624979509"],
                                    'Company_Otdelenie' => $Object["UF_CRM_1613911308229"],
                                    'Company_Code_Rajon' => $Object["UF_CRM_1618837700008"],
                                    'Company_Municipal_Rajon' => $Object["UF_CRM_1613911957469"],
                                    'Company_Gorod' => '',  //Город $Object[""]
                                    'Company_Name_Segment' => $Object["UF_CRM_1629717377021"],
                                    'Company_Registr_v_LK' => $Object["UF_CRM_1629718584095"],
                                    'Company_Podtvergdenie_Email' => $Object["UF_CRM_1629719748959"],
                                    'Company_Pokazaniya_25' => $Object["UF_CRM_1629720570337"],
                                    'Company_Pokazaniya_v_LK' => $Object["UF_CRM_1629723731940"],
                                    'Company_Polnaya_Oplata_10' => $Object["UF_CRM_1629742063706"],
                                    'Company_Polniy_Avans' => $Object["UF_CRM_1629809321689"],
                                    'Company_Polnaya_Oplata_10_v_LK' => $Object["UF_CRM_1629810627314"],
                                    'Company_Bez_Bumag' => $Object["UF_CRM_1629870870109"],
                                // ]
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
                        // } 
                        // foreach ($list as $row) {
                    // d($row);
                    $writer->writeSheetRow(
                        $Sheet_name,
                        $row,
                        // $row_options = ['wrap_text'=>true]  // перенос строки
                        [
                            // 'height' => 33, 'font-size' => 10, 'font-style' => 'bold',
                            'halign' => 'center', 'valign' => 'center', 'wrap_text' => true]
                        );
                        $row = [];
                        $row_num++;
                    }
                    $writer->writeToFile($filename);
                            // }
                            // Debug::endTimeLabel("fetch");
                            // d(Debug::getTimeLabels());
                // d($list);
                
                //Запись файла в поток вывода
                // $writer->writeToStdOut();
                // $nav->setRecordCount($Objects->getCount());
                
                // exit(0);
                
                            //  Формируем заголовки отправляемые в браузер (Что бы пользователю был предложен диалог сохранения файла)
                     
                            // Header("Content-Type: application/force-download");
                            // Header("Content-Type: application/octet-stream");
                            // Header("Content-Type: application/download");

                $content = file_get_contents($filename);

                header('Content-disposition: attachment; filename="'.XLSXWriter::sanitize_filename($filename).'"');
    
                header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
            
                            // header('Content-Transfer-Encoding: binary');
                        
                            // header('Cache-Control: must-revalidate');
                        
                            // header('Pragma: public');
                            
                ob_end_clean();
                ob_start();
                echo $content;
                ob_end_flush();
                exit();

        }
            // require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");
?>