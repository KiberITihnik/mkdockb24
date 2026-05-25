<?php require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Отчёт по ЗНИ 712663");
use Lib\Handler;
$list_id = 'Report_ZNI';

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

            /* ------------------------- Спиcок задач по фильтру ------------------------ */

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
    ));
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
            "OBRASH_ID" => $Obrash_data["ID"],
            "OBRASH_BEGINDATE" => str_replace(' 00:00:00','',$Obrash_data["BEGINDATE"]),
            "OBRASH_ASSIGNED_BY_ID" => $OBRASH_FIO,
            "OBRASH_UF_CRM_1616430648614" => $Obrash_data["UF_CRM_1616430648614"],
            "Company_UF_CRM_1618837700008" => $Company_date["UF_CRM_1618837700008"],
            "OBRASH_UF_CRM_1614588720886" => $Obrash_data["UF_CRM_1614588720886"],
            "OBRASH_UF_CRM_1615483178917" => $Obrash_data["UF_CRM_1615483178917"], // -- код услуги
            "OBRASH_UF_CRM_1614588731051" => $Obrash_data["UF_CRM_1614588731051"],
            "OBRASH_UF_CRM_1614588736293" => $Obrash_data["UF_CRM_1614588736293"],
            "OBRASH_UF_CRM_GROUP_THEME" => $UF_CRM_GROUP_THEME["NAME"],
            "OBRASH_UF_CRM_THEME_OBRASHCHENIYA" => $UF_CRM_THEME_OBRASHCHENIYA["NAME"],
            "OBRASH_COMMENTS" => $Obrash_data["COMMENTS"],
            "TASK_CREATED_DATE" => (string) $TASK["CREATED_DATE"],
            "DepNames" => $DepNames[1]["NAME"].' / '.$DepNames[0]["NAME"],
            "TASK_RESPONSIBLE_ID" => $TASK_RESPONSIBLE_ID,
            "TASK_DEADLINE" => (string)$TASK["DEADLINE"],
            "TASK_CLOSEDDATE" => (string) $TASK["CLOSED_DATE"],
            "OBRASH_STAGE" => $OBRASH_STAGE,
            "Company_UF_CRM_1624979509" => $Company_date["UF_CRM_1624979509"],
            'CLOSE_10' => $daysDiff !== null & $daysDiff <= 10 ? 'Да' : '',
            'CLOSE_30' => $daysDiff !== null & $daysDiff >= 10 && $daysDiff <=30 ? 'Да' : '',
            'CLOSE_MORE_30' => $daysDiff !== null & $daysDiff > 30 ? 'Да' : '',
            'INTERMEDIATE_RESPONSE' => $Obrash_data['UF_CRM_DEAL_AUTOANSWER_STATUS'] ? 'Да' : '',
            'REPEATED_REQUESTS' => $countResult > 0  ? 'Да' : '',
            'UF_RESPONSE_METHOD' => $Obrash_data['UF_RESPONSE_METHOD'],
        ];
    }
}
if(include_once 'xlsxwriter.class.php'){
    $book = 'Отчёт с '.$filterData['TASK_DATE_CREATE_from'].' по '.$filterData['TASK_DATE_CREATE_to'];
    $filename = $book.'.xlsx';
                
    /* ----------------------------- Колонки таблицы ---------------------------- */
    $header = array(
        'Номер обращения потребителя' => 'string',
        'Дата обращения потребителя' => 'string',
        'ФИО регистратора (фронт- офис)' => 'string',
        'Источник поступления обращения (канал связи)' => 'string',
        'Код района' => 'string',
        'Лицевой счёт' => 'string',
        'Код Услуги' => 'string',
        'ФИО' => 'string',
        'Адрес' => 'string',
        'Группа тем' => 'string',
        'Тема обращения' => 'string',
        'Комментарий' => 'string',
        'Дата постановки задачи в Бэкофис' => 'string',
        'Сектор/группа (маршрут)' => 'string',
        'ФИО ответственного (Бэк-офис)' => 'string',
        'Плановый срок ответа (дата)' => 'string',
        'Фактический срок ответа (дата)' => 'string',
        'Статус обращения (в работе/закрытые)' => 'string',
        'ЕЛС (единый лицевой счет)' => 'string',
        'Закрыто в периоде 0-10 дней' => 'string',
        'Закрыто в периоде 10-30 дней' => 'string',
        'Закрыто в периоде более 30 дней' => 'string',
        'Промежуточный ответ' => 'string',
        'Повторные обращения по одной теме за последние 3 месяца' => 'string',
        'Способ ответа' => 'string',
    );
            
    $writer = new XLSXWriter();
    $writer->setAuthor('УЭС'); //Автор документа
    $writer->writeSheetHeader($book, $header, $col_options = ['widths'=>[12,12,35,20,10,12,10,35,40,15,35,100,20,50,30,20,20,20,15,15,15,15,15,15,40]]);
    foreach ($list as $row) {
        $writer->writeSheetRow($book, $row);
    }
    $writer->writeToFile($filename);

    $content = file_get_contents($filename);
    header('Content-disposition: attachment; filename="'.XLSXWriter::sanitize_filename($filename).'"');
    header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");

    ob_end_clean();
    ob_start();
    echo $content;
    ob_end_flush();
    exit();
}?>