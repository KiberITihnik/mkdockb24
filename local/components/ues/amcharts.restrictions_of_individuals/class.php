<?php

use Bitrix\Crm\Service\Container;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Objectify\Collection;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UI\Filter\DateType;
use Bitrix\Main\UI\Filter\Options;
use Bitrix\Main\Application;
use Bitrix\Iblock\Iblock;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true)
{
    die();
}
try {
    if (!Loader::includeModule('crm')) {
        die('Не удалось подключить модуль [crm].');
    }
} catch (LoaderException $e) {
    die($e->getMessage());
}

class AmchartsRestrictionsOfIndividualsComponent extends CBitrixComponent
{
    private const FILTER_ID = 'supertable_charts';
    /** @var string Проверка на самовольное включение ЮЛ */
    private const UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN = 'unauthorized_activation_check_without_shutdown';
    /** @var string Контроль ограничения с повторным отключением */
    private const RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN = 'restriction_control_with_repeated_shutdown';
    /**
     * Идентификатор значения "Подтверждение откл. состояния (не нарушил)"
     * пользовательского поля "UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT".
     */
    private const DID_NOT_VIOLATE_ID = '848';
    /**
     * Идентификатор значения "Произведено повторное откл. (нарушил)"
     * пользовательского поля "UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT".
     */
    private const VIOLATED_ID = '1101';

