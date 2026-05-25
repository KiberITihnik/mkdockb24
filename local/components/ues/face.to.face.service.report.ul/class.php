<?php

namespace Local\Components\Ues\GradeList;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Crm\Service\Container;
use Bitrix\Crm\StatusTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Crm\DealTable;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\UserFieldTable;
use CBitrixComponent;
use CCrmOwnerType;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\Config\Option;
use Bitrix\Main\UI\Filter\Type;
use Bitrix\Main\ORM\Query\Result;
use Lib\Crm\Deal\DealController;
use Local\Integrations\Tools\Users\UserService;
use Lib\XLSXWriter;

Loc::loadMessages(__FILE__);

class DealReportComponent extends CBitrixComponent implements Controllerable
{
    public const GRID_ID = 'report_face_to_face_service_ul_grid';
    public const FILTER_ID = 'report_face_to_face_service_ul_filter';
    public const PAGE_NAVIGATION_ID = 'report_face_to_face_service_ul_grid_navigation';
    public const KOD_USLUGI_ARRAY = [
        'ЭЭ ЮЛ' => 'ЭЭ ЮЛ',
        'ТЭ ЮЛ' => 'ТЭ ЮЛ',
        'ЭЭ ФЛ' => 'ЭЭ ФЛ',
    ];
    public const LOG = '/home/bitrix/www/local/log/test.log';

    /**
     * @param $arParams
     * @return array
     */
    public function onPrepareComponentParams($arParams)
    {
        if (!isset($arParams['CACHE_TIME'])) {
            $arParams['CACHE_TIME'] = 3600;
        } else {
            $arParams['CACHE_TIME'] = intval($arParams['CACHE_TIME']);
        }

        return $arParams;
    }

    public function configureActions()
    {

    }

    private function checkModules(): bool
    {
        return Loader::includeModule('crm');
    }

    /**
     * @return false|void
     * @throws ArgumentException
     * @throws SystemException
     */
    public function executeComponent()
    {
        if (!$this->checkModules()) {
            return false;
        }

        $this->prepareGridOptions();
        $this->arResult['PAGE_SIZE'] = [
            ['NAME' => '5', 'VALUE' => '5'],
            ['NAME' => '10', 'VALUE' => '10'],
            ['NAME' => '20', 'VALUE' => '20'],
            ['NAME' => '50', 'VALUE' => '50'],
            ['NAME' => '100', 'VALUE' => '100'],
            ['NAME' => '500', 'VALUE' => '500'],
        ];

        $this->arResult['PAGINATION'] = $this->getGridNavigation();
        $this->arResult['FILTER_FIELDS'] = $this->getFilterFields();
        $this->arResult['FILTER_ID'] = $this->getFilterId();
        $this->arResult['GRID'] = $this->getGrid();

        $filter = $this->getFilter();
        if (empty($filter)) {
            $filter2 = [
                "=CATEGORY_ID" => 0,
                "!UF_CLIENT_GRADE_DATE" => false,
                "UF_CLIENT_GRADE" => [1, 2, 3, 4, 5],
                //"!UF_CUSTOMER_COMMENT" => false,
                "SOURCE_ID" => [3, 8],
            ];
        } else {
            $filter2 = $filter;
        }

        // Считаем общее количество записей
        $totalCount = DealTable::getCount($filter2);
        $this->arResult['PAGINATION']->setRecordCount($totalCount);

        // Получаем текущую страницу
        $rows = $this->createGridRows([
            'filter' => $filter2,
            'order' => ['ID' => 'desc'],
            'select' => $this->getGradeFields(),
            'limit' => $this->arResult['PAGINATION']->getLimit(),
            'offset' => $this->arResult['PAGINATION']->getOffset(),
        ]);

        $this->arResult['ROWS'] = $rows;
        $this->arResult['GRADE_COUNT'] = $totalCount;

        $this->includeComponentTemplate();
    }

