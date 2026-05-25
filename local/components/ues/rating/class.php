<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) {die();}

use Bitrix\Iblock\Component\Tools;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Loader;
use Bitrix\Crm;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Error;
use Lib\XLSXWriter;

class RatingComponent extends \CBitrixComponent  implements Controllerable
{
    /**
     * Список переменных, которых также нужно получить из $_REQUEST параметров, но их нет в url-маске
     * К примеру мы указали маску /catalog/#EXPORT_RATING#/ и в $arComponentVariables указали "SECTION",
     * то при парсинге урл /catalog/section-code/?SECTION=123 в $arVariables будет EXPORT_RATING и SECTION, несмотря на то, что SECTION в маске нет.
     * @var array|string[]
     */
    protected array $arComponentVariables = [
        "SECTION",
    ];
    public function executeComponent()
    {
        Loader::includeModule('iblock');

        if ($this->arParams["SEF_MODE"] === "Y") {
            $componentPage = $this->sefMode();
        } else {
            $componentPage = $this->noSefMode();
        }

        //Отдать 404 статус если не найден шаблон
        if (!$componentPage) {
            Tools::process404(
                $this->arParams["MESSAGE_404"],
                ($this->arParams["SET_STATUS_404"] === "Y"),
                ($this->arParams["SET_STATUS_404"] === "Y"),
                ($this->arParams["SHOW_404"] === "Y"),
                $this->arParams["FILE_404"]
            );
        }

        $this->IncludeComponentTemplate($componentPage);
    }
    protected function sefMode()
    {
        //Значение алиасов по умолчанию.
        $arDefaultVariableAliases404 = [];

        /**
         * Значение масок для шаблонов по умолчанию. - маски без корневого раздела,
         * который указывается в $arParams["SEF_FOLDER"]
         */
        $arDefaultUrlTemplates404 = [
            "export_rating" => "#RATING_REPORT_EXPORT#/",
            "export_rating_summary" => "#RATING_REPORT_EXPORT#/#RATING_REPORT_SUMMARY#/",
        ];

        //В этот массив будут заполнены переменные, которые будут найдены по маске шаблонов url
        $arVariables = [];

        $engine = new CComponentEngine($this);
        //Нужно добавлять для парсинга EXPORT_RATING_PATH и SMART_FILTER_PATH (жадные шаблоны)
        $engine->addGreedyPart("#EXPORT_RATING_PATH#");
        $engine->addGreedyPart("#SMART_FILTER_PATH#");
        $engine->setResolveCallback(["CIBlockFindTools", "resolveComponentEngine"]);

        //Объединение дефолтных параметров масок шаблонов и алиасов. Параметры из настроек заменяют дефолтные.
        $arUrlTemplates = CComponentEngine::makeComponentUrlTemplates($arDefaultUrlTemplates404, $this->arParams["SEF_URL_TEMPLATES"]);
        $arVariableAliases = CComponentEngine::makeComponentVariableAliases($arDefaultVariableAliases404, $this->arParams["VARIABLE_ALIASES"]);

        //Поиск шаблона
        $componentPage = $engine->guessComponentPath(
            $this->arParams["SEF_FOLDER"],
            $arUrlTemplates,
            $arVariables
        );

        //Проброс значений переменных из алиасов.
        CComponentEngine::initComponentVariables($componentPage, $this->arComponentVariables, $arVariableAliases, $arVariables);
        $this->arResult = [
            "VARIABLES" => $arVariables,
            "ALIASES" => $arVariableAliases
        ];

        return $componentPage;
    }
    protected function noSefMode()
    {
        $componentPage = "";
        $arVariables = [];
        $arDefaultVariableAliases = [];

        //Объединение дефолтных алиасов. Параметры из настроек заменяют дефолтные.
        $arVariableAliases = CComponentEngine::makeComponentVariableAliases($arDefaultVariableAliases, $this->arParams["VARIABLE_ALIASES"]);
        //Получаем значения переменных в $arVariables
        CComponentEngine::initComponentVariables(false, $this->arComponentVariables, $arVariableAliases, $arVariables);

        //По найденным параметрам $arVariables определяем тип страницы
        if ((isset($arVariables["ELEMENT_ID"]) && intval($arVariables["ELEMENT_ID"]) > 0)
            || (isset($arVariables["EXPORT_RATING_SUMMARY"]) && $arVariables["EXPORT_RATING_SUMMARY"] <> '')
        ) {
            $componentPage = "export_rating_summary";
        } elseif ((isset($arVariables["SECTION_ID"]) && intval($arVariables["SECTION_ID"]) > 0)
            || (isset($arVariables["EXPORT_RATING"]) && $arVariables["EXPORT_RATING"] <> '')
        ) {
            $componentPage = "export_rating";
        }

        $this->arResult = [
            "VARIABLES" => $arVariables,
            "ALIASES" => $arVariableAliases
        ];

        return $componentPage;
    }
    public function configureActions(): array
    {
        return [
            'generateExcelRating' => [
                'prefilters' => [],
            ],
            'generateExcelRatingSummary' => [
                'prefilters' => [],
            ],
        ];
    }
    /**
     * Возвращает ошибку в формате AjaxJson.
     *
     * @param Error $error Ошибка
     * @return AjaxJson
     */
    public function returnError(Error $error) : AjaxJson {
        $this->errorCollection->setError($error);
        return AjaxJson::createError($this->errorCollection);
    }
    public function generateExcelRatingSummaryAction()
    {
        Bitrix\Main\Loader::includeModule('crm');
        $listId = 'Report_ZNI';

        /* -------------------------- параметры фильтрации -------------------------- */
        $filterOption = new Bitrix\Main\UI\Filter\Options($listId);
        $filterData = $filterOption->getFilter([]);

        $arFilter = [];
        $arFilter = ['UF_CRM_1614705167584' => '120'];
        if (isset($filterData['Otdelenie'])) $arFilter["UF_CRM_1613911308229"] = $filterData['Otdelenie'];
        if (isset($filterData['Rajon'])) $arFilter["UF_CRM_1618837700008"] = $filterData['Rajon'];
        if (isset($filterData['Name_Pokazatel'])) $arFilter["UF_CRM_1629717377021"] = $filterData['Name_Pokazatel'];
        if (isset($filterData['LK'])) $arFilter["UF_CRM_1629718584095"] = ($filterData['LK']);

        $objects = Crm\CompanyTable::getList(array(
            "filter" => $arFilter,
            "select" => array(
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
            "order" => array(
                "UF_CRM_1624979509" => "DESC"
            ),
        ));

        $today = date('d.m.Y H:i:s');
        $book ='Данные о рейтингах клиентов физических лиц' . $today . '.xlsx'; //Название книги в файле
        $file = '/home/bitrix/www/upload/excelRatingReport/' . $book ; //Имя сформированного файла
        $filename = $_SERVER['HTTP_ORIGIN'] .'/upload/excelRatingReport/' . $book ; //Имя сформированного файла

        if (include_once $_SERVER['DOCUMENT_ROOT'] . '/local/lib/xlsxwriter.php') {

            $sheetName = 'Rating report';

            if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelRatingReport/'))
                mkdir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelRatingReport/',0755);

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
            $rowNum = 0;
            $sheetNum = 0;
            while ($object = $objects->fetch()) {
                if ($rowNum == 0 || $rowNum % 1000000 == 0) {

                    if ($rowNum !== 0 && $rowNum % 1000000 == 0) {
                        $sheetName = 'Rating report';
                        $sheetName = $sheetName . '(' . $sheetNum++ . ')';
                    }
                    $writer->writeSheetHeader(
                        $sheetName, $header,    //Установка шапки для указанной книги в документе
                        $col_options = ['widths' => [20, 23, 12, 21, 12, 22, 22, 22, 40, 40, 24, 40, 34, 26],    // ширина столбцов
                            'height' => 33,
                            'font-size' => 9,
                            'font-style' => 'bold',
                            'halign' => 'center',
                            'valign' => 'center',
                        ]
                    );
                }
                /* ----------------- Разбираем полученный массив по столбцам ---------------- */
                $row = [
                    /* --------------------- наполняем данными строки списка -------------------- */
                    'Company_LS' => $object["UF_CRM_1624979509"],
                    'Company_Otdelenie' => $object["UF_CRM_1613911308229"],
                    'Company_Code_Rajon' => $object["UF_CRM_1618837700008"],
                    'Company_Municipal_Rajon' => $object["UF_CRM_1613911957469"],
                    'Company_Gorod' => '',  //Город $object[""]
                    'Company_Name_Segment' => $object["UF_CRM_1629717377021"],
                    'Company_Registr_v_LK' => $object["UF_CRM_1629718584095"],
                    'Company_Podtvergdenie_Email' => $object["UF_CRM_1629719748959"],
                    'Company_Pokazaniya_25' => $object["UF_CRM_1629720570337"],
                    'Company_Pokazaniya_v_LK' => $object["UF_CRM_1629723731940"],
                    'Company_Polnaya_Oplata_10' => $object["UF_CRM_1629742063706"],
                    'Company_Polniy_Avans' => $object["UF_CRM_1629809321689"],
                    'Company_Polnaya_Oplata_10_v_LK' => $object["UF_CRM_1629810627314"],
                    'Company_Bez_Bumag' => $object["UF_CRM_1629870870109"],
                ];
                $writer->writeSheetRow(
                    $sheetName,
                    $row,
                    [
                        'halign' => 'center', 'valign' => 'center', 'wrap_text' => true]
                );
                $row = [];
                $rowNum++;
            }
            $writer->writeToFile($file);
        }
        return AjaxJson::createSuccess(['src' => $filename, 'filename' => $book]);
    }
    public function generateExcelRatingAction()
    {
        Bitrix\Main\Loader::includeModule('crm');

        $listId = 'Report_ZNI';

        global $DB; //подключаем базу

        /* ---------------------------- Наименование показателя UF_CRM_1629717377021 ---------------------------- */
        $arNamePokazatel = $DB->Query("SELECT DISTINCT UF_CRM_1629717377021 FROM b_uts_crm_company WHERE b_uts_crm_company.UF_CRM_1629717377021 IS NOT NULL;");
        $namePokazatelItems=[];
        while($rowNamePokazatel = $arNamePokazatel->Fetch()){
            $namePokazatelItems[$rowNamePokazatel['UF_CRM_1629717377021']] = $rowNamePokazatel['UF_CRM_1629717377021'];
        }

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

        $objects=[];
        foreach ($namePokazatelItems as $namePokazatel){
            $pokazatel = ["UF_CRM_1629717377021" => $namePokazatel];

            foreach ($arFilter as $pole) {
                $filter = [$pokazatel, $pole];
                $Sball = (int)explode('/', implode($filter[1]))[0];

                $objects[$namePokazatel][key($pole)] = Crm\CompanyTable::getList(array(
                        "filter" => $filter,
                        "select" => ["ID"],
                        "order" => [],
                        "count_total" => true,
                        'limit' => 1,
                    )
                )->getCount();

                $objects[$namePokazatel]['All'] += $objects[$namePokazatel][key($pole)];
                $objects[$namePokazatel]['Ballov'] += $objects[$namePokazatel][key($pole)] * $Sball;
            }
        }

        $allSegment = array_sum(array_column($objects, 'All'));
        $allBallov = array_sum(array_column($objects, 'Ballov'));

        /* ---------------------------- По всем сегментам --------------------------- */
        $list[] = [
            'Name_segment' => 'По всем сегментам',
            'Name_pokazatel' => 'Всего',
            'Count_clients' => $allSegment,
            'Procent_ot_all'=> number_format($allSegment * 100 / $allSegment, 2).'%',
            'Summa_ballov' => $allBallov,
            'Procent_ballov' => number_format($allBallov * 100 / $allBallov, 2).'%',
            'Sredniy_bal' => number_format($allBallov / $allSegment, 2),
            ];

        /* ----------------------------- Данные сегмента ---------------------------- */
        foreach ($objects as $object => $segment) {
            $list[] = [
                'Name_segment' => $object,
                'Name_pokazatel' => 'Итого по сегменту '.$object,
                'Count_clients' => $segment['All'],
                'Procent_ot_all'=> number_format($segment['All'] * 100 / $allSegment, 2).'%',
                'Summa_ballov' => $segment['Ballov'],
                'Procent_ballov' => number_format($segment['Ballov'] * 100 / $allBallov, 2).'%',
                'Sredniy_bal' => number_format($segment['Ballov'] / $segment['All'], 2),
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
                        'Name_segment' => $object,
                        'Name_pokazatel' => $segmentName,
                        'Count_clients' => $countClients,
                        'Procent_ot_all'=> number_format($countClients * 100 / $segment['All'], 2).'%',
                        'Summa_ballov' => $countClients * $segmentBall,
                        'Procent_ballov' => number_format($countClients * $segmentBall * 100 / $segment['Ballov'], 2).'%',
                        'Sredniy_bal' => ( number_format($countClients * $segmentBall / $countClients, 0) == 'nan') ? '0' : number_format($countClients * $segmentBall / $countClients, 2),                    ];
                }
            }

        }

