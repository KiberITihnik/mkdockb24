<?php

use Bitrix\Crm;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Context;
use Bitrix\Main\Loader;
use Bitrix\Crm\Service;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\UI\Filter\FieldAdapter;
use Lib\XLSXWriter;
use Local\Oracle\OCIdb;

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/oracle/OCIdb.php');

/**
 * Компонент для отображения данных автоинформирования
 *
 * @package Local\Components\Ues\AutoInformation
 * @author UES
 */
class TaskReportComponent extends CBitrixComponent implements Controllerable
{
    // Константы для подключения к базе данных
    private const DB_USER = 'ues_bitrix';
    private const DB_PASSWORD = '<Bnhbr$;';
    private const DB_CONNECTION_STRING = '10.88.66.10:1521/dbia.ad.uralsbyt.ru';

    // Константы для идентификаторов
    private const GRID_ID = 'autoInformationZni2240971';
    private const CRM_ENTITY_TYPE_ID = 136;
    private const UPLOAD_DIRECTORY = '/upload/autoInformation/';
    private const DATE_FORMAT = 'dd.mm.yyyy';

    // Константы для телефонных номеров
    private const PHONE_LENGTH_11 = 11;
    private const PHONE_LENGTH_10 = 10;
    private const PHONE_PREFIX_7 = '7';
    private const PHONE_PREFIX_8 = '8';
    private const PHONE_PREFIX_PLUS_7 = '+7';

    // Константы для каналов связи
    private const CHANNEL_INFORM_LETTER = 'информписьмо';
    private const CHANNEL_MESSENGERS = 'мессенджеры';
    private const CHANNEL_ROBOT = 'робот';
    private const CHANNEL_FALSHISK = 'фальшиск';

    // Константы для результатов
    private const RESULT_AUTO_ANSWER = 'Автоответчик';
    private const RESULT_DELIVERED = 'доставлено';
    private const RESULT_NO_ANSWER = 'Недозвон';
    private const RESULT_UNDELIVERED = 'Не доставленные';
    private const RESULT_ERROR = 'Ошибка';
    private const RESULT_PAUSE = 'Пауза';
    private const RESULT_INFORMED_ABOUT_DEBT = 'Проинформирован о долге';
    private const RESULT_OVERDUE = 'Просрочено';
    private const RESULT_RESET = 'Сброс';
    private const RESULT_READ = 'READ';
    private const RESULT_UNDELIVERED_UPPER = 'UNDELIVERED';

    /**
     * Основной метод выполнения компонента
     *
     * @return array|mixed|null
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function executeComponent()
    {
        $this->initializeModules();
        $this->initializeComponentData();

        $filterData = $this->getFilterData();
        $sortData = $this->getSortData();
        $this->getNavigationData();

        $this->arResult['ROW'] = $this->getData($filterData, '', $sortData);
        $this->arResult['FILTER']['FILTER'] = $this->getFilterConfiguration();
        $this->arResult['COLUMNS'] = self::getColumnConfiguration();

        $this->includeComponentTemplate();

        return $this->arResult;
    }

    /**
     * Инициализация необходимых модулей Битрикс
     *
     * @return void
     * @throws LoaderException
     */
    private function initializeModules(): void
    {
        Loader::includeModule('tasks');
        Loader::includeModule('crm');
    }

    /**
     * Инициализация базовых данных компонента
     *
     * @return void
     */
    private function initializeComponentData(): void
    {
        $this->arResult = [];
        $this->arResult['GRID']['ID'] = self::GRID_ID;
        $this->arResult['FILTER']['FILTER_ID'] = self::GRID_ID;
        $this->arResult['FILTER']['FILTER_PRESETS']['filter_user'] = [
            'name' => 'Сегодня',
            'default' => 'true',
            'fields' => [
                'TASK_DATE_CREATE' => 'CURRENT DAY'
            ]
        ];
    }

    /**
     * Получение данных фильтра
     *
     * @return array
     */
    private function getFilterData(): array
    {
        $filterOption = new Bitrix\Main\UI\Filter\Options($this->arResult['FILTER']['FILTER_ID']);
        return $filterOption->getFilter([]);
    }

