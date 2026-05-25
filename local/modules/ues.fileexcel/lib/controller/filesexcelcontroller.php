<?php
declare(strict_types=1);

namespace Ues\FileExcel\Controller;

use Bitrix\Main\Engine\Controller;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Error;
use Bitrix\Main\Loader;
use Bitrix\Crm\ItemIdentifier;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\DealTable;
use Bitrix\Crm\Service;
use Lib\XLSXWriter;

/**
 * Контроллер для работы с файлами Excel Обращений и ЕЛС.
 */
class FilesExcelController extends Controller {
    /**
     * Настройка доступных действий контроллера.
     *
     * @return array
     */
    public function configureActions(): array
    {
        return ['filesExcel' => [
            'prefilters' => [
            ]
        ]];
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

    /**
     * Действие для создания файлов Excel.
     *
     * @param int $entityId ID компании
     * @param int $tableId ID таблицы
     * @return AjaxJson
     */
    public function filesExcelAction($entityId, $tableId) : AjaxJson {
        $entityId = intval($entityId);
        $tableId = intval($tableId);
        $today = date('d.m.Y H:i:s');

        if(empty($entityId) || empty($tableId))
            $this->returnError(new Error("Некорректный ID компании или "));
        if (!Loader::includeModule('crm')) {
            return $this->returnError(new Error("Module CRM is not loaded"));
        }

        if ($tableId == 2) {
            $child = new ItemIdentifier(\CCrmOwnerType::Company, $entityId);
            $childs = Container::getInstance()->getRelationManager()->getChildElements($child);

            $filteredArray2 = [];
            // Перебираем полученные данные
            foreach ($childs as $child) {
                if ($child->getEntityTypeId() === 2) {
                    // Если entityTypeId равен 2, добавляем entityId в первый отфильтрованный массив
                    $filteredArray2[] = $child->getEntityId();
                }
            }
            $book ='Company_' . $entityId . '_' . $today . '.xlsx'; //Название книги в файле
        }
        if ($tableId == 136) {
            // Получение списка компаний, удовлетворяющих условию
            $arFilter = array(
                'PARENT_ID_136' => $entityId
            );

            $arSelect = array('ID');
            $companyList = \CCrmCompany::GetListEx([], $arFilter, false, false, $arSelect);

            // Создание массива для хранения ID компаний
            $filteredCompany136 = [];
            if ($companyList->SelectedRowsCount() > 0) {
                while ($company = $companyList->Fetch()) {
                    $filteredCompany136[] = $company['ID'];
                }
            }
            $filteredArray2 = [];

            foreach ($filteredCompany136 as $item) {
                $item = intval($item);
                $child = new ItemIdentifier(\CCrmOwnerType::Company, $item);
                $childs = Container::getInstance()->getRelationManager()->getChildElements($child);

                foreach ($childs as $child) {
                    if ($child->getEntityTypeId() === 2) {
                        $filteredArray2[] = $child->getEntityId();
                    }
                }
            }

            //Получение имени для файла ЕЛС
            $factory = Service\Container::getInstance()->getFactory(136);
            $titleELS = '';

            $item = $factory->getItem($entityId);
            $selectedFields = [
                "title", // Номер компании
            ];

            foreach ($selectedFields as $field) {
                if (isset($item->toArray()[$field])) {
                    $titleELS = $item->toArray()[$field];
                    break; // Assuming you only need the first field value
                }
            }
            $book ='ELS_' . $titleELS . '_' . $today . '.xlsx'; //Название книги в файле
        }

        if ($tableId == 2 || $tableId == 136) {
            $arFilter = [
                '=ID' => $filteredArray2,
            ];

            $Leads = DealTable::getList([
                'filter' => $arFilter,
                'select' => [
                    "ID",                   //ID компании
                    "TITLE",                //название
                    "UF_CRM_DEAL_CASCANA_ID", //Номер обращения в CASCANA
                    "DATE_CREATE",          //Дата начала
                    "UF_CRM_1615483178917", //Код услуги
                    "UF_CRM_GROUP_THEME",   //Группа тем**
                    "UF_CRM_THEME_OBRASHCHENIYA", //Тема обращения**
                    "UF_CRM_1613758972533", //Ответ оператора
                    "SOURCE_ID",            //Канал связи
                    "UF_CRM_1614588720886", //Лицевой счет / договор
                    "UF_CRM_1614588731051", //Владелец ЛС/наименование договора
                    "UF_CRM_1614588736293", //Адрес
                    "UF_CRM_1626863804409", //Робот коллектор
                    "UF_CRM_1616673580309", //Отказ от регистрации в ЛК
                    "UF_CRM_1615483202859", //Сетевая организация
                    "UF_CRM_1615483220601", //МКД/ИЖС
                    "UF_CRM_1615483913161", //Дата закрытия обращения
                    "UF_CRM_1615486334735", //Документы к обращению
                    "UF_CRM_1615535331993", //Описание задачи для БэкОфиса
                    "UF_CRM_1661752685756", //Повторное обращение
                    "ASSIGNED_BY_ID",       //Ответственный
                    "COMMENTS",             //Комментарий
                    "UF_CRM_1635254420",    //E-mail клиента (с ИП)
                    "UF_CRM_1616747432915", //Email клиента
                    "UF_CRM_1616509023760", //Телефон клиента
                    "UF_CRM_1616430648614", //Источник(текст)
                    "UF_CRM_1616430340",    //Источник (Отчет)
                    "UF_CRM_1618320132521", //Номер обращения из интернет-приемной
                    "UF_CRM_1621840063304", //НомерПУДиалог
                    "UF_CRM_1621840078747", //ГуидПозицияДиалог
                    "UF_CRM_1621840093716", //Отправка в ЭНЕРГОУЧЕТ
                    "UF_CRM_1621840742443", //ДатаРаботПУ
                    "UF_CRM_1631177323",    //Тема с сайта
                    "UF_CRM_1637226232358", //Заявка в ЭУ
                    "UF_CRM_1638188539707", //Номер заявки в ЭУ
                    "UF_CRM_18496275_IDLK", //ID обращения ЛК ЮЛ
                    "UF_CRM_1621422867",    //Ошибка передачи в Энергоучёт
                ],
                'order' => ['ID' => 'DESC'],
            ]);

            //Получение значений индификаторов полей
            $Objects = [];
            foreach ($Leads as $lead) {
                //Поле "SOURCE_ID"
                $sourceId = $lead['SOURCE_ID'];
                $sourceValues = [
                    '1' => 'ВЦОК',
                    '2' => 'Интернет-приёмная',
                    '3' => 'Очное обслуживание',
                    '4' => 'Другое',
                    '5' => 'Система документооборот',
                    '6' => 'Обратный звонок',
                    '7' => 'Комиссар',
                    '8' => 'Личный кабинет ЮЛ',
                    '9' => 'СМИ',
                    'CALL' => 'Звонок',
                    'UC_03YD79' => 'Инфомат',
                    'WEBFORM' => 'Электронная почта',
                    'CALLBACK' => 'Социальные сети',
                    'RC_GENERATOR' => 'Мессенджеры',
                    'STORE' => 'Письменное обращение'
                ];
                $lead['SOURCE_ID'] = $sourceValues[$sourceId] ?? $sourceId;

                //Поле "UF_CRM_GROUP_THEME"
                $crmGroupTheme = $lead['UF_CRM_GROUP_THEME'];
                $crmGroupThemeValues = [
                    '3221576' => 'ЛК ЮЛ',
                    '3098631' => 'ФЛ Взыскание',
                    '3098632' => 'ФЛ Дог-Расч',
                    '3098630' => 'ФЛ Общее',
                    '3098633' => 'ФЛ Оплата, Долг',
                    '3098634' => 'ФЛ Энергоучет',
                    '3098635' => 'ЮЛ',
                ];
                $lead['UF_CRM_GROUP_THEME'] = $crmGroupThemeValues[$crmGroupTheme] ?? $crmGroupTheme;

                //Поле "UF_CRM_THEME_OBRASHCHENIYA"
                $crmThemeObrashcheniya = $lead['UF_CRM_THEME_OBRASHCHENIYA'];
                $crmThemeObrashcheniyaValues = [
                    "3128950" => "АКТ безучетного потребления, в т.ч. Перерасчёты",
                    "3128958" => "Арест снятие, отзыв ИД",
                    "3128960" => "Арест снятие, отзыв ИД",
                    "3098655" => "Банкротство ФЛ",
                    "3128947" => "Бытовое начисление, в т.ч. Перерасчёты",
                    "3128940" => "Внесение изменений в базу данных",
                    "3098651" => "Возврат ДС - по ИД",
                    "3098671" => "Возврат оплаты",
                    "3128973" => "Возврат/перенос денежных средств",
                    "3221589" => "Возобновление подачи электроэнергии",
                    "3140170" => "ВРЕМЕННЫЙ ТЕСТ. НЕ ИСПОЛЬЗОВАТЬ!!!",
                    "3098638" => "ГОРСЕРВ-заявка на бытовые услуги",
                    "3128999" => "Договорнорасчётный вопрос",
                    "3140163" => "ЕЛС/ЕПД",
                    "3128987" => "Заключение договора Теплоснабжения",
                    "3128988" => "Заключение договора Теплоснабжения с УК, ТСЖ, ЖК, ЖСК, иной специализированный кооператив",
                    "3128985" => "Заключение договора Электроснабжения",
                    "3128953" => "Замена, установка в ИЖС ПУ заявка",
                    "3221579" => "Заявление на заключение договора энергоснабжения ИП",
                    "3221580" => "Заявление на заключение договора энергоснабжения ФЛ",
                    "3221578" => "Заявление на заключение договора энергоснабжения ЮЛ",
                    "3221594" => "Заявление на заключение соглашения об ЭДО",
                    "3221591" => "Заявление на замену/опломбировку/поверку прибора учёта и трансформаторов тока/напряжения",
                    "3221581" => "Заявление на изменение договора энергоснабжения",
                    "3221596" => "Заявление на оформления рассрочек/коммерческого кредита/гарантийные письма",
                    "3221587" => "Заявление на перенос денежных средств/поиск оплаты",
                    "3221588" => "Заявление на подготовку акта сверки расчетов",
                    "3221584" => "Заявление на проведение перерасчета/изменения ценовой категории",
                    "3221582" => "Заявление на расторжение договора энергоснабжения",
                    "3296404" => "Интеллектуальный прибор учета",
                    "3129025" => "Иные ресурсоснабжающие организации",
                    "3128951" => "ИС ЭУ. Ввод в эксплуатацию прибора учета  установленного потребителем при этом прибор учета расчетный",
                    "3140203" => "ИС ЭУ. Ввод в эксплуатацию прибора учета установленного потребителем",
                    "3140202" => "ИС ЭУ. Восстановить пломбу после распломбировки (ПУ не выводился из расчетов)",
                    "3128954" => "ИС ЭУ. Замена в МКД ПУ заявка",
                    "3098688" => "ИС ЭУ. Настройка времени в ПУ МКД",
                    "3140201" => "ИС ЭУ. Настройка тарификатора в  ПУ МКД",
                    "3283147" => "ИС ЭУ. Поверка в МКД ПУ с истекшим МПИ заявка",
                    "3128956" => "ИС ЭУ. Проверка в МКД ПУ, в т.ч. Неисправность",
                    "3140200" => "ИС ЭУ. Установка в МКД ПУ заявка",
                    "3128959" => "Исковое производство",
                    "3128970" => "Качество доставки квитанций",
                    "3098673" => "Качество поставки",
                    "3098646" => "Качество работы фронтофиса. Тема не определена, требует решения руководителя",
                    "3221592" => "Качество электроэнергии",
                    "3221577" => "Консультация по заключению/изменению/расторжению договора энергоснабжения",
                    "3221590" => "Консультация по замене/опломбировке/поверке прибора учёта и трансформаторов тока/напряжения",
                    "3221586" => "Консультация по оплате/долгам/ограничениям/пене/возврат денежных средств",
                    "3221595" => "Консультация по оформлению рассрочек/коммерческого кредита/гарантийного письма",
                    "3221597" => "Консультация по переходу в энергосбытовую компанию 'Новая Энергия' (фиксированная цена на электроэнергию)",
                    "3221593" => "Консультация по переходу на ЭДО",
                    "3221583" => "Консультация по расчетам/начислению по счет-фактуре/текущим платежам",
                    "3128969" => "ЛК",
                    "3129004" => "ЛК, ЭДО",
                    "3098674" => "МПИ, срок службы, консультация по установке ПУ",
                    "3098687" => "Настройка тарификатора, времени в ПУ в ИЖС",
                    "3098653" => "Начисление ГП",
                    "3098640" => "Начисления способы",
                    "3128975" => "Некачественная поставка электроэнергии",
                    "3128961" => "Ненадлежащий должник",
                    "3129006" => "НЭСК",
                    "3129002" => "Общая консультация",
                    "3098642" => "Общежития",
                    "3128978" => "Ограничение/уведомление",
                    "3129001" => "Ограничения",
                    "3128948" => "ОДН, в т.ч. Перерасчёты",
                    "3222261" => "Оплата за ограничение/возобновление ЭЭ",
                    "3098641" => "Оплата способы",
                    "3129000" => "Оплата, Долг",
                    "3128952" => "Опломбирование в ИЖС ПУ заявка",
                    "3128949" => "Пеня, в т.ч. Перерасчёты",
                    "3311682" => "Передача документов по ГВС",
                    "3098670" => "Перенос оплаты",
                    "3283148" => "Поверка ПУ ИЖС истечение МПИ",
                    "3139678" => "Поверка ПУ МКД истечение МПИ",
                    "3247186" => "Подписаться на электронную квитанцию",
                    "3098669" => "Поиск оплаты",
                    "3098658" => "Показания ПУ прием",
                    "3098665" => "Претензии о задолженности (досудебные)",
                    "3221585" => "Претензия по расчетам/начислению по счёту-фактуре/текущим платежам",
                    "3128955" => "Проверка в ИЖС ПУ, в т.ч. Неисправность",
                    "3128971" => "Прочие консультации",
                    "3129007" => "ПУ",
                    "3140164" => "Рейтинг клиента",
                    "3098667" => "Реструктуризация долга",
                    "3098684" => "Снятие пломбы самостоятельное на приборе учета ИЖС",
                    "3098685" => "Снятие пломбы самостоятельное на приборе учета МКД",
                    "3098683" => "Спор по установке ПУ",
                    "3128957" => "Справки выдача",
                    "3098666" => "Сумма к оплате",
                    "3098664" => "Тариф заявление на смену",
                    "3098639" => "Тарифы и нормативы потребления",
                    "3129005" => "Тема не определена, направлено в отдел по работе с ЮЛ",
                    "3128963" => "ТЭ ФЛ Заключение,  Расторжение, Переоформление, Разделение, Выдача договора ",
                    "3098672" => "Ущерб вследствие некачественной поставки",
                    "3128968" => "ФЛ. Автоинформирование-Долги",
                    "3098636" => "ФЛ. Автоинформирование-Показания",
                    "3128977" => "Хищение/несанкционированное потребление электроэнергии",
                    "3128962" => "ЭЭ ФЛ Заключение,  Расторжение, Переоформление, Разделение, Выдача договора ",
                    "3129003" => "ЮЛ. Автоинформирование-Долги",
                    "3098693" => "ЮЛ. Автоинформирование-Показания",
                ];
                $lead['UF_CRM_THEME_OBRASHCHENIYA'] = $crmThemeObrashcheniyaValues[$crmThemeObrashcheniya] ?? $crmThemeObrashcheniya;

                //Поле Источник (Отчет) "UF_CRM_1616430340"
                $sourceReport = $lead['UF_CRM_1616430340'];
                $sourceReportValues = [
                    "50" => "Не выбран",
                    "51" => "Звонок",
                    "52" => "ВЦОК",
                    "53" => "Электронная почта",
                    "54" => "Веб-сайт",
                    "55" => "Существующий клиент",
                    "56" => "Выставка",
                    "57" => "CRM-форма	",
                    "58" => "Обратный звонок",
                    "59" => "Генератор продаж",
                    "60" => "Интернет-магазин",
                    "61" => "Другое	",
                    "62" => "Интернет-приёмная",
                    "370" => "Комиссар",
                ];
                $lead['UF_CRM_1616430340'] = $sourceReportValues[$sourceReport] ?? $sourceReport;

                //Поле "Заявка в ЭУ"
                $applicationEU = $lead['UF_CRM_1637226232358'];
                $applicationEUValues = [
                    '577' => 'Создано',
                ];
                $lead['UF_CRM_1637226232358'] = $applicationEUValues[$applicationEU] ?? $applicationEU;

                //Поле "Ошибка передачи в Энергоучёт"
                $errorEnergy = $lead['UF_CRM_1621422867'];
                $errorEnergyValues = [
                    '212' => 'Да',
                    '213' => 'Нет',
                    '326' => 'Не выбрано',
                ];
                $lead['UF_CRM_1621422867'] = $errorEnergyValues[$errorEnergy] ?? $errorEnergy;

                // Получение ФИО пользователя по ID
                if (isset($lead["ASSIGNED_BY_ID"])) {
                    $assignedById = $lead['ASSIGNED_BY_ID'];
                    $fullName = getUserNameById($assignedById);
                    $lead["ASSIGNED_BY_ID"] = $fullName;
                }

                if (isset($lead["DATE_CREATE"])) {
                    $dateObject = $lead["DATE_CREATE"];
                    $formattedDateTime = $dateObject->format('d.m.Y H:i:s');
                    $lead["DATE_CREATE"] = $formattedDateTime;
                }
                if (isset($lead["UF_CRM_1615483913161"])) {
                    $dateClose = $lead["UF_CRM_1615483913161"];
                    $dateCloseDateTime = $dateClose->format('d.m.Y H:i:s');
                    $lead["UF_CRM_1615483913161"] = $dateCloseDateTime;
                }

                // Поле "COMMENTS"
                /*if (isset($lead["COMMENTS"])) {
                    $comments = $lead['COMMENTS'];
                    $comments = str_replace('<br>', ' ', $comments);
                    $comments = trim($comments); // Удаляем лишние пробелы перед и после строки
                    $lead["COMMENTS"] = $comments;
                }*/

                if (isset($lead["UF_CRM_1626863804409"])) {
                    $fieldValue = $lead["UF_CRM_1626863804409"] === '0' ? 'Нет' : 'Да';
                    $lead["UF_CRM_1626863804409"] = $fieldValue;
                }
                if (isset($lead["UF_CRM_1616673580309"])) {
                    $fieldValue = $lead["UF_CRM_1616673580309"] === '0' ? 'Нет' : 'Да';
                    $lead["UF_CRM_1616673580309"] = $fieldValue;
                }
                if (isset($lead["UF_CRM_1661752685756"])) {
                    $fieldValue = $lead["UF_CRM_1661752685756"] === '0' ? 'Нет' : 'Да';
                    $lead["UF_CRM_1661752685756"] = $fieldValue;
                }
                $Objects[] = $lead;
            }

            $Sheet_name = 'Application';
            /* ----------------------------- Колонки таблицы ---------------------------- */
            $header = array(
                "ID компании" => 'string',
                "название" => 'string',
                "Номер обращения в CASCANA" => 'string',
                "Дата начала" => 'string',
                "Код услуги" => 'string',
                "Группа тем**" => 'string',
                "Тема обращения**" => 'string',
                "Ответ оператора" => 'string',
                "Канал связи" => 'string',
                "Лицевой счет / договор" => 'string',
                "Владелец ЛС/наименование договора" => 'string',
                "Адрес" => 'string',
                "Робот коллектор" => 'string',
                "Отказ от регистрации в ЛК" => 'string',
                "Сетевая организация" => 'string',
                "МКД/ИЖС" => 'string',
                "Дата закрытия обращения" => 'string',
                "Описание задачи для БэкОфиса" => 'string',
                "Повторное обращение" => 'string',
                "Ответственный" => 'string',
                "Комментарий" => 'string',
                "E-mail клиента (с ИП)" => 'string',
                "Email клиента" => 'string',
                "Телефон клиента" => 'string',
                "Источник(текст)" => 'string',
                "Источник (Отчет)" => 'string',
                "Номер обращения из интернет-приемной" => 'string',
                "НомерПУДиалог" => 'string',
                "ГуидПозицияДиалог" => 'string',
                "Отправка в ЭНЕРГОУЧЕТ" => 'string',
                "ДатаРаботПУ" => 'string',
                "Тема с сайта" => 'string',
                "Заявка в ЭУ" => 'string',
                "Номер заявки в ЭУ" => 'string',
                "ID обращения ЛК ЮЛ" => 'string',
                "Ошибка передачи в Энергоучёт" => 'string',
            );
        }

        $file = '/home/bitrix/www/upload/excelFile/' . $book ; //Имя сформированного файла
        $filename = $_SERVER['HTTP_ORIGIN'] .'/upload/excelFile/' . $book ; //Имя сформированного файла

        if(include_once $_SERVER['DOCUMENT_ROOT'] .'/local/lib/xlsxwriter.php') {

            if(!is_dir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelFile/'))
                mkdir($_SERVER["DOCUMENT_ROOT"] . '/upload/excelFile/',0755);

            $writer = new XLSXWriter();
            $writer->setAuthor('УЭС'); //Автор документа

            //Добавление строки из ранее сформированного массива
            $row_num = 0;
            $Sheet_num = 0;
            
           foreach ($Objects as $Object) {
                if ($row_num == 0 || $row_num % 1000000 == 0) {

                    if ($row_num !== 0 && $row_num % 1000000 == 0) {
                        $Sheet_name = 'Rating report';
                        $Sheet_name = $Sheet_name . '(' . $Sheet_num++ . ')';
                    }
                    $writer->writeSheetHeader(
                        $Sheet_name, $header,    //Установка шапки для указанной книги в документе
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
                if ($tableId == 2 || $tableId == 136) {
                    $row = [
                        /* --------------------- наполняем данными строки списка -------------------- */
                        "ID_kompanii" => $Object["ID"],
                        "nazvanie" => $Object["TITLE"],
                        "Nomer obraschenija_v_CASCANA" => $Object["UF_CRM_DEAL_CASCANA_ID"],
                        "Data_nachala" => $Object["DATE_CREATE"],
                        "Kod_uslugi" => $Object["UF_CRM_1615483178917"],
                        "Gruppa_tem" => $Object["UF_CRM_GROUP_THEME"],
                        "Tema_obraschenija" => $Object["UF_CRM_THEME_OBRASHCHENIYA"],
                        "Otvet_operatora" => $Object["UF_CRM_1613758972533"],
                        "Kanal_svjazi" => $Object["SOURCE_ID"],
                        "Litsevoj_schet_dogovor" => $Object["UF_CRM_1614588720886"],
                        "Vladelets_LS_naimenovanie dogovora" => $Object["UF_CRM_1614588731051"],
                        "Adres" => $Object["UF_CRM_1614588736293"],
                        "Robot_kollektor" => $Object["UF_CRM_1626863804409"],
                        "Otkaz_ot_registratsii_v_LK" => $Object["UF_CRM_1616673580309"],
                        "Setevaja_organizatsija" => $Object["UF_CRM_1615483202859"],
                        "MKD_IZhS" => $Object["UF_CRM_1615483220601"],
                        "Data_zakrytija_obraschenija" => $Object["UF_CRM_1615483913161"],
                        "Opisanie_zadachi_dlja_BekOfisa" => $Object["UF_CRM_1615535331993"],
                        "Povtornoe_obraschenie" => $Object["UF_CRM_1661752685756"],
                        "Otvetstvennyj" => $Object["ASSIGNED_BY_ID"],
                        "Kommentarij" => $Object["COMMENTS"],
                        "E-mail_klienta (s IP)" => $Object["UF_CRM_1635254420"],
                        "Email_klienta" => $Object["UF_CRM_1616747432915"],
                        "Telefon_klienta" => $Object["UF_CRM_1616509023760"],
                        "Istochnik(tekst)" => $Object["UF_CRM_1616430648614"],
                        "Istochnik_Otchet" => $Object["UF_CRM_1616430340"],
                        "Nomer_obraschenija_iz_internet_priemnoj" => $Object["UF_CRM_1618320132521"],
                        "NomerPUDialog" => $Object["UF_CRM_1621840063304"],
                        "GuidPozitsijaDialog" => $Object["UF_CRM_1621840078747"],
                        "Otpravka_v_ENERGOUChET" => $Object["UF_CRM_1621840093716"],
                        "DataRabotPU" => $Object["UF_CRM_1621840742443"],
                        "Tema_s_sajta" => $Object["UF_CRM_1631177323"],
                        "Zajavka_v_EU" => $Object["UF_CRM_1637226232358"],
                        "Nomer_zajavki_v_EU" => $Object["UF_CRM_1638188539707"],
                        "ID_obraschenija_LK_JuL" => $Object["UF_CRM_18496275_IDLK"],
                        "Oshibka_peredachi_v_Energouchjot" => $Object["UF_CRM_1621422867"],
                    ];
                }

                $writer->writeSheetRow(
                    $Sheet_name,
                    $row,
                    [
                        'height' => 25,
                        'font-size' => 9,
                        'halign' => 'center', 'valign' => 'center', 'wrap_text' => true]
                );
                $row = [];
                $row_num++;
            }
            $writer->writeToFile($file);
        }
        return AjaxJson::createSuccess(['src' => $filename, 'filename' => $book]);
    }
}
function getUserNameById($userId)
{
    $user = \CUser::GetByID($userId)->Fetch();
    if ($user) {
        $fullName = $user["LAST_NAME"] . " " . $user["NAME"] . " " . $user["SECOND_NAME"];
        return $fullName;
    }
    return "";
}
?>
