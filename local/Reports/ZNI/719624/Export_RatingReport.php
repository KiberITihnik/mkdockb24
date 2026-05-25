<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");

// $APPLICATION->SetTitle("Сводный отчёт по ЗНИ 712663");

$list_id = 'Report_ZNI';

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
    // "depth" => 1000,
    // "data" => [
        'Name_segment' => 'По всем сегментам',
        'Name_pokazatel' => 'Всего',
        'Count_clients' => $All_Segment,
        'Procent_ot_all'=> number_format($All_Segment * 100 / $All_Segment, 2).'%',
        'Summa_ballov' => $All_Ballov,
        'Procent_ballov' => number_format($All_Ballov * 100 / $All_Ballov, 2).'%',
        // 'Sredniy_bal' => number_format($All_Ballov / $All_Segment, 2),
    // ]
];

/* ----------------------------- Данные сегмента ---------------------------- */

foreach ($Objects as $Object => $Segment) {
    // d($Object);
    // d($Segment);
    // $Sum_Segment = array_sum($Segment);
    // d($Sum_Segment);

    $list[] = [
        // "depth" => 100,
        // "data" => [
            'Name_segment' => $Object,
            'Name_pokazatel' => 'Итого по сегменту '.$Object,
            'Count_clients' => $Segment['All'],
            'Procent_ot_all'=> number_format($Segment['All'] * 100 / $All_Segment, 2).'%',
            'Summa_ballov' => $Segment['Ballov'],
            'Procent_ballov' => number_format($Segment['Ballov'] * 100 / $All_Ballov, 2).'%',
            // 'Sredniy_bal' => number_format($Segment['Ballov'] / $Segment['All'], 2),
        // ]
    ];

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
                    // "depth" => 10,
                    // "data" => [
                        'Name_segment' => $Object,
                        'Name_pokazatel' => $Segment_name,
                        'Count_clients' => $Count_clients,
                        'Procent_ot_all'=> number_format($Count_clients * 100 / $Segment['All'], 2).'%',
                        'Summa_ballov' => $Count_clients * $Segment_Ball,
                        'Procent_ballov' => number_format($Count_clients * $Segment_Ball * 100 / $Segment['Ballov'], 2).'%',
                        // 'Sredniy_bal' => ( number_format($Count_clients * $Segment_Ball / $Count_clients, 0) == 'nan') ? '0' : number_format($Count_clients * $Segment_Ball / $Count_clients, 2),
                        // ]
                ];
    }
}  

}
/* ----------------------------- Колонки таблицы ---------------------------- */

    
            
            // var_dump($list);
            
            // global $APPLICATION;
            
            if(include_once 'xlsxwriter.class.php'){
                $today=
                // new \Bitrix\Main\Type\Date(
                    date('d.m.Y H-i-s')
                    // )
                    ;
                
                $book = 'Сводный отчёт о рейтингах клиентов физических лиц ('.$today.')'; //Название книги в файле
                
                $filename = $book.'.xlsx'; //Имя сформированного файла
                
            /* ----------------------------- Колонки таблицы ---------------------------- */
            $header = array(
                    'Наименование сегмента' => 'string', 
                    'Наименование показателя (макс.балл)' => 'string',
                    'Количество клиентов' => 'string',
                    '% от общего количества клиентов' => 'string',
                    'Сумма баллов' => 'string',
                    '% от общего количества баллов' => 'string',
                    // 'Средний балл по показателю' => 'string',
            ); 
            $writer = new XLSXWriter();
            $writer->setAuthor('УЭС'); //Автор документа
            
            
            $writer->writeSheetHeader(
                $book, $header,    //Установка шапки для указанной книги в документе
                $col_options = ['widths'=>[30,45,30,30,20,30,30],    // ширина столбцов
                'height' => 33,
                'font-size' => 9,
                'font-style' => 'bold',
                'halign' => 'center',
                'valign' => 'center',
                ] 
                );
            //Добавление строки из ранее сформированного массива
            foreach ($list as $row) {
                $writer->writeSheetRow(
                    $book,
                    $row,
                    [ // 'height' => 33, 'font-size' => 10, 'font-style' => 'bold',
                    'halign' => 'center', 'valign' => 'center', 'wrap_text' => true]
                );
            }
            //Запись файла в поток вывода
            // $writer->writeToStdOut();
            
            $writer->writeToFile($filename);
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