    /**
     * Получение данных сортировки
     *
     * @return array
     */
    private function getSortData(): array
    {
        $gridOptions = new Bitrix\Main\Grid\Options($this->arResult['GRID']['ID']);
        return $gridOptions->GetSorting([
            'sort' => ['ID' => 'DESC'],
            'vars' => ['by' => 'by', 'order' => 'order']
        ]);
    }

    /**
     * Получение данных навигации
     *
     * @return void
     */
    private function getNavigationData(): void
    {
        $gridOptions = new Bitrix\Main\Grid\Options($this->arResult['GRID']['ID']);
        $navParams = $gridOptions->GetNavParams();
        $nav = new Bitrix\Main\UI\PageNavigation($this->arResult['GRID']['ID']);

        $this->arResult['NAV'] = $nav;
        $this->arResult['NAV']->allowAllRecords(false)
            ->setPageSize($navParams['nPageSize'])
            ->initFromUri();
    }

    /**
     * Получает данные из базы данных на основе заданных фильтров
     *
     * @param array $filterData Массив данных фильтрации
     * @param string $params Дополнительные параметры (необязательно)
     * @param array $sortData Данные сортировки
     * @return array Возвращает массив данных в соответствии с заданными фильтрами
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getData(array $filterData, string $params = '', array $sortData = []): array
    {
        $baseUrl = $this->getBaseUrl();
        $searchCriteria = $this->extractSearchCriteria($filterData);

        if (!$this->hasSearchCriteria($searchCriteria)) {
            return [];
        }

        $databaseConnection = $this->establishDatabaseConnection();
        $messageController = $this->getMessageController($databaseConnection);

        $phoneVariants = $this->getPhoneVariants($searchCriteria['phoneNumber']);
        $searchResults = $this->performSearch($messageController, $searchCriteria, $phoneVariants, $sortData);

        return $this->processSearchResults($searchResults, $params, $baseUrl);
    }

    /**
     * Получение базового URL
     *
     * @return string
     */
    private function getBaseUrl(): string
    {
        $protocol = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'];
        $fullPath = $protocol . '://' . $host . $_SERVER['REQUEST_URI'];
        $urlParts = parse_url($fullPath);

        $baseUrl = $urlParts['scheme'] . '://' . $urlParts['host'];
        if (isset($urlParts['port'])) {
            $baseUrl .= ':' . $urlParts['port'];
        }

        return $baseUrl;
    }

    /**
     * Извлечение критериев поиска из данных фильтра
     *
     * @param array $filterData
     * @return array
     */
    private function extractSearchCriteria(array $filterData): array
    {
        return [
            'phoneNumber' => $filterData['FIND'] ?? '',
            'elsNumber' => $filterData['ELS_NKR'] ?? '',
            'channel' => $filterData['CHANNEL'] ?? '',
            'email' => $filterData['EMAIL'] ?? '',
            'resultRow' => $filterData['RESULT_ROW'] ?? []
        ];
    }

    /**
     * Проверка наличия критериев поиска
     *
     * @param array $searchCriteria
     * @return bool
     */
    private function hasSearchCriteria(array $searchCriteria): bool
    {
        return !empty($searchCriteria['phoneNumber']) ||
            !empty($searchCriteria['elsNumber']) ||
            !empty($searchCriteria['email']);
    }

    /**
     * Установка соединения с базой данных
     *
     * @return OCIdb
     */
    private function establishDatabaseConnection(): OCIdb
    {
        $databaseConnection = new OCIdb(self::DB_USER, self::DB_PASSWORD, self::DB_CONNECTION_STRING);

        if (!$databaseConnection->sql_connect(self::DB_USER, self::DB_PASSWORD, self::DB_CONNECTION_STRING)) {
            die('No database connection! Reason: ' . $databaseConnection->_error_message);
        }

        return $databaseConnection;
    }