        $today = date('d.m.Y H:i:s');
        $book ='Сводный отчёт о рейтингах клиентов физических лиц' . $today . '.xlsx'; //Название книги в файле
        $file = '/home/bitrix/www/upload/excelRatingReportSummary/' . $book ; //Имя сформированного файла
        $filename = $_SERVER['HTTP_ORIGIN'] .'/upload/excelRatingReportSummary/' . $book ; //Имя сформированного файла
        /* ----------------------------- Колонки таблицы ---------------------------- */
        if(include_once $_SERVER['DOCUMENT_ROOT'] . '/local/lib/xlsxwriter.php'){
            if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelRatingReportSummary/'))
                mkdir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelRatingReportSummary/',0755);
            /* ----------------------------- Колонки таблицы ---------------------------- */
            $header = array(
                'Наименование сегмента' => 'string',
                'Наименование показателя (макс.балл)' => 'string',
                'Количество клиентов' => 'string',
                '% от общего количества клиентов' => 'string',
                'Сумма баллов' => 'string',
                '% от общего количества баллов' => 'string',
                'Средний балл по показателю' => 'string',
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
                    ['halign' => 'center', 'valign' => 'center', 'wrap_text' => true]
                );
            }
            $writer->writeToFile($file);
        }
        return AjaxJson::createSuccess(['src' => $filename, 'filename' => $book]);
    }
}