    /**
     * @return void
     */
    public function executeComponent(): void
    {
        $request = Application::getInstance()->getContext()->getRequest();
        $chart = htmlspecialchars($request->getQuery('chart'));

        $rawChartData = [];
        switch ($chart) {
            case self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN:
                // Получаем значения списка пользовательского поля 'UF_CRM_4_1701427223521'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2391]);
                $childrenData = [];
                while ($enum = $enumList->Fetch()) {
                    $childrenData[intval($enum['ID'])] = [
                        'name' => $enum['VALUE'],
                        'value' => 0
                    ];
                }
                unset($enumList, $enum);
                // Получаем значения списка пользовательского поля 'UF_CRM_4_1701427037236'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2390]);

                $rawChartData = [
                    'name' => 'Всего было заданий',
                    'children' => [],
                ];
                while ($enum = $enumList->Fetch()) {
                    if (intval($enum['ID']) === 750) {
                        $rawChartData['children'][intval($enum['ID'])] = [
                            'name' => $enum['VALUE'],
                            'children' => $childrenData,
                        ];
                    } else {
                        $rawChartData['children'][intval($enum['ID'])] = [
                            'name' => $enum['VALUE'],
                            'value' => 0,
                        ];
                    }
                }
                break;
            case self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN:
                // Получаем значения списка пользовательского поля 'Подключение осуществлено'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2463]);
                $childrenData2463[0] = [
                    'name' => 'Не заполнено',
                    'value' => 0,
                ];
                while ($enum = $enumList->Fetch()) {
                    $childrenData2463[intval($enum['ID'])] = [
                        'name' => $enum['VALUE'],
                        'value' => 0
                    ];
                }
                unset($enumList, $enum);
                // Получаем значения списка пользовательского поля 'Причина, если «Нет»'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2399]);
                $childrenData2399[0] = [
                    'name' => 'Не заполнено',
                    'value' => 0,
                ];
                while ($enum = $enumList->Fetch()) {
                    $childrenData2399[intval($enum['ID'])] = [
                        'name' => $enum['VALUE'],
                        'value' => 0
                    ];
                }
                unset($enumList, $enum);
                // Получаем значения списка пользовательского поля 'Результат выполненной работы'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2464]);
                $rawChartData = [
                    'name' => 'Всего было заданий',
                    'children' => [
                        0 => [
                            'name' => 'Не заполнено',
                            'value' => 0,
                        ]
                    ]
                ];
                while ($enum = $enumList->Fetch()) {
                    $rawChartData['children'][$enum['ID']] = match ($enum['ID']) {
                        self::DID_NOT_VIOLATE_ID => [
                            'name' => $enum['VALUE'],
                            'value' => 0,
                        ],
                        self::VIOLATED_ID => [
                            'name' => $enum['VALUE'],
                            'children' => $childrenData2463
                        ],
                        default => [
                            'name' => $enum['VALUE'],
                            'children' => $childrenData2399
                        ],
                    };
                }
                break;
            default:
                // Получаем значения списка пользовательского поля 'UF_CRM_4_RSTIND_COMMENT_IF_NO'
                $enumList = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => 2431]);
                while ($enum = $enumList->Fetch()) {
                    $rawChartData[intval($enum['ID'])] = [
                        'deals' => 0,
                        'district' => $enum['VALUE'],
                    ];
                }
                break;
        }

        $sptItemsCountTotal = 0;
        $sptItemsCountComplete = 0;
        $filter = $this->getFilterData($chart);
        $select = $this->getSelect($chart);
        if (!empty($filter)) {
            $sptFactory = Container::getInstance()->getFactory(159);
            $sptItems = $sptFactory->getItems(['filter' => $filter, 'select' => $select]);
            switch ($chart) {
                case self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN:
                    foreach ($sptItems as $sptItem) {
                        $sptData = $sptItem->getData();
                        $sptItemsCountTotal++;
                        if (intval($sptData['UF_CRM_4_1701427037236']) === 750) {
                            if (array_key_exists($sptData['UF_CRM_4_1701427223521'], $rawChartData['children'][750]['children'])) {
                                $rawChartData['children'][750]['children'][$sptData['UF_CRM_4_1701427223521']]['value']++;
                            }
                        } elseif (array_key_exists($sptData['UF_CRM_4_1701427037236'], $rawChartData['children'])) {
                            $rawChartData['children'][$sptData['UF_CRM_4_1701427037236']]['value']++;
                        }
                        if ($sptData['STAGE_ID'] === 'DT159_7:SUCCESS') {
                            $sptItemsCountComplete++;
                        }
                    }
                    break;
                case self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN:
                    foreach ($sptItems as $sptItem) {
                        $sptData = $sptItem->getData();
                        $sptItemsCountTotal++;
                        switch ($sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']) {
                            case self::DID_NOT_VIOLATE_ID:
                                $rawChartData['children'][$sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']]['value']++;
                                break;
                            case self::VIOLATED_ID:
                                if (!empty($sptData['UF_CRM_4_RCWRD_CONNECTION_COMPLETED'])) {
                                    $rawChartData['children'][$sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']]['children'][$sptData['UF_CRM_4_RCWRD_CONNECTION_COMPLETED']]['value']++;
                                } else {
                                    $rawChartData['children'][$sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']]['children'][0]['value']++;
                                }
                                break;
                            case null:
                                $rawChartData['children'][0]['value']++;
                                break;
                            default:
                                if (!empty($sptData['UF_CRM_4_1702978891629'])) {
                                    $rawChartData['children'][$sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']]['children'][$sptData['UF_CRM_4_1702978891629']]['value']++;
                                } else {
                                    $rawChartData['children'][$sptData['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT']]['children'][0]['value']++;
                                }
                                break;
                        }
                    }
                    break;
                default:
                    foreach ($sptItems as $sptItem) {
                        $sptData = $sptItem->getData();
                        $sptItemsCountTotal++;
                        if ($sptData['UF_CRM_4_DONE'] == 788) {
                            $sptItemsCountComplete++;
                        }
                        if (array_key_exists($sptData['UF_CRM_4_1710406508911'], $rawChartData)) {
                            $rawChartData[$sptData['UF_CRM_4_1710406508911']]['deals']++;
                        }
                    }
                    break;
            }
        }

        // Подготавливаем итоговый массив данных для отображения на диаграмме.
        // Очищаем "ключи" во всех массивах.
        $chartData = [];
        switch ($chart) {
            case self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN:
                $chartData = [
                    'name' => 'Всего было заданий',
                    'children' => [],
                ];
                foreach ($rawChartData['children'] as $field2390Key => $field2390Data) {
                    $children = [];
                    if ($field2390Key == 750) {
                        foreach ($field2390Data['children'] as $field2391Data) {
                            if ($field2391Data['value'] > 0) {
                                $children[] = [
                                    'name' => $field2391Data['name'],
                                    'value' => $field2391Data['value']
                                ];
                            }
                        }
                        if (!empty($children)) {
                            $chartData['children'][] = [
                                'name' => $field2390Data['name'],
                                'children' => $children,
                            ];
                        }
                    } else {
                        if ($field2390Data['value'] > 0) {
                            $chartData['children'][] = [
                                'name' => $field2390Data['name'],
                                'value' => $field2390Data['value']
                            ];
                        }
                    }
                }
                if (empty($chartData['children'])) {
                    $chartData['children'] = 0;
                }
                break;
            case self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN:
                $chartData = [
                    'name' => 'Всего было заданий',
                    'children' => [],
                ];
                foreach ($rawChartData['children'] as $key => $data) {
                    $children = [];
                    foreach ($data['children'] as $childrenData) {
                        if (!empty($childrenData['value'])) {
                            $children[] = [
                                'name' => $childrenData['name'],
                                'value' => $childrenData['value']
                            ];
                        }
                    }
                    if ($key == 0 || $key == self::DID_NOT_VIOLATE_ID) {
                        $chartData['children'][] = [
                            'name' => $data['name'],
                            'value' => $data['value'],
                        ];
                    } else {
                        if (!empty($children)) {
                            $chartData['children'][] = [
                                'name' => $data['name'],
                                'children' => $children,
                            ];
                        }
                    }
                }
                break;
            default:
                foreach ($rawChartData as $data) {
                    $chartData[] = [
                        'deals' => $data['deals'],
                        'district' => $data['district']
                    ];
                }
                break;
        }

        $this->arResult['chartData'] = json_encode($chartData);
        $this->arResult['FILTER_ID'] = self::FILTER_ID;
        try {
            $this->arResult['TOOLBAR_FILTER'] = $this->setToolbarFilter();
        } catch (\Exception) {
            return;
        }
        $this->arResult['MENU_BUTTON'] = $this->setMenuButton();
        $this->arResult['ITEMS_COUNT_TOTAL'] = $sptItemsCountTotal;
        $this->arResult['ITEMS_COUNT_COMPLETE'] = $sptItemsCountComplete;

        $this->includeComponentTemplate();
    }

    /**
     * @param string $chart
     * @return array|int[]
     */
    private function getFilterData(string $chart): array
    {
        $filterOptions = new Options(self::FILTER_ID, $this->getFilterPresets());
        $filterData = $filterOptions->getFilter();

        $filter = match ($chart) {
            self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN => [
                'CATEGORY_ID' => 7,
            ],
            self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN => [
                'CATEGORY_ID' => 9,
            ],
            default => [
                'CATEGORY_ID' => 13,
            ],
        };

        if (!empty($filterData['UF_CRM_4_1701428943914_from'])) {
            $filter['>=UF_CRM_4_1701428943914'] = $filterData['UF_CRM_4_1701428943914_from'];
        }
        if (!empty($filterData['UF_CRM_4_1701428943914_to'])) {
            $filter['<=UF_CRM_4_1701428943914'] = $filterData['UF_CRM_4_1701428943914_to'];
        }
        if (!empty($filterData['UF_CRM_4_1700037858330'])) {
            $filter['%UF_CRM_4_1700037858330'] = $filterData['UF_CRM_4_1700037858330'];
        }

        if (!empty($filterData['UF_CRM_4_1744092584666'])) {
            $filter['@UF_CRM_4_1744092584666'] = explode(';', $filterData['UF_CRM_4_1744092584666']);
        }

        return $filter;
    }

    /**
     * @return array
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function setToolbarFilter(): array
    {
        return [
            'GRID_ID' => self::FILTER_ID,
            'FILTER_ID' => self::FILTER_ID,
            'FILTER' => [
                ['id' => 'UF_CRM_4_1701428943914', 'name' => 'Дата постановки задания', 'type' => 'date', 'time' => false],
                [
                    'id' => 'UF_CRM_4_1700037858330',
                    'name' => 'Участок',
                    'type' => 'list',
                    'items' => [
                        'Магнитогорск' => 'Магнитогорское отделение',
                        'Челябинск' => 'Челябинское отделение',
                        'Златоуст' => 'Златоустовское отделение',
                        'Центральн' => 'Центральное отделение',
                        'Кыштым' => 'Кыштымское отделение',
                    ]
                ],
                [
                'id' => 'UF_CRM_4_1744092584666',
                'name' => 'Сектор',
                'type' => 'list',
                'items' => $this->getEuSectors()
            ]
            ],
            'FILTER_PRESETS' => $this->getFilterPresets(),
            'THEME' => Bitrix\Main\UI\Filter\Theme::LIGHT,
            'ENABLE_LIVE_SEARCH' => false,
            'ENABLE_LABEL' => true,
        ];
    }

    /**
     * @return array
     */
    private function setMenuButton(): array
    {
        return [
            'text' => 'Диаграммы',
            'color' => Bitrix\UI\Buttons\Color::LIGHT_BORDER,
            'menu' => [
                'items' => [
                    ['text' => 'Ограничения ФЛ ТОП', 'href' => '/restrictions_of_individuals_chart?chart=restrictions_of_individuals'],
                    ['text' => 'Проверка на самовольное включение ЮЛ', 'href' => '/restrictions_of_individuals_chart?chart=' . self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN],
                    ['text' => 'Контроль ограничения с повторным отключением', 'href' => '/restrictions_of_individuals_chart?chart=' . self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN],
                ],
            ],
        ];
    }

    /**
     * Возвращает массив секторов из инфоблока "Списки секторов ЭУ".
     * @return array
     * @throws LoaderException
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getEuSectors(): array
    {
        Loader::requireModule('iblock');
        $objIblock = Iblock::wakeUp(195);
        $objSectorCollection = $objIblock->getEntityDataClass()::getList(['select' => ['NAME', 'BILLING_SECTOR_NAME']])->fetchCollection();
        $result = [];
        foreach ($objSectorCollection as $objSector) {
            $key = '';
            if ($objSector->get('BILLING_SECTOR_NAME') instanceof Collection) {
                foreach ($objSector->get('BILLING_SECTOR_NAME') as $billingSectorName) {
                    if (empty($key)) {
                        $key .= $billingSectorName->getValue();
                    } else {
                        $key .= ';' . $billingSectorName->getValue();
                    }
                }
                $result[$key] = $objSector->get('NAME');
            }
        }
        return $result;
    }

    /**
     * @param string $chart
     * @return string[]
     */
    private function getSelect(string $chart): array
    {
        return match ($chart) {
            self::UNAUTHORIZED_ACTIVATION_CHECK_WITHOUT_SHUTDOWN => [
                'UF_CRM_4_1701427037236',
                'UF_CRM_4_1701427223521',
                'STAGE_ID'
            ],
            self::RESTRICTION_CONTROL_WITH_REPEATED_SHUTDOWN => [
                'UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT',
                'UF_CRM_4_RCWRD_CONNECTION_COMPLETED',
                'UF_CRM_4_1702978891629'
            ],
            default => [
                'UF_CRM_4_DONE',
                'UF_CRM_4_1710406508911'
            ],
        };
    }

    /**
     * @return string[]
     */
    private function getFilterPresets(): array
    {
        return [
            'filter_last_90_days' => [
                'name' => 'Последние 90 дней',
                'default' => 'true',
                'fields' => ['UF_CRM_4_1701428943914_datesel' => DateType::LAST_90_DAYS]
            ]
        ];
    }
}