    /**
     * Получение контроллера сообщений
     *
     * @param OCIdb $databaseConnection
     * @return mixed
     */
    private function getMessageController(OCIdb $databaseConnection)
    {
        return $databaseConnection->loadModel(
            'sm_sdz.bitrix_inform',
            self::DATE_FORMAT,
            self::DB_USER,
            self::DB_PASSWORD,
            self::DB_CONNECTION_STRING
        );
    }

    /**
     * Получение вариантов телефонного номера
     *
     * @param string $phoneNumber
     * @return array
     */
    private function getPhoneVariants(string $phoneNumber): array
    {
        if (empty($phoneNumber)) {
            return [];
        }

        return self::normalizePhoneNumberVariants($phoneNumber);
    }

    /**
     * Выполнение поиска в базе данных
     *
     * @param mixed $messageController
     * @param array $searchCriteria
     * @param array $phoneVariants
     * @param array $sortData
     * @return array
     */
    private function performSearch($messageController, array $searchCriteria, array $phoneVariants, array $sortData): array
    {
        $searchConditions = $this->buildSearchConditions($searchCriteria, $phoneVariants);
        $orderClause = $this->buildOrderClause($sortData);

        $searchParams = [
            'where' => implode(' AND ', $searchConditions),
            'order' => ' ORDER BY ' . $orderClause,
        ];

        return $messageController->findColumn($searchParams) ?: [];
    }

    /**
     * Построение условий поиска
     *
     * @param array $searchCriteria
     * @param array $phoneVariants
     * @return array
     */
    private function buildSearchConditions(array $searchCriteria, array $phoneVariants): array
    {
        $conditions = [];

        if (!empty($phoneVariants)) {
            $phoneString = "'" . implode("','", $phoneVariants) . "'";
            $conditions[] = "PHONE IN ({$phoneString})";
        }

        if (!empty($searchCriteria['elsNumber'])) {
            $conditions[] = "ELS_NKR='" . $searchCriteria['elsNumber'] . "'";
        }

        if (!empty($searchCriteria['channel'])) {
            $conditions[] = "CHANNEL='" . $searchCriteria['channel'] . "'";
        }

        if (!empty($searchCriteria['email'])) {
            $conditions[] = "EMAIL LIKE '%" . $searchCriteria['email'] . "%'";
        }

        if (!empty($searchCriteria['resultRow'])) {
            $conditions[] = "RESULT_ROW='" . $searchCriteria['resultRow'] . "'";
        }

        return $conditions;
    }

    /**
     * Построение предложения ORDER BY
     *
     * @param array $sortData
     * @return string
     */
    private function buildOrderClause(array $sortData): string
    {
        $defaultOrder = 'DAT DESC';

        if (empty($sortData)) {
            return $defaultOrder;
        }

        $sortKey = key($sortData['sort']);

        if ($sortKey === 'ELS_ID' && in_array($sortData['sort'][$sortKey], ['asc', 'desc'])) {
            return $defaultOrder;
        }

        foreach ($sortData['sort'] as $key => $value) {
            if ($key === 'ID') {
                continue;
            }
            return $key . ' ' . strtoupper($value);
        }

        return $defaultOrder;
    }

    /**
     * Обработка результатов поиска
     *
     * @param array $searchResults
     * @param string $params
     * @param string $baseUrl
     * @return array
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function processSearchResults(array $searchResults, string $params, string $baseUrl): array
    {
        if (empty($searchResults)) {
            return [];
        }

        $processedResults = $this->processRawData($searchResults, $params);

        if ($params) {
            return $processedResults;
        }

        return $this->paginateAndEnrichResults($processedResults, $baseUrl);
    }

    /**
     * Обработка сырых данных из базы
     *
     * @param array $rawData
     * @param string $params
     * @return array
     */
    private function processRawData(array $rawData, string $params): array
    {
        $results = [];

        foreach ($rawData as $data) {
            $processedData = [
                'ELS_NKR' => (int)$data['ELS_NKR'],
                'CHANNEL' => $data['CHANNEL'],
                'DAT' => $data['DAT'],
                'EMAIL' => $data['EMAIL'],
                'MESSAGE_TEXT' => $data['MESSAGE_TEXT'],
                'PHONE' => $data['PHONE'],
                'RESULT_ROW' => $data['RESULT_ROW'],
            ];

            if (!$params) {
                $results[] = ['data' => $processedData];
            } else {
                $results[] = $processedData;
            }
        }

        return $results;
    }

