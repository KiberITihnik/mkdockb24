<?php

namespace Local\Components\Bit\GradeList;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Crm\Relation\EntityRelationTable;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Timeline\Entity\TimelineTable;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Data\Cache;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\Loader;
use Bitrix\Crm\DealTable;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\Date;
use Bitrix\Tasks\TaskTable;
use CComponentEngine;
use CCrmOwnerType;
use Exception;
use JsonException;
use Bitrix\Main\Grid\Options as GridOptions;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\UI\Filter\Options as FilterOptions;
use Bitrix\Main\UI\PageNavigation;
use Bitrix\Main\Config\Option;
use Bitrix\Main\UserTable;
use Bitrix\Main\UI\Filter\Type;
use Bitrix\Main\ORM\Query\Result;
use Lib\XLSXWriter;
use Lib\Intranet\CustomCIntranetUtils;
use Local\Service\RabbitMQ\Producer\RabbitMQProducer;

Loc::loadMessages(__FILE__);

class DealReportComponent extends \CBitrixComponent implements Controllerable
{
    public const GRID_ID = 'grades_grid';
    public const FILTER_ID = 'grades_filter';
    public const PAGE_NAVIGATION_ID = 'grades_grid_navigation';

    /**
     * @var array|string[]
     * array of non-standard filter fields and their transformations
     */
    private array $fieldMappings = [
        'RESPONSIBLE_HEAD'
    ];
    private static array $fieldMappingsNumber = [
        'Вопрос решен' => 5,
        'Вопрос решен частично' => 3,
        'Вопрос не решен' => 1
    ];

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
            $this->arResult['ROWS'] = [];
            $this->arResult['GRADE_COUNT'] = 0;
        } else {
            $this->arResult['ROWS'] = $this->createGridRows([
                'filter' => $filter,
                'order' => ['ID' => 'desc'],
                'select' => $this->getGradeFields(),
                'limit' => $this->arResult['PAGINATION']->getLimit(),
                'offset' => $this->arResult['PAGINATION']->getOffset(),
                'count_total' => true,
                'cache' => ['ttl' => 3600, 'cache_joins' => true],
                'runtime' => [
                    new Reference(
                        'RELATION',
                        EntityRelationTable::class,
                        ['=this.ID' => 'ref.DST_ENTITY_ID', '2' => 'ref.DST_ENTITY_TYPE_ID']
                    )
                ]
            ]);
            $this->arResult['GRADE_COUNT'] =  $this->arResult['ROWS_COUNT'];
        }

        $this->includeComponentTemplate();
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    protected function getDealCount($filter)
    {
        $cacheTime = $this->arParams['CACHE_TIME'];
        $cacheId = 'deal_count_' . md5(serialize($filter));
        $cacheDir = '/deal_count/';

        $cache = Cache::createInstance();

        if ($cache->initCache($cacheTime, $cacheId, $cacheDir)) {
            $result = $cache->getVars();
        } elseif ($cache->startDataCache()) {
            $nonStandardFilters = array_intersect_key($filter, array_flip($this->fieldMappings));
            $filter = array_diff_key($filter, $nonStandardFilters);

            $dealList = DealTable::getList([
                'filter' => $filter,
                'select' => ["ID"],
                "cache" => ["ttl" => 3600, "cache_joins" => true],
                "runtime" => [
                    new Reference(
                        "RELATION",
                        EntityRelationTable::class,
                        ['=this.ID' => 'ref.SRC_ENTITY_ID']
                    )
                ]
            ]);

            $result = [];
            while ($entry = $dealList->fetch()) {
                if ($this->applyNonStandardFilters($entry, $nonStandardFilters)) {
                    continue;
                }
                $result[$entry["ID"]] = 1;
            }
            $result = count($result);

            $cache->endDataCache($result);
        }

        return $result;
    }

    private function applyNonStandardFilters(array $entry, array $filters): bool
    {
        if (empty($filters)) {
            return false;
        }

        $assignedManagers = $this->getUserManager($entry["ASSIGNED_BY_ID"]);
        return !in_array($filters["RESPONSIBLE_HEAD"], $assignedManagers);
    }

    /**
     * @return array
     */
    private function getFilter(): array
    {
        $filterOption = new FilterOptions($this->getFilterId());
        $filterData = $filterOption->getFilter();
        file_put_contents('/home/bitrix/www/local/log/rabbitmq/grade.list/getFilter.log', print_r($filterData, true) . PHP_EOL, FILE_APPEND);
        file_put_contents('/home/bitrix/www/local/log/rabbitmq/grade.list/getOptions.log', print_r($filterOption->getOptions(), true) . PHP_EOL, FILE_APPEND);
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

        if (isset($filterPrepared['RELATION.SRC_ENTITY_ID'])) {
            $this->applyDynamicEntityFilter($filterPrepared);
        }

        $filterPrepared['=CATEGORY_ID'] = $dealDefaultCategoryId;
        $filterPrepared['!UF_CLIENT_GRADE'] = false;

        return $filterPrepared;
    }

    private function applyDynamicEntityFilter(array &$filterPrepared)
    {
        $filterPrepared["RELATION.SRC_ENTITY_ID"] = explode("_", $filterPrepared["RELATION.SRC_ENTITY_ID"])[1];
        $filterPrepared['RELATION.DST_ENTITY_TYPE_ID'] = CCrmOwnerType::Deal;

        $elsEntityData = \Bitrix\Crm\Model\Dynamic\TypeTable::getList([
            "filter" => ["=NAME" => "ELSSP"],
            "select" => ["ENTITY_TYPE_ID"]
        ])->fetch();

        if ($elsEntityData) {
            $elsEntityTypeId = $elsEntityData["ENTITY_TYPE_ID"];
            $filterPrepared['RELATION.SRC_ENTITY_TYPE_ID'] = $elsEntityTypeId;
        }
    }

    /**
     * @return string[]
     * get deal fields for select
     */
    private function getGradeFields(): array
    {
        return [
            "ASSIGNED_BY_NAME" => "ASSIGNED_BY.NAME",
            "ASSIGNED_BY_SECOND_NAME" => "ASSIGNED_BY.SECOND_NAME",
            "ASSIGNED_BY_LAST_NAME" => "ASSIGNED_BY.LAST_NAME",
            "ASSIGNED_BY_DEPARTMENT" => "ASSIGNED_BY.UF_DEPARTMENT",
            "ID",
            "CLOSEDATE",
            "UF_CLIENT_GRADE_DATE",
            "UF_CLIENT_GRADE",
            "UF_CUSTOMER_COMMENT",
            "ASSIGNED_BY_ID",
            "RELATION.SRC_ENTITY_ID",
            "RELATION.SRC_ENTITY_TYPE_ID",
            "RELATION.DST_ENTITY_TYPE_ID",
            "UF_CRM_1615483178917",
            "UF_CRM_GROUP_THEME",
            "UF_CRM_THEME_OBRASHCHENIYA",
            "SOURCE_ID",
            "UF_CRM_1614588720886",
        ];
    }

    /**
     * @return array[]
     * get fields for filter
     */
    private function getFilterFields(): array
    {
        return [
            [
                'id' => 'CLOSEDATE',
                'name' => Loc::getMessage('DEAL_GRADES_RESPONSE_DATE'),
                'type' => 'date',
                'default' => true
            ],
            [
                'id' => 'UF_CLIENT_GRADE_DATE',
                'name' => Loc::getMessage('DEAL_GRADES_CLIENT_RESPONSE_DATE'),
                'type' => 'date',
                'default' => true
            ],
            [
                'id' => 'UF_CLIENT_GRADE',
                'name' => Loc::getMessage('DEAL_GRADES_CLIENT_GRADE'),
                'type' => 'list',
                'items' => $this->getGradeListItems()
            ],
            [
                'id' => 'UF_CRM_1615483178917',
                'name' => 'Код услуги',
                'type' => 'list',
                'items' => $this->getGradeListItemsUslug(),
                'params' => array(
                    'multiple' => 'Y'
                ),
            ],
            [
                'id' => 'UF_CRM_GROUP_THEME',
                'name' => 'Группа тем',
                'type' => 'entity_selector',
                'params' => $this->getEntitySelectorParams($this->getGroupThemes(), 'iblock-theme-group', "N")
            ],
            [
                'id' => 'UF_CRM_THEME_OBRASHCHENIYA',
                'name' => 'Тема обращения',
                'type' => 'entity_selector',
                'params' => $this->getEntitySelectorParams($this->getCrmThemeAppeals(), 'iblock-theme-appeals', "N")
            ],
            ['id' => 'SOURCE_ID', 'name' => 'Источник', 'type' => 'list', 'items' => $this->getSourceIds()],
            ['id' => 'UF_CRM_1614588720886', 'name' => 'Лицевой счет', 'type' => 'string'],
            $this->getElsFilterParams(),
            [
                'id' => 'ASSIGNED_BY.UF_DEPARTMENT',
                'name' => 'Структурное подразделение ответственного по обращению',
                'type' => 'entity_selector',
                'params' => $this->getEntitySelectorParams($this->getUserDepartments(), 'iblock-departments')
            ],
            [
                'id' => 'RESPONSIBLE_HEAD',
                'name' => 'Руководитель ответственного по обращению.',
                'type' => 'entity_selector',
                'params' => [
                    'dialogOptions' => [
                        'context' => 'filter',
                        'entities' => [
                            [
                                'id' => 'user',
                                'options' => [
                                    'inviteEmployeeLink' => false
                                ],
                            ]
                        ]
                    ],
                ],
            ],
        ];
    }

    private function getSourceIds() {
        $sourceList = \Bitrix\Crm\StatusTable::getList([
            "filter" => [
                "=ENTITY_ID" => \Bitrix\Crm\StatusTable::ENTITY_ID_SOURCE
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

    private function getGradeListItemsUslug()
    {
        $userFieldId = 'UF_CRM_1614705167584';
        $result = [];
        $userField = \Bitrix\Main\UserFieldTable::getList([
            'filter' => ['FIELD_NAME' => $userFieldId],
        ])->fetch();

        if ($userField) {
            $dbEnums = \CUserFieldEnum::GetList(
                array(),
                array('USER_FIELD_ID' => $userField['ID'])
            );
            while ($enumValue = $dbEnums->fetch()) {
                $result[$enumValue['VALUE']] = $enumValue['VALUE'];
            }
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

    private function getGradeListItems(): array
    {
        return [
            "Вопрос не решен" => "Вопрос не решен",
            "Вопрос решен" => "Вопрос решен",
            "Вопрос решен частично" => "Вопрос решен частично",
        ];
    }

    protected function getElsFilterParams()
    {
        $elsEntityData = \Bitrix\Crm\Model\Dynamic\TypeTable::getList([
            "filter" => [
                "=NAME" => "ELSSP"
            ],
            "select" => [
                "ENTITY_TYPE_ID"
            ]
        ])->fetch();

        if (empty($elsEntityData)) {
            return [];
        }

        $elsEntityTypeId = $elsEntityData["ENTITY_TYPE_ID"];
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory($elsEntityTypeId);

        return [
            'id' => 'RELATION.SRC_ENTITY_ID',
            'name' => 'ЕЛС',
            'type' => 'dest_selector',
            'params' => [
                'enableCrm' => 'Y',
                'enableCrmDynamics' => [$elsEntityTypeId => 'Y'],
                'addTabCrmDynamics' => [$elsEntityTypeId => 'Y'],
                'crmDynamicTitles' => [
                    str_replace(
                        'DYNAMIC_',
                        'DYNAMICS_',
                        $factory->getEntityName()
                    ) => $factory->getEntityDescription(),
                ],
                'enableSonetgroups' => 'N',
                'enableUsers' => 'N',
                'useClientDatabase' => 'N',
                'enableAll' => 'N',
                'enableDepartments' => 'N',
            ]
        ];
    }

    protected function getGroupThemes()
    {
        if (!Loader::includeModule('iblock')) {
            return [];
        }

        $userFieldData = \Bitrix\Main\UserFieldTable::getList([
            "filter" => [
                "=FIELD_NAME" => "UF_CRM_GROUP_THEME",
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

                return self::formatThemeElements($themeList, 'iblock-theme-group');
            }
        }

        return [];
    }

    protected function getUserDepartments()
    {
        if (!Loader::includeModule('iblock')) {
            return [];
        }

        $iblockDepartment = Option::get('intranet', 'iblock_structure');
        $sectionList = \Bitrix\Iblock\SectionTable::getList([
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

        $userFieldData = \Bitrix\Main\UserFieldTable::getList([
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
     * @param \Bitrix\Main\ORM\Query\Result $dealList The deal list.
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
     * @return \Bitrix\Main\UI\PageNavigation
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
            [
                'id' => 'TITLE',
                'name' => Loc::getMessage('DEAL_GRADES_ID'),
                'default' => true,
            ],
            [
                'id' => 'ASSIGNED_FIO',
                'name' => Loc::getMessage('DEAL_GRADES_ASSIGNED_FIO'),
                'default' => true,
            ],
            [
                'id' => 'RESPONSE_DATE',
                'name' => Loc::getMessage('DEAL_GRADES_RESPONSE_DATE'),
                'default' => true,
            ],
            [
                'id' => 'CLIENT_RESPONSE_DATE',
                'name' => Loc::getMessage('DEAL_GRADES_CLIENT_RESPONSE_DATE'),
                'default' => true,
            ],
            [
                'id' => 'CLIENT_GRADE',
                'name' => Loc::getMessage('DEAL_GRADES_CLIENT_GRADE'),
                'default' => true,
            ],
            [
                'id' => 'CLIENT_GRADE_NUMBER',
                'name' => Loc::getMessage('DEAL_GRADES_CLIENT_GRADE_NUMBER'),
                'default' => true,
            ],
            [
                'id' => 'COMMENT',
                'name' => Loc::getMessage('DEAL_GRADES_COMMENT'),
                'default' => true,
            ],
            [
                'id' => 'COMMENT_OPER',
                'name' => Loc::getMessage('DEAL_GRADES_COMMENT_OPER'),
                'default' => true,
            ],
            [
                'id' => 'UF_CRM_1615483178917',
                'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_1615483178917'),
                'default' => true,
            ],
            [
                'id' => 'UF_CRM_GROUP_THEME',
                'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_GROUP_THEME'),
                'default' => true,
            ],
            [
                'id' => 'UF_CRM_THEME_OBRASHCHENIYA',
                'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_THEME_OBRASHCHENIYA'),
                'default' => true,
            ],
            [
                'id' => 'SOURCE_ID',
                'name' => Loc::getMessage('DEAL_GRADES_SOURCE_ID'),
                'default' => true,
            ],
            [
                'id' => 'UF_CRM_1614588720886',
                'name' => Loc::getMessage('DEAL_GRADES_UF_CRM_1614588720886'),
                'default' => true,
            ],
            [
                'id' => 'RELATION',
                'name' => Loc::getMessage('DEAL_GRADES_RELATION'),
                'default' => true,
            ],
            [
                'id' => 'ASSIGNED_BY_UF_DEPARTMENT',
                'name' => Loc::getMessage('DEAL_GRADES_ASSIGNED_BY_UF_DEPARTMENT'),
                'default' => true,
            ],
            [
                'id' => 'RESPONSIBLE_HEAD',
                'name' => Loc::getMessage('DEAL_GRADES_RESPONSIBLE_HEAD'),
                'default' => true,
            ],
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
    private function createGridRows(array $params = [], $page = true): array
    {
        if (!empty($this->arParams["CACHE_TIME"])) {
            $cacheTime = $this->arParams["CACHE_TIME"];
        } else {
            $cacheTime = 3600;
        }

        $currentPage = preg_replace('/[^0-9]/', '', ($this->request->get(self::PAGE_NAVIGATION_ID) ?? 1));
        $cacheId = 'grid_rows_' . $currentPage . '_' . md5(serialize($params));
        $cacheDir = '/grid_rows/';

        $cache = Cache::createInstance();

        if ($cache->initCache($cacheTime, $cacheId, $cacheDir)) {
            $rows = $cache->getVars();
        } elseif ($cache->startDataCache()) {
            $filter = (array)$params["filter"];
            $nonStandardFilters = array_intersect_key($filter, array_flip($this->fieldMappings));
            $params["filter"] = array_diff_key($filter, $nonStandardFilters);

            // Получаем фильтры по дате
            $dateFromFilter = null;
            $dateToFilter = null;
            if($filter['>=UF_CLIENT_GRADE_DATE'])
                $dateFromFilter = $filter['>=UF_CLIENT_GRADE_DATE'];
            if($filter['<=UF_CLIENT_GRADE_DATE'])
                $dateToFilter = $filter['<=UF_CLIENT_GRADE_DATE'];


            $dealList = DealTable::getList($params);
            $rows = $response = $commentTimeline = $commentTimeline2 = [];
            while ($entry = $dealList->fetch()) {
                if ($this->applyNonStandardFilters($entry, $nonStandardFilters)) {
                    continue;
                }

                if(!$response[$entry['ID']]){
                    $response[$entry['ID']] = $this->DeaTask($entry['ID']);
                }

                $viewUrl = CComponentEngine::makePathFromTemplate(
                    '/crm/deal/details/#deal_id#/',
                    ['deal_id' => $entry['ID']]
                );

                $elementTheme = $this->getElementTable([$entry['UF_CRM_GROUP_THEME'], $entry['UF_CRM_THEME_OBRASHCHENIYA']]);
                $els = '';
                if($entry['CRM_DEAL_RELATION_SRC_ENTITY_TYPE_ID']){
                    $els = \Bitrix\Crm\Service\Container::getInstance()->getFactory($entry['CRM_DEAL_RELATION_SRC_ENTITY_TYPE_ID'])->getItem($entry['CRM_DEAL_RELATION_SRC_ENTITY_ID']);
                }

                $userId = $response[$entry['ID']]['ID'] ?? $entry["ASSIGNED_BY_ID"];
                $userDepartment = CustomCIntranetUtils::GetUserDepartments($userId);
                $assignedManagers = CustomCIntranetUtils::GetDepartmentManager($userDepartment, $userId, true);

//                $textCommentAll = '<b>Дата создания оценки:</b> '.(($entry["UF_CLIENT_GRADE_DATE"] instanceof Bitrix\Main\Type\Date) ? $entry["UF_CLIENT_GRADE_DATE"]->toString() : $entry["UF_CLIENT_GRADE_DATE"]).'<br><b>Оценка:</b> '.$entry["UF_CLIENT_GRADE"].'<br><b>Комментарий:</b> '.$entry["UF_CUSTOMER_COMMENT"];
                $textCommentAll = '';

                if(!$commentTimeline[$entry['ID']]){
                    $commentTimeline[$entry['ID']] = $this->getTimeline($entry['ID']);
                }

                foreach ($commentTimeline[$entry['ID']] as $index => $commentTimelineItem) {
                    if(stripos($commentTimelineItem['COMMENT'], 'Дата создания оценки') !== false && $index > 0 && $textCommentAll == ''){
                        $infa = $commentTimeline[$entry['ID']][$index-1];
//                        $textCommentAll = $commentTimeline[$entry['ID']][$index-1]['COMMENT'];
                        $textCommentAll = 'Дата ответа: '.(($infa["CREATED"] instanceof Date) ? $infa["CREATED"]->toString() : $infa["CREATED"]).'<br>Автор: '.$infa["CRM_TIMELINE_ENTITY_TIMELINE_USER_LAST_NAME"].' '.$infa["CRM_TIMELINE_ENTITY_TIMELINE_USER_NAME"].'<br>Комментарий: '.$infa["COMMENT"];;
                    }
                    if(stripos($commentTimelineItem['COMMENT'], 'Дата создания оценки') !== false){
                        $commentTimeline2[$entry['ID']][$commentTimelineItem['ID']] = $commentTimelineItem;
                    }
                }

                $rows[$entry['ID']] = [
                    'id' => $entry['ID'],
                    'data' => [
                        "TITLE" => $entry['ID'],
                        "ASSIGNED_FIO" => $response[$entry['ID']]['NAME'] ?? ($entry["ASSIGNED_BY_LAST_NAME"] . " " . $entry["ASSIGNED_BY_NAME"] . " " . $entry["ASSIGNED_BY_SECOND_NAME"]),
                        "CLIENT_GRADE" => $entry["UF_CLIENT_GRADE"],
                        "CLIENT_GRADE_NUMBER" => self::$fieldMappingsNumber[$entry["UF_CLIENT_GRADE"]],
                        "COMMENT" => $entry["UF_CUSTOMER_COMMENT"],
                        "COMMENT_OPER" => $entry['UF_CLIENT_GRADE'] !== 'Вопрос решен' ? $textCommentAll : "",
                        "CLIENT_RESPONSE_DATE" => ($entry["UF_CLIENT_GRADE_DATE"] instanceof Date) ? $entry["UF_CLIENT_GRADE_DATE"]->toString() : $entry["UF_CLIENT_GRADE_DATE"],
                        "RESPONSE_DATE" => ($entry["CLOSEDATE"] instanceof Date) ? $entry["CLOSEDATE"]->toString() : '',
                        "UF_CRM_1615483178917" => $entry['UF_CRM_1615483178917'],
                        "UF_CRM_GROUP_THEME" => $elementTheme[$entry['UF_CRM_GROUP_THEME']] ?? '',
                        "UF_CRM_THEME_OBRASHCHENIYA" => $elementTheme[$entry['UF_CRM_THEME_OBRASHCHENIYA']] ?? '',
                        "SOURCE_ID" => $this->getSourceIds()[$entry['SOURCE_ID']] ?? '',
                        "UF_CRM_1614588720886" => $entry['UF_CRM_1614588720886'],
                        "RELATION" => $els ? $els->getTitle() : '',
                        "ASSIGNED_BY_UF_DEPARTMENT" => implode('<br>', array_column($this->getDepartmentCustom($userDepartment), 'NAME')),
                        "RESPONSIBLE_HEAD" => current($assignedManagers)['LAST_NAME']." ".current($assignedManagers)['NAME'],
                    ],
                    'columns' => [
                        'TITLE' => '<a href="' . $viewUrl . '" target="_self">' . $entry['ID'] . '</a>',
                    ],
                ];
            }
            if($page === true){
                $this->arResult['PAGINATION']->setRecordCount($dealList->getCount());
                $this->arResult['ROWS_COUNT'] = $dealList->getCount();
            }
            $newsRows = $textCommentAll = [];
            foreach($commentTimeline2 as $dealId => $item){
                if(count($item) > 1){
                    foreach ($commentTimeline[$dealId] as $index => $commentTimelineItem) {
                        if(stripos($commentTimelineItem['COMMENT'], 'Дата создания оценки') !== false && $index > 0){
                            $infa = $commentTimeline[$dealId][$index-1];
                            $textCommentAll[$commentTimelineItem['ID']] = 'Дата ответа: '.(($infa["CREATED"] instanceof Bitrix\Main\Type\Date) ? $infa["CREATED"]->toString() : $infa["CREATED"]).'<br>Автор: '.$infa["CRM_TIMELINE_ENTITY_TIMELINE_USER_LAST_NAME"].' '.$infa["CRM_TIMELINE_ENTITY_TIMELINE_USER_NAME"].'<br>Комментарий: '.$infa["COMMENT"];;
                        }
                    }
                    $newElement = $rows[$dealId];
                    foreach ($item as $id => $comment) {
                        $comment['COMMENT'] = preg_replace('/\[\/?[A-Z]+\]/i', '', html_entity_decode($comment['COMMENT']));
                        $comment['COMMENT'] = str_replace("\xC2\xA0", ' ', $comment['COMMENT']); // Удаляем неразрывные пробелы
                        $comment['COMMENT'] = str_replace('&nbsp;', ' ', $comment['COMMENT']); // На всякий случай, если есть разные форматы
                        $comment['COMMENT'] = preg_replace('/\s+/', ' ', strip_tags(trim($comment['COMMENT'])));
                        preg_match('/Дата создания оценки:\s*(.*?)\s*Оценка:\s*(.*?)\s*Комментарий:\s*(.*)/', $comment['COMMENT'], $matches);

                        if (!empty($matches[1])) {
                            $commentDate = trim($matches[1]);
                            
                            $passesDateFilter = $this->checkDateRangeFilter($commentDate, $dateFromFilter, $dateToFilter);

                            if ($passesDateFilter) {
                                $newElement['data']['COMMENT'] = trim($matches[3]);
                                $newElement['data']['CLIENT_RESPONSE_DATE'] = $commentDate;
                                $newElement['data']['CLIENT_GRADE'] = trim($matches[2]);
                                $newElement['data']['CLIENT_GRADE_NUMBER'] = self::$fieldMappingsNumber[trim($matches[2])] ?? '';
                                $newElement['data']['COMMENT_OPER'] = $textCommentAll[$id] ?? '';

                                $newsRows[] = $newElement;
                            }
                        }

                    }
                    unset($rows[$dealId]);
                }
            }
            $rows = array_merge($rows, $newsRows);
            $cache->endDataCache($rows);
        }

        return $rows;
    }

    private function checkDateRangeFilter($dateString, $dateFrom, $dateTo): bool
    {
        try {
            $commentDate = new \DateTime($dateString);

            // Если есть фильтр "от" - проверяем
            if ($dateFrom) {
                $fromDate = new \DateTime($dateFrom);
                if ($commentDate < $fromDate) {
                    return false;
                }
            }

            // Если есть фильтр "до" - проверяем
            if ($dateTo) {
                $toDate = new \DateTime($dateTo);
                if ($commentDate > $toDate) {
                    return false;
                }
            }

            return true;
        } catch (\Exception $e) {
            return true;
        }
    }


    private function getUserManager($userId = false)
    {
        $userId = $userId ?? Container::getInstance()->getContext()->getUserId();
        return array_keys(
            CustomCIntranetUtils::GetDepartmentManager(CustomCIntranetUtils::GetUserDepartments($userId), $userId, true)
        );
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
     * @param $data
     * @param $fieldNames
     * @return bool
     * @throws JsonException
     */
    public function exportAction($data, $fieldNames/*, $fieldData*/)
    {
        if ($data == 'export') {
            $currentUser = CurrentUser::get();
            $userEmail = $currentUser->getEmail();

            $filter = $this->getFilter();

            // Инициализация продюсера
            $producer = new RabbitMQProducer();
            $producer->publish(
                [
                    'headers' => $fieldNames,
                    'email_to' => $userEmail,
                    'filter' => $filter
                ]
            );

            $scriptPath = __DIR__ . '/export_handler.php';
            $commandCheck = "pgrep -f 'php.*{$scriptPath}'";
            $output = shell_exec($commandCheck);

            if (empty(trim($output))) {
                $commandRun = "/usr/bin/php {$scriptPath} > /home/bitrix/www/local/log/rabbitmq/grade.list/shell_exec.log &";
                shell_exec($commandRun);
            }

            return true;
        }
        return false;
    }

    /**
     * @param $headers
     * @param $filter
     * @return string
     * @throws ArgumentException
     * @throws SystemException
     */
    public function exportData($headers, $filter): string
    {
        $this->prepareGridOptions();
        $fieldData = $this->createGridRows([
            'filter' => $filter,
            'order' => ['ID' => 'desc'],
            'select' => $this->getGradeFields(),
            'cache' => ['ttl' => 86400, 'cache_joins' => true],
            'runtime' => [
                new Reference(
                    'RELATION',
                    EntityRelationTable::class,
                    ['=this.ID' => 'ref.DST_ENTITY_ID', '2' => 'ref.DST_ENTITY_TYPE_ID']
                )
            ]
        ], false);
        $defaulColumns = $this->arResult['GRID_OPTIONS']->getUsedColumns(array_column($this->getGridColumns(), 'id'));
        foreach (array_column($fieldData, 'data') as $data) {
            $filteredData = array_intersect_key($data, array_flip($defaulColumns));
            $sortedData = array_merge(array_flip($defaulColumns), $filteredData);
            $resultArray[] = $sortedData;
        }

        $book = 'Оценка обращений';

        $dirPath = $_SERVER['DOCUMENT_ROOT'] . '/upload/grade_reports/';

        if (!Directory::isDirectoryExists($dirPath)) {
            Directory::createDirectory($dirPath);
        }

        $fileBaseName = $book . ' ' . date('d-m-Y H:i:s') . '.xlsx';
        $filePath = '/upload/grade_reports/' . $fileBaseName;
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

        foreach ($resultArray as $row) {
            $writer->writeSheetRow(
                $book,
                $row,
                [
                    'halign' => 'center',
                    'valign' => 'center',
                    'wrap_text' => true
                ]
            );
        }

        $writer->writeToFile($filename);

        return $filePath;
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
        if(empty($ID))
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
        while($res = $rowListElements->fetch()){
            $result[$res['ID']] = $res['NAME'];
        }
        return $result;
    }

    /**
     * @param int $idDeal
     * @return array|void
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     * @throws LoaderException
     */
    private function DeaTask(int $idDeal){
        if(Loader::includeModule('tasks')){
            $taskList = TaskTable::getList([
                'filter' => [
                    '@UF_CRM_TASK' => 'D_' .$idDeal,
                ],
                'select' => [
                    'NAME' => 'RESPONSIBLE.NAME',
                    'LAST_NAME' => 'RESPONSIBLE.LAST_NAME',
                    'RES_ID' => 'RESPONSIBLE.ID',
                ]
            ]);

            if ($taskData = $taskList->fetch()) {
                return ['ID' => $taskData['RES_ID'], 'NAME' => $taskData['LAST_NAME']. ' ' .$taskData['NAME']];
            }
            
        }
    }

    private function getDepartmentCustom(array|int $id)
    {
        $sectionList = \Bitrix\Iblock\SectionTable::getList([
            "filter" => [
                "ID" => $id,
                "=ACTIVE" => "Y"
            ],
            "select" => [
                "NAME"
            ]
        ]);
        return $sectionList->fetchAll();
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getTimeline(int $id){
        $obTimeLineEntity = TimelineTable::getList(array(
            'order' => array("CREATED" => "DESC"),
            'filter' => array('BINDINGS.ENTITY_ID' =>  $id, 'TYPE_ID' => 7/*, "COMMENT" => "%Дата создания оценки%"*/),
            'select' => array("COMMENT", "ID", "CREATED", 'USER.NAME', 'USER.LAST_NAME'),
            'runtime' => [
                new Reference(
                    "USER",
                    UserTable::class,
                    ['=this.AUTHOR_ID' => 'ref.ID']
                )
            ]
        ));
        return $obTimeLineEntity->fetchAll();
    }
}