    /**
     * @return array
     */
    private function getFilter(): array
    {
        $filterOption = new FilterOptions($this->getFilterId());
        $filterData = $filterOption->getFilter();

        if (empty($filterData)) {
            return [];
        }

        $filterPrepared = Type::getLogicFilter($filterData, $this->getFilterFields());
        if (!empty($filterData['FIND'])) {
            $filterPrepared[] = [
                'LOGIC' => 'OR',
                ['%ID' => $filterData['FIND']],
            ];
        }

        $dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
        $dealDefaultCategoryId = $dealFactory->getDefaultCategory()->getId();

        $filterPrepared['=CATEGORY_ID'] = $dealDefaultCategoryId;
        //$filterPrepared['!UF_CLIENT_GRADE'] = false;

        $requiredFields = [
            '=CATEGORY_ID' => 0,
            '!UF_CLIENT_GRADE_DATE' => false,
            'UF_CLIENT_GRADE' => [1, 2, 3, 4, 5],
            //'!UF_CUSTOMER_COMMENT' => false,
            'SOURCE_ID' => [
                3, //Очное обслуживание
                8 //Личный кабинет ЮЛ
            ]
        ];

        foreach ($requiredFields as $key => $defaultValue) {
            if (!array_key_exists($key, $filterPrepared)) {
                $filterPrepared[$key] = $defaultValue;
            }
        }

        return $filterPrepared;
    }

    /**
     * @return string[]
     * get deal fields for select
     */
    private function getGradeFields(): array
    {
        return [
            "ID",
            "UF_CLIENT_GRADE_DATE",
            "UF_CLIENT_GRADE",
            "UF_CUSTOMER_COMMENT",
            "UF_CRM_THEME_OBRASHCHENIYA",
            "UF_CRM_1615483178917",
            "SOURCE_ID",
            "ASSIGNED_BY_ID",
        ];
    }