    /**
     * Пагинация и обогащение результатов данными CRM
     *
     * @param array $results
     * @param string $baseUrl
     * @return array
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function paginateAndEnrichResults(array $results, string $baseUrl): array
    {
        $recordCount = count($results);

        if ($recordCount === 1) {
            return $results;
        }

        $this->arResult['NAV']->setRecordCount($recordCount);
        $startIndex = $this->arResult['NAV']->getOffset();
        $endIndex = $startIndex + $this->arResult['NAV']->getLimit();
        $pageData = array_slice($results, $startIndex, $endIndex - $startIndex);

        $this->enrichWithCrmData($pageData, $baseUrl);

        return $pageData;
    }

    /**
     * Обогащение данных информацией из CRM
     *
     * @param array $pageData
     * @param string $baseUrl
     * @return void
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function enrichWithCrmData(array &$pageData, string $baseUrl): void
    {
        $uniqueElsNumbers = $this->extractUniqueElsNumbers($pageData);
        $elsIdMapping = $this->getElsIdMapping($uniqueElsNumbers);

        $this->updatePageDataWithCrmInfo($pageData, $elsIdMapping, $baseUrl);
    }

    /**
     * Извлечение уникальных номеров ЕЛС
     *
     * @param array $pageData
     * @return array
     */
    private function extractUniqueElsNumbers(array $pageData): array
    {
        $uniqueElsNumbers = [];

        foreach ($pageData as $item) {
            $uniqueElsNumbers[] = $item['data']['ELS_NKR'];
        }

        return array_unique($uniqueElsNumbers);
    }

    /**
     * Получение соответствия номеров ЕЛС и ID из CRM
     *
     * @param array $elsNumbers
     * @return array
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getElsIdMapping(array $elsNumbers): array
    {
        if (!Loader::IncludeModule('crm')) {
            return [];
        }

        $container = Service\Container::getInstance();
        $factory = $container->getFactory(self::CRM_ENTITY_TYPE_ID);
        $mapping = [];

        foreach ($elsNumbers as $elsNumber) {
            $elements = $factory->getItems([
                'filter' => [
                    '%TITLE' => $elsNumber
                ]
            ]);

            $elsId = null;
            foreach ($elements as $element) {
                $elsId = $element->getId();
                break;
            }

            $mapping[] = [
                'ELS_NKR' => $elsNumber,
                'ELS_ID' => $elsId
            ];
        }

        return $mapping;
    }

    /**
     * Обновление данных страницы информацией из CRM
     *
     * @param array $pageData
     * @param array $elsIdMapping
     * @param string $baseUrl
     * @return void
     */
    private function updatePageDataWithCrmInfo(array &$pageData, array $elsIdMapping, string $baseUrl): void
    {
        foreach ($pageData as &$item) {
            foreach ($elsIdMapping as $mapping) {
                if ($item['data']['ELS_NKR'] === $mapping['ELS_NKR']) {
                    $item['data']['ELS_ID'] = $mapping['ELS_ID'];
                    $item['data']['LINK'] = '<a href="' . $baseUrl . '/crm/type/' . self::CRM_ENTITY_TYPE_ID . '/details/' . $mapping['ELS_ID'] . '"></a>';
                }
            }
        }
    }

    /**
     * Получение конфигурации фильтров
     *
     * @return array
     */
    private function getFilterConfiguration(): array
    {
        return [
            ['id' => 'ELS_NKR', 'name' => 'ЕЛС', 'type' => 'text', 'default' => true],
            [
                'id' => 'CHANNEL',
                'name' => 'Источник',
                'type' => FieldAdapter::LIST,
                'required' => false,
                'items' => [
                    self::CHANNEL_INFORM_LETTER => self::CHANNEL_INFORM_LETTER,
                    self::CHANNEL_MESSENGERS => self::CHANNEL_MESSENGERS,
                    self::CHANNEL_ROBOT => self::CHANNEL_ROBOT,
                    self::CHANNEL_FALSHISK => self::CHANNEL_FALSHISK,
                ],
            ],
            ['id' => 'EMAIL', 'name' => 'Email', 'type' => 'text', 'default' => true],
            [
                'id' => 'RESULT_ROW',
                'name' => 'Результат',
                'type' => FieldAdapter::LIST,
                'required' => false,
                'items' => [
                    self::RESULT_AUTO_ANSWER => self::RESULT_AUTO_ANSWER,
                    self::RESULT_DELIVERED => self::RESULT_DELIVERED,
                    self::RESULT_NO_ANSWER => self::RESULT_NO_ANSWER,
                    self::RESULT_UNDELIVERED => self::RESULT_UNDELIVERED,
                    self::RESULT_ERROR => self::RESULT_ERROR,
                    self::RESULT_PAUSE => self::RESULT_PAUSE,
                    self::RESULT_INFORMED_ABOUT_DEBT => self::RESULT_INFORMED_ABOUT_DEBT,
                    self::RESULT_OVERDUE => self::RESULT_OVERDUE,
                    self::RESULT_RESET => self::RESULT_RESET,
                    self::RESULT_READ => self::RESULT_READ,
                    self::RESULT_UNDELIVERED_UPPER => self::RESULT_UNDELIVERED_UPPER,
                ],
            ],
        ];
    }

    /**
     * Получение конфигурации колонок таблицы
     *
     * @return array
     */
    private static function getColumnConfiguration(): array
    {
        return [
            ['id' => 'ELS_ID', 'name' => 'ID ЕЛС', 'sort' => 'ELS_ID', 'default' => true],
            ['id' => 'ELS_NKR', 'name' => 'номер ЕЛС', 'sort' => 'ELS_NKR', 'default' => true],
            ['id' => 'CHANNEL', 'name' => 'Источник', 'sort' => 'CHANNEL', 'default' => true],
            ['id' => 'DAT', 'name' => 'Дата', 'sort' => 'DAT', 'default' => true],
            ['id' => 'EMAIL', 'name' => 'Email', 'sort' => 'EMAIL', 'default' => true],
            ['id' => 'MESSAGE_TEXT', 'name' => 'Сообщение', 'sort' => 'MESSAGE_TEXT', 'default' => true],
            ['id' => 'PHONE', 'name' => 'Телефон', 'sort' => 'PHONE', 'default' => true],
            ['id' => 'RESULT_ROW', 'name' => 'Результат', 'sort' => 'RESULT_ROW', 'default' => true],
        ];
    }

    /**
     * Нормализует варианты номеров телефонов
     *
     * @param string $phoneNumber Номер телефона для нормализации
     * @return array Возвращает массив с нормализованными вариантами номера телефона
     */
    private static function normalizePhoneNumberVariants(string $phoneNumber): array
    {
        $phoneVariants = [];
        $cleanedPhoneNumber = preg_replace('/[^\d]/', '', $phoneNumber);

        if (strlen($cleanedPhoneNumber) === self::PHONE_LENGTH_11 &&
            (strpos($cleanedPhoneNumber, self::PHONE_PREFIX_7) === 0 ||
                strpos($cleanedPhoneNumber, self::PHONE_PREFIX_8) === 0)) {

            $phoneVariants = [
                substr($cleanedPhoneNumber, 1),
                self::PHONE_PREFIX_7 . substr($cleanedPhoneNumber, 1),
                self::PHONE_PREFIX_PLUS_7 . substr($cleanedPhoneNumber, 1),
                self::PHONE_PREFIX_8 . substr($cleanedPhoneNumber, 1),
            ];
        } elseif (strlen($cleanedPhoneNumber) === self::PHONE_LENGTH_10) {
            $phoneVariants = [
                $cleanedPhoneNumber,
                self::PHONE_PREFIX_7 . $cleanedPhoneNumber,
                self::PHONE_PREFIX_PLUS_7 . $cleanedPhoneNumber,
                self::PHONE_PREFIX_8 . $cleanedPhoneNumber
            ];
        }

        return $phoneVariants;
    }