    /**
     * @return array[]
     * get fields for filter
     */
    private function getFilterFields(): array
    {
        return [
            ['id' => 'ID', 'name' => Loc::getMessage('DEAL_GRADES_ID'), 'type' => 'string', 'default' => true],
            ['id' => 'UF_CLIENT_GRADE_DATE', 'name' => Loc::getMessage('DEAL_GRADES_CLIENT_RESPONSE_DATE'), 'type' => 'date', 'default' => true],
            ['id' => 'UF_CLIENT_GRADE', 'name' => Loc::getMessage('DEAL_GRADES_CLIENT_GRADE_NUMBER'), 'type' => 'number', 'default' => true],
            ['id' => '%UF_CUSTOMER_COMMENT', 'name' => Loc::getMessage('DEAL_GRADES_COMMENT_CLIENT'), 'type' => 'string'],
            ['id' => 'UF_CRM_THEME_OBRASHCHENIYA', 'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_THEME_OBRASHCHENIYA'), 'type' => 'entity_selector',
                'params' => $this->getEntitySelectorParams($this->getCrmThemeAppeals(), 'iblock-theme-appeals', "N")],
            ['id' => 'UF_CRM_1615483178917', 'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_1615483178917'), 'type' => 'list', 'items' => self::KOD_USLUGI_ARRAY],
            ['id' => 'SOURCE_ID', 'name' => Loc::getMessage('DEAL_GRADES_SOURCE_ID'), 'type' => 'list', 'items' => $this->getSourceIds()],
            ['id' => 'ASSIGNED_BY_ID', 'name' => Loc::getMessage('DEAL_GRADES_ASSIGNED_FIO'), 'type' => 'entity_selector',
                'params' => [
                    'dialogOptions' => [
                        'context' => 'filter',
                        'entities' => [['id' => 'user']]
                    ]
                ]
            ],
        ];
    }

    private function getSourceIds()
    {
        $sourceList = StatusTable::getList([
            "filter" => [
                "=ENTITY_ID" => StatusTable::ENTITY_ID_SOURCE
            ],
            "select" => [
                "STATUS_ID",
                "NAME"
            ],
            'cache' => [
                'ttl' => 604800,
                'cache_joins' => true,
            ]
        ]);

        $result = [];

        while ($sourceData = $sourceList->fetch()) {
            $result[$sourceData["STATUS_ID"]] = $sourceData["NAME"];
        }

        return $result;
    }

    private function getEntitySelectorParams(array $items, string $tabId, string $multiple = "Y"): array
    {
        return [
            'multiple' => $multiple,
            'dialogOptions' => [
                'items' => $items,
                'tabs' => [['id' => $tabId, 'title' => $tabId]]
            ],
        ];
    }

    protected function getUserDepartments()
    {
        if (!Loader::includeModule('iblock')) {
            return [];
        }

        $iblockDepartment = Option::get('intranet', 'iblock_structure');
        $sectionList = SectionTable::getList([
            "filter" => [
                "=IBLOCK_ID" => $iblockDepartment,
                "=ACTIVE" => "Y"
            ],
            "select" => [
                "ID",
                "NAME"
            ]
        ]);

        return self::formatThemeElements($sectionList, 'iblock-departments');
    }

    protected function getCrmThemeAppeals(): array
    {
        if (!Loader::includeModule('iblock')) {
            return [];
        }

        $userFieldData = UserFieldTable::getList([
            "filter" => [
                "=FIELD_NAME" => "UF_CRM_THEME_OBRASHCHENIYA",
                "=ENTITY_ID" => DealTable::getUfId()
            ],
            "select" => [
                "SETTINGS"
            ]
        ])->fetch();

        if (!empty($userFieldData)) {
            $userFieldIblockId = $userFieldData["SETTINGS"]["IBLOCK_ID"];

            if (!empty($userFieldIblockId)) {
                $themeList = ElementTable::getList([
                    "order" => ["ID" => "DESC"],
                    'filter' => [
                        "=IBLOCK_ID" => $userFieldIblockId,
                        "=ACTIVE" => "Y"
                    ],
                    'select' => [
                        "NAME",
                        "ID"
                    ],
                    'cache' => [
                        'ttl' => 300,
                        'cache_joins' => true,
                    ]
                ]);

                return self::formatThemeElements($themeList, "iblock-theme-appeals");
            }
        }

        return [];
    }

    /**
     *
     * @param Result $dealList The deal list.
     *
     * @return array
     */
    private static function formatThemeElements(Result $themeList, $tabId): array
    {
        $formattedThemes = [];

        while ($themeData = $themeList->fetch()) {
            $formattedTheme = [
                'id' => $themeData['ID'],
                'entityId' => $tabId,
                'title' => $themeData["NAME"],
                'avatar' => '',
                'contextSort' => time(),
                'tabs' => $tabId,
            ];

            $formattedThemes[] = $formattedTheme;
        }

        return $formattedThemes;
    }

    /**
     * @return PageNavigation
     * get grid pagination
     */
    private function getGridNavigation(): PageNavigation
    {
        $navParams = $this->arResult['GRID_OPTIONS']->GetNavParams();

        $pager = new PageNavigation(self::PAGE_NAVIGATION_ID);
        $pager->allowAllRecords(true)
            ->setPageSize($navParams['nPageSize'])
            ->setPageSizes($this->arResult['PAGE_SIZE'])
            ->initFromUri();
        //$pager->setPageSize($navParams['nPageSize']);
        //$pager->initFromUri();
        //$currentPage = $this->request->get(self::PAGE_NAVIGATION_ID) ?? 1;
        //$currentPage = preg_replace('/[^0-9]/', '', $currentPage);
        //$pager->setCurrentPage($currentPage);

        return $pager;
    }

    /**
     * @return array[]
     * get grid columns
     */
    private function getGridColumns(): array
    {
        return [
            ['id' => 'ID', 'name' => Loc::getMessage('DEAL_GRADES_ID'), 'default' => true],
            ['id' => 'UF_CLIENT_GRADE_DATE', 'name' => Loc::getMessage('DEAL_GRADES_CLIENT_RESPONSE_DATE'), 'default' => true],
            ['id' => 'UF_CLIENT_GRADE', 'name' => Loc::getMessage('DEAL_GRADES_CLIENT_GRADE_NUMBER'), 'default' => true],
            ['id' => 'UF_CUSTOMER_COMMENT', 'name' => Loc::getMessage('DEAL_GRADES_COMMENT_CLIENT'), 'default' => true],
            ['id' => 'UF_CRM_THEME_OBRASHCHENIYA', 'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_THEME_OBRASHCHENIYA'), 'default' => true],
            ['id' => 'UF_CRM_1615483178917', 'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_1615483178917'), 'default' => true],
            ['id' => 'SOURCE_ID', 'name' => Loc::getMessage('DEAL_GRADES_SOURCE_ID'), 'default' => true],
            ['id' => 'ASSIGNED_FIO', 'name' => Loc::getMessage('DEAL_GRADES_ASSIGNED_FIO'), 'default' => true],
        ];
    }

    /**
     * @return array
     * get grid id and grid columns
     */
    private function getGrid(): array
    {
        $gridId = $this->getGridId();
        $columns = $this->getGridColumns();

        return [
            'GRID_ID' => $gridId,
            'COLUMNS' => $columns,
        ];
    }

    /**
     * @return void
     * set grid options
     */
    private function prepareGridOptions(): void
    {
        $gridId = $this->getGridId();

        $this->arResult['GRID_OPTIONS'] = new GridOptions($gridId);
    }

    /**
     * @return array
     * get rows for grid
     */
    private function createGridRows(array $params = []): array
    {
        $rows = [];

        $dealList = DealTable::getList($params);
        while ($deal = $dealList->fetch()) {
            $assignedId = $deal['ASSIGNED_BY_ID'];
            $elementTheme = $this->getElementTable([$deal['UF_CRM_THEME_OBRASHCHENIYA']]);
            $elementThemeName = !empty($elementTheme) ? array_values($elementTheme)[0] : '';

            $dealController = new DealController();
            $elementSourceIdName = $dealController::getSourceName($deal['SOURCE_ID']);

            $userService = new UserService();
            $fio = $userService::getUserByIdDataFIO($assignedId);

            $rows[] = [
                'data' => [
                    'ID' => $deal['ID'],
                    'UF_CLIENT_GRADE_DATE' => $deal['UF_CLIENT_GRADE_DATE'],
                    'UF_CLIENT_GRADE' => $deal['UF_CLIENT_GRADE'],
                    //'UF_CUSTOMER_COMMENT' => $deal['UF_CUSTOMER_COMMENT'],
                    'UF_CUSTOMER_COMMENT' => !empty($deal['UF_CUSTOMER_COMMENT'])
                        ? (string)$deal['UF_CUSTOMER_COMMENT']
                        : '',
                    'UF_CRM_THEME_OBRASHCHENIYA' => $elementThemeName,
                    'UF_CRM_1615483178917' => $deal['UF_CRM_1615483178917'],
                    'SOURCE_ID' => $elementSourceIdName,
                    'ASSIGNED_FIO' => $fio,
                ],
            ];
        }

        return $rows;
    }

    /**
     * @return string
     * get grid id
     */
    private function getGridId(): string
    {
        return self::GRID_ID;
    }

    /**
     * @return string
     * get filter id
     */
    private function getFilterId(): string
    {
        return self::FILTER_ID;
    }

    /**
     * @throws SystemException
     * @throws ArgumentException
     */
    public function downloadAutoInfoExcelAction($data, $fieldNames)
    {
        if ($data == 'export') {
            $filter = $this->getFilter();

            $result = $this->exportData($fieldNames, $filter);
        }

        return $result;
    }

    /**
     * @param $headers
     * @param $filter
     * @return string
     * @throws ArgumentException
     * @throws SystemException
     */
    public function exportData($headers, $filter): array
    {
        $this->prepareGridOptions();

        if (empty($filter)) {
            // Если фильтр пустой, применяем значения по умолчанию
            $filter2 = [
                "=CATEGORY_ID" => 0,
                "!UF_CLIENT_GRADE_DATE" => false,
                "UF_CLIENT_GRADE" => [1, 2, 3, 4, 5],
                //"!UF_CUSTOMER_COMMENT" => false,
                "SOURCE_ID" => [3, 8],
            ];

        } else {
            // Если фильтр не пустой, используем его
            $filter2 = $filter;  // Тут фильтр приходит из других данных, например, запроса

        }
        // Обработка строк с данным фильтром
        $fieldData = $this->arResult['ROWS'] = $this->createGridRows([
            'filter' => $filter2,
            'order' => ['ID' => 'desc'],
            'select' => $this->getGradeFields(),
        ]);

        $defaulColumns = $this->arResult['GRID_OPTIONS']->getUsedColumns(array_column($this->getGridColumns(), 'id'));

        $resultArray = array_map(function($item) {
            return $item['data'];
        }, $fieldData);

        $book = 'Сбор обратной связи клиента при очном обслуживании за';

        $dirPath = $_SERVER['DOCUMENT_ROOT'] . '/upload/face.to.face.service.report.ul/';

        if (!Directory::isDirectoryExists($dirPath)) {
            Directory::createDirectory($dirPath);
        }

        $fileBaseName = $book . ' ' . date('d-m-Y H:i:s') . '.xlsx';
        $filePath = '/upload/face.to.face.service.report.ul/' . $fileBaseName;
        $filename = $dirPath . $fileBaseName;

        $writer = new XLSXWriter();
        $writer->setAuthor('УЭС');

        $headers = array_fill_keys(array_values($headers), 'string');

        $writer->writeSheetHeader(
            $book,
            $headers,
            $col_options = [
                'widths' => [30, 45, 30, 30, 20, 30, 30],
                'height' => 33,
                'font-size' => 9,
                'font-style' => 'bold',
                'halign' => 'center',
                'valign' => 'center',
            ]
        );

        foreach ($resultArray as &$row) {
            foreach ($row as $key => &$data) {
                if ($key === 'UF_CUSTOMER_COMMENT') {
                    $data = !empty($data) ? (string)$data : '';
                    continue;
                }

                if (is_object($data)) {
                    if (method_exists($data, 'format')) {
                        $data = $data->format('Y-m-d H:i:s');
                    }
                }
            }

            $writer->writeSheetRow(
                $book,
                $row,
                [
                    'halign' => 'center',
                    'valign' => 'center',
                    'wrap_text' => true
                ]
            );

            unset($data);
        }
        unset($row);

        $writer->writeToFile($filename);

        $param['STATUS'] = 'FINISH';
        $param['URL'] = $filePath;
        //$param['FILE_NAME'] = end(explode('/', $param['URL']));
        $param['FILE_NAME'] = basename($param['URL']);

        return $param;
    }

    /**
     * @param array $ID
     * @return array
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getElementTable(array $ID = []): array
    {
        $result = [];
        if (empty($ID))
            return $result;

        $rowListElements = ElementTable::getList([
            'order' => ['ID' => 'DESC'],
            'filter' => [
                '=ACTIVE' => 'Y',
                'ID' => $ID
            ],
            'select' => ['ID', 'NAME'],
            'cache' => [
                'ttl' => 86000,
                'cache_joins' => true,
            ]
        ]);
        while ($res = $rowListElements->fetch()) {
            $result[$res['ID']] = $res['NAME'];
        }
        return $result;
    }
}