    /**
     * Загружает отчет в формате Excel с данными автоинформирования
     *
     * @return array Возвращает параметры загруженного отчета
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function downloadAutoInfoExcelAction(): array
    {
        $request = Context::getCurrent()->getRequest();
        $dataForm = $request->getPostList()->toArray();
        $data = $this->getData($dataForm['params'], 'All');

        if (include_once $_SERVER['DOCUMENT_ROOT'] . '/local/lib/xlsxwriter.php') {
            $excelObject = new Lib\XLSXWriter();
            $currentDate = ConvertTimeStamp(time(), 'SHORT');
            $reportName = 'Отчёт автоинформирование за ' . $currentDate;
            $filename = $reportName . '.xlsx';

            $excelObject->setAuthor('УЭС');
            $header = self::getExcelHeaderConfiguration();

            $this->ensureUploadDirectoryExists();
            $excelObject->writeSheet($data, $reportName, $header);
            $excelObject->writeToFile('/home/bitrix/www' . self::UPLOAD_DIRECTORY . $filename);

            return [
                'STATUS' => 'FINISH',
                'URL' => self::UPLOAD_DIRECTORY . $filename,
                'FILE_NAME' => basename(self::UPLOAD_DIRECTORY . $filename)
            ];
        }

        return [];
    }

    /**
     * Загружает отчет в формате CSV с данными автоинформирования
     *
     * @return array Возвращает параметры загруженного отчета
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function downloadAutoInfoCsvAction(): array
    {
        $request = Context::getCurrent()->getRequest();
        $dataArray = $request->getPostList()->toArray();
        $data = $this->getData($dataArray['params'], 'All');
        $filename = $this->createCsvFile($data);

        $this->ensureUploadDirectoryExists();

        return [
            'STATUS' => 'FINISH',
            'URL' => self::UPLOAD_DIRECTORY . $filename,
            'FILE_NAME' => $filename
        ];
    }

    /**
     * Создает файл CSV с данными автоинформирования
     *
     * @param array $data Массив данных для создания CSV файла
     * @return string Возвращает имя созданного CSV файла
     */
    private function createCsvFile(array $data): string
    {
        $currentDate = ConvertTimeStamp(time(), 'SHORT');
        $reportName = 'Отчёт автоинформирование за ' . $currentDate;
        $filename = $reportName . '.csv';

        $filePath = $_SERVER['DOCUMENT_ROOT'] . self::UPLOAD_DIRECTORY . $filename;
        $handle = fopen($filePath, 'w');

        $csvHeader = [
            'ЕЛС',
            'Источник',
            'Дата',
            'Email',
            'Сообщение',
            'Телефон',
            'Результат',
        ];

        fputcsv($handle, $csvHeader, ';');

        foreach ($data as $row) {
            fputcsv($handle, array_values($row), ';');
        }

        fclose($handle);

        return $filename;
    }

    /**
     * Получение конфигурации заголовков для Excel
     *
     * @return array
     */
    private static function getExcelHeaderConfiguration(): array
    {
        return [
            'ЕЛС' => 'string',
            'Источник' => 'string',
            'Дата' => 'string',
            'Email' => 'string',
            'Сообщение' => 'string',
            'Телефон' => 'string',
            'Результат' => 'string',
        ];
    }

    /**
     * Обеспечение существования директории для загрузки файлов
     *
     * @return void
     */
    private function ensureUploadDirectoryExists(): void
    {
        $uploadPath = $_SERVER['DOCUMENT_ROOT'] . self::UPLOAD_DIRECTORY;

        if (!is_dir($uploadPath)) {
            mkdir($uploadPath, 0755, true);
        }
    }

    /**
     * Конфигурация действий компонента
     *
     * @return array
     */
    public function configureActions(): array
    {
        return [];
    }
}