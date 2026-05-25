<?php

namespace Local\Components\UES;

use Bitrix\Iblock\PropertyEnumerationTable;
use Bitrix\Iblock\PropertyTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\ORM\Fields\Relations\Reference;
use Bitrix\Main\ORM\Query\Join;
use Bitrix\Main\SystemException;
use Bitrix\Iblock\Iblock;
use Bitrix\Main\Grid\Options as GridOptions;
use CBitrixComponent;
use Exception;

/**
 * Используется для отображения списка приборов учёта.
 */
class MeteringDevicesGridComponent extends CBitrixComponent
{
    /** Идентификатор типа лицевого счёта "ФЛ". */
    private const TYPE_FL = '124';
    /** Идентификатор типа лицевого счёта "ЮЛ". */
    private const TYPE_UL = '125';

    /**
     * Function calls __includeComponent in order to execute the component.
     *
     * @return void
     *
     */
    public function executeComponent(): void
    {
        switch ($this->arParams['UF_CRM_1614584657198']) {
            case self::TYPE_FL:
                $gridId = 'FL_METERING_DEVICES';
                break;
            case self::TYPE_UL:
                $gridId = 'UL_METERING_DEVICES_2';
                break;
            default:
                exit('При загрузке данных произошла ошибка.');
        }

        // Получаем значения списочного свойства "TYPE_TR"
        try {
            $typeTrEnum = $this->getTypeTrEnum();
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            exit($e->getMessage());
        }
        if (empty($typeTrEnum)) {
            exit('При загрузке данных произошла ошибка.');
        }

        // Получаем значения списочного свойства "DISTANTSIONNOE_UPRAVLENIE"
        try {
            $distUprEnum = $this->getDistUprEnum();
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            exit($e->getMessage());
        }
        if (empty($distUprEnum)) {
            exit('При загрузке данных произошла ошибка.');
        }

        // Получаем подготовленный массив полей, которые необходимо получить по ПУ, в зависимости от типа лицевого счёта
        try {
            $arSelectFields = $this->getSelectFields();
        } catch (SystemException $e) {
            exit($e->getMessage());
        }

        $gridOptions = new GridOptions($gridId);
        $sort = $gridOptions->GetSorting([
            'sort' => ['NAME' => 'DESC'], // Сортировка по умолчанию
            'vars' => ['by' => 'by', 'order' => 'order']
        ]);

        // Получаем данные по прибору учёта из инфоблока
        try {
            $puElementList = Iblock::wakeUp(CS_IBLOCK_METERING_DEVICES_ID)->getEntityDataClass()::getList([
                'order' => $sort['sort'], // Динамическая сортировка
                'filter' => ['=OBEKT.VALUE' => $this->arParams['ID']],
                'select' => $arSelectFields
            ])->fetchCollection();
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            exit($e->getMessage());
        }

        // Собираем необходимые в зависимости от типа лицевого счёта данные по ПУ в массив строк для вывода в таблицу
        $rows = [];
        $totalRowsCount = 0;
        foreach ($puElementList as $element) {
            $totalRowsCount++;
            $row = $this->getRowBaseData($element);
            switch ($this->arParams['UF_CRM_1614584657198']) {
                case self::TYPE_FL:
                    try {
                        $row['columns']['DATA_POSLEDNIKH_POKAZANIY.VALUE'] = $element->get('DATA_POSLEDNIKH_POKAZANIY')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['POKAZANIYA_PU_EE_POSLEDNIE_DEN.VALUE'] = $element->get('POKAZANIYA_PU_EE_POSLEDNIE_DEN')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['POKAZANIYA_PU_EE_POSLEDNIE_NOCH.VALUE'] = $element->get('POKAZANIYA_PU_EE_POSLEDNIE_NOCH')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['POKAZANIYA_PU_GVS_M3.VALUE'] = $element->get('POKAZANIYA_PU_GVS_M3')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['POKAZANIYA_PU_TEPLO_GKALL.VALUE'] = $element->get('POKAZANIYA_PU_TEPLO_GKALL')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['TIP_PU.VALUE'] = $element->get('TIP_PU')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['KOMMENTARIY.VALUE'] = $element->get('KOMMENTARIY')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['ZNACHNOST_PU.VALUE'] = $element->get('ZNACHNOST_PU')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        if (!empty($element->get('DISTANTSIONNOE_UPRAVLENIE')->getValue())) {
                            $row['columns']['DISTANTSIONNOE_UPRAVLENIE.VALUE'] = $distUprEnum[$element->get('DISTANTSIONNOE_UPRAVLENIE')->getValue()];
                        } else {
                            $row['columns']['DISTANTSIONNOE_UPRAVLENIE.VALUE'] = '';
                        }
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['SOBSTVENNIK.VALUE'] = $element->get('SOBSTVENNIK')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    break;
                case self::TYPE_UL:
                    try {
                        $row['columns']['PREMISE_NAME.VALUE'] = $element->get('PREMISE_NAME')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['ADRES_OBEKTA.VALUE'] = $element->get('ADRES_OBEKTA')->getValue();
                    } catch (Exception $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['PP_MPI_PU.VALUE'] = $element->get('PP_MPI_PU')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['MPI_LET_PU.VALUE'] = $element->get('MPI_LET_PU')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    try {
                        $row['columns']['NET_COMPANY.VALUE'] = $element->get('NET_COMPANY')->getValue();
                    } catch (ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    $trElementIds = [];
                    try {
                        if (!empty($element->get('ITEM_ID'))) {
                            foreach ($element->get('ITEM_ID') as $trElement) {
                                $trElementIds[] = $trElement->getElement()->getId();
                            }
                            if (empty($trElementIds)) {
                                $row = $this->getEmptyTrData($row);
                            } else {
                                $trElementList = Iblock::wakeUp(CS_IBLOCK_TRANSFORMERS_ID)->getEntityDataClass()::getList([
                                    'filter' => ['ID' => $trElementIds],
                                    'select' => [
                                        'ID',
                                        'NAME',
                                        'TYPE_TR', // Вид трансформатора
                                        'MOD_NAME', // Тип
                                        'PP_MPI', // Дата поверки
                                        'MPI_LET', // МПИ (лет)
                                        'OP_MPI', // Дата окончания поверки
                                    ]
                                ])->fetchCollection();
                                if (!empty($trElementList)) {
                                    foreach ($trElementList as $trElement) {
                                        // *** Вид трансформатора ***
                                        if (empty($row['columns']['TYPE_TR'])) {
                                            if (empty($trElement->get('TYPE_TR')->getValue())) {
                                                $row['columns']['TYPE_TR'] = '— <br>';
                                            } else {
                                                $row['columns']['TYPE_TR'] = $typeTrEnum[$trElement->get('TYPE_TR')->getValue()] . '<br>';
                                            }
                                        } else {
                                            if (empty($trElement->get('TYPE_TR')->getValue())) {
                                                $row['columns']['TYPE_TR'] .= '— <br>';
                                            } else {
                                                $row['columns']['TYPE_TR'] .= $typeTrEnum[$trElement->get('TYPE_TR')->getValue()] . '<br>';
                                            }
                                        }
                                        // *** Вид трансформатора ***

                                        // *** Тип ***
                                        if (empty($row['columns']['MOD_NAME'])) {
                                            if (empty($trElement->get('MOD_NAME')->getValue())) {
                                                $row['columns']['MOD_NAME'] = '— <br>';
                                            } else {
                                                $row['columns']['MOD_NAME'] = $trElement->get('MOD_NAME')->getValue() . '<br>';
                                            }
                                        } else {
                                            if (empty($trElement->get('MOD_NAME')->getValue())) {
                                                $row['columns']['MOD_NAME'] .= '— <br>';
                                            } else {
                                                $row['columns']['MOD_NAME'] .= $trElement->get('MOD_NAME')->getValue() . '<br>';
                                            }
                                        }
                                        // *** Тип ***

                                        // *** Дата/Квартал и год поверки ***
                                        if (empty($row['columns']['PP_MPI'])) {
                                            if (empty($trElement->get('PP_MPI')->getValue())) {
                                                $row['columns']['PP_MPI'] = '— <br>';
                                            } else {
                                                $row['columns']['PP_MPI'] = $trElement->get('PP_MPI')->getValue() . '<br>';
                                            }
                                        } else {
                                            if (empty($trElement->get('PP_MPI')->getValue())) {
                                                $row['columns']['PP_MPI'] .= '— <br>';
                                            } else {
                                                $row['columns']['PP_MPI'] .= $trElement->get('PP_MPI')->getValue() . '<br>';
                                            }
                                        }
                                        // *** Дата/Квартал и год поверки ***

                                        // *** МПИ ***
                                        if (empty($row['columns']['MPI_LET'])) {
                                            if (empty($trElement->get('MPI_LET')->getValue())) {
                                                $row['columns']['MPI_LET'] = '— <br>';
                                            } else {
                                                $row['columns']['MPI_LET'] = $trElement->get('MPI_LET')->getValue() . '<br>';
                                            }
                                        } else {
                                            if (empty($trElement->get('MPI_LET')->getValue())) {
                                                $row['columns']['MPI_LET'] .= '— <br>';
                                            } else {
                                                $row['columns']['MPI_LET'] .= $trElement->get('MPI_LET')->getValue() . '<br>';
                                            }
                                        }
                                        // *** МПИ ***

                                        // *** Дата следующей поверки ***
                                        if (empty($row['columns']['OP_MPI'])) {
                                            if (empty($trElement->get('OP_MPI')->getValue())) {
                                                $row['columns']['OP_MPI'] = '— <br>';
                                            } else {
                                                $row['columns']['OP_MPI'] = $trElement->get('OP_MPI')->getValue() . '<br>';
                                            }
                                        } else {
                                            if (empty($trElement->get('OP_MPI')->getValue())) {
                                                $row['columns']['OP_MPI'] .= '— <br>';
                                            } else {
                                                $row['columns']['OP_MPI'] .= $trElement->get('OP_MPI')->getValue() . '<br>';
                                            }
                                        }
                                        // *** Дата следующей поверки ***
                                    }
                                } else {
                                    $row = $this->getEmptyTrData($row);
                                }
                            }
                        } else {
                            $row = $this->getEmptyTrData($row);
                        }
                    } catch (ObjectPropertyException|ArgumentException|SystemException $exception) {
                        exit($exception->getMessage());
                    }
                    break;
            }
            $rows[] = $row;
        }
        unset($puElementList, $element, $row);

        // Подготавливаем массив колонок в зависимости от типа лицевого счёта для вывода в таблицу.
        try {
            $columns = $this->getColumns();
        } catch (SystemException $exception) {
            exit($exception->getMessage());
        }

        $this->arResult['GRID_ID'] = $gridId;
        $this->arResult['COLUMNS'] = $columns;
        $this->arResult['ROWS'] = $rows;
        $this->arResult['TOTAL_ROWS_COUNT'] = $totalRowsCount;
        $this->arResult['SORT'] = $sort['sort'];
        $this->arResult['SORT_VARS'] = $sort['vars'];

        $this->includeComponentTemplate();
    }

    /**
     * Возвращает значения списочного свойства "TYPE_TR"
     *
     * @return array
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getTypeTrEnum(): array
    {
        $typeTrEnumList = PropertyTable::getList([
            'filter' => ['=CODE' => 'TYPE_TR', '=IBLOCK_ID' => CS_IBLOCK_TRANSFORMERS_ID],
            'select' => ['ENUM.ID', 'ENUM.VALUE'],
            'runtime' => [new Reference(
                'ENUM',
                PropertyEnumerationTable::class,
                Join::on('this.ID', 'ref.PROPERTY_ID')
            )]
        ])->fetchAll();
        $typeTrEnum = [];
        foreach ($typeTrEnumList as $typeTrEnumItem) {
            $typeTrEnum[$typeTrEnumItem['IBLOCK_PROPERTY_ENUM_ID']] = $typeTrEnumItem['IBLOCK_PROPERTY_ENUM_VALUE'];
        }
        return $typeTrEnum;
    }

    /**
     * Возвращает значения списочного свойства "DISTANTSIONNOE_UPRAVLENIE".
     *
     * @return array
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getDistUprEnum(): array
    {
        $distUprEnumList = PropertyTable::getList([
            'filter' => ['=CODE' => 'DISTANTSIONNOE_UPRAVLENIE', '=IBLOCK_ID' => CS_IBLOCK_METERING_DEVICES_ID],
            'select' => ['ENUM.ID', 'ENUM.VALUE'],
            'runtime' => [new Reference(
                'ENUM',
                PropertyEnumerationTable::class,
                Join::on('this.ID', 'ref.PROPERTY_ID')
            )]
        ])->fetchAll();
        $distUprEnum = [];
        foreach ($distUprEnumList as $distUprEnumItem) {
            $distUprEnum[$distUprEnumItem['IBLOCK_PROPERTY_ENUM_ID']] = $distUprEnumItem['IBLOCK_PROPERTY_ENUM_VALUE'];
        }
        return $distUprEnum;
    }

    /**
     * Возвращает подготовленный массив полей, которые необходимо
     * получить по ПУ, в зависимости от типа лицевого счёта.
     *
     * @return array
     * @throws SystemException
     */
    private function getSelectFields(): array
    {
        $arSelectFields = [
            'ID',
            'NAME',
            'TIP_PU',
            'DATA_SLEDUYUSHCHEY_POVERKI_PU',
        ];
        switch ($this->arParams['UF_CRM_1614584657198']) {
            case self::TYPE_FL:
                $arSelectFields[] = 'DATA_POSLEDNIKH_POKAZANIY';
                $arSelectFields[] = 'POKAZANIYA_PU_EE_POSLEDNIE_DEN';
                $arSelectFields[] = 'POKAZANIYA_PU_EE_POSLEDNIE_NOCH';
                $arSelectFields[] = 'POKAZANIYA_PU_GVS_M3';
                $arSelectFields[] = 'POKAZANIYA_PU_TEPLO_GKALL';
                $arSelectFields[] = 'KOMMENTARIY';
                $arSelectFields[] = 'ZNACHNOST_PU';
                $arSelectFields[] = 'DISTANTSIONNOE_UPRAVLENIE';
                $arSelectFields[] = 'SOBSTVENNIK';
                break;
            case self::TYPE_UL:
                $arSelectFields[] = 'PREMISE_NAME';
                $arSelectFields[] = 'ADRES_OBEKTA';
                $arSelectFields[] = 'PP_MPI_PU';
                $arSelectFields[] = 'MPI_LET_PU';
                $arSelectFields[] = 'NET_COMPANY';
                $arSelectFields[] = 'ITEM_ID.ELEMENT';
                break;
            default:
                throw new SystemException('Ошибка! Некорректный тип лицевого счёта [' . $this->arParams['UF_CRM_1614584657198'] .'].');
        }

        return $arSelectFields;
    }

    /**
     * Возвращает массив колонок в зависимости от типа лицевого счёта для вывода в таблицу.
     *
     * @return array
     * @throws SystemException
     */
    private function getColumns(): array
    {
        return match ($this->arParams['UF_CRM_1614584657198']) {
            self::TYPE_FL => [
                [
                    'id' => 'NAME',
                    'default' => true,
                    'name' => 'Номер ПУ',
                    'sort' => 'NAME'
                ],
                [
                    'id' => 'OBEKT',
                    'default' => true,
                    'name' => 'Объект',
                ],
                [
                    'id' => 'DATA_SLEDUYUSHCHEY_POVERKI_PU.VALUE',
                    'default' => true,
                    'name' => 'Дата следующей поверки ПУ',
                    'sort' => 'DATA_SLEDUYUSHCHEY_POVERKI_PU.VALUE',
                ],
                [
                    'id' => 'DATA_POSLEDNIKH_POKAZANIY.VALUE',
                    'default' => true,
                    'name' => 'Дата последних показаний',
                    'sort' => 'DATA_POSLEDNIKH_POKAZANIY.VALUE'
                ],
                [
                    'id' => 'POKAZANIYA_PU_EE_POSLEDNIE_DEN',
                    'default' => true,
                    'name' => 'Показания ПУ ЭЭ последние (День)',
                ],
                [
                    'id' => 'POKAZANIYA_PU_EE_POSLEDNIE_NOCH',
                    'default' => true,
                    'name' => 'Показания ПУ ЭЭ последние (Ночь)',
                ],
                [
                    'id' => 'POKAZANIYA_PU_GVS_M3',
                    'default' => true,
                    'name' => 'Показания ПУ ГВС, м3',
                ],
                [
                    'id' => 'POKAZANIYA_PU_TEPLO_GKALL',
                    'default' => true,
                    'name' => 'Показания ПУ Тепло, Гкалл',
                ],
                [
                    'id' => 'TIP_PU.VALUE',
                    'default' => true,
                    'name' => 'Тип ПУ',
                    'sort' => 'TIP_PU.VALUE'
                ],
                [
                    'id' => 'KOMMENTARIY.VALUE',
                    'default' => true,
                    'name' => 'Комментарий',
                    'sort' => 'KOMMENTARIY.VALUE'
                ],
                [
                    'id' => 'ZNACHNOST_PU.VALUE',
                    'default' => true,
                    'name' => 'Значность ПУ',
                    'sort' => 'ZNACHNOST_PU.VALUE'
                ],
                [
                    'id' => 'DISTANTSIONNOE_UPRAVLENIE.VALUE',
                    'default' => true,
                    'name' => 'Дистанционное управление',
                    'sort' => 'DISTANTSIONNOE_UPRAVLENIE.VALUE'
                ],
                [
                    'id' => 'SOBSTVENNIK.VALUE',
                    'default' => true,
                    'name' => 'Собственник',
                    'sort' => 'SOBSTVENNIK.VALUE'
                ],
            ],
            self::TYPE_UL => [
                [
                    'id' => 'PREMISE_NAME.VALUE',
                    'default' => true,
                    'name' => 'Наименование объекта (магазин, офис, и т.д. с названием)',
                    'sort' => 'PREMISE_NAME.VALUE',
                ],
                [
                    'id' => 'ADRES_OBEKTA.VALUE',
                    'default' => true,
                    'name' => 'Адрес объекта',
                    'sort' => 'ADRES_OBEKTA.VALUE',
                ],
                [
                    'id' => 'NAME',
                    'default' => true,
                    'name' => 'Номер прибора учёта',
                    'sort' => 'NAME',
                ],
                [
                    'id' => 'TIP_PU.VALUE',
                    'default' => true,
                    'name' => 'Тип прибора учёта с указанием – однофазный или трёхфазный',
                    'sort' => 'TIP_PU.VALUE',
                ],
                [
                    'id' => 'PP_MPI_PU.VALUE',
                    'default' => true,
                    'name' => 'Дата/Квартал и год поверки прибора учёта',
                    'sort' => 'PP_MPI_PU.VALUE',
                ],
                [
                    'id' => 'MPI_LET_PU.VALUE',
                    'default' => true,
                    'name' => 'МПИ прибора учёта',
                    'sort' => 'MPI_LET_PU.VALUE',
                ],
                [
                    'id' => 'NET_COMPANY.VALUE',
                    'default' => true,
                    'name' => 'Сетевая организация',
                    'sort' => 'NET_COMPANY.VALUE',
                ],
                [
                    'id' => 'DATA_SLEDUYUSHCHEY_POVERKI_PU.VALUE',
                    'default' => true,
                    'name' => 'Дата следующей поверки прибора учёта',
                    'sort' => 'DATA_SLEDUYUSHCHEY_POVERKI_PU.VALUE',
                ],
                [
                    'id' => 'TYPE_TR',
                    'default' => true,
                    'name' => 'Вид трансформатора',
                ],
                [
                    'id' => 'MOD_NAME',
                    'default' => true,
                    'name' => 'Тип трансформатора',
                ],
                [
                    'id' => 'PP_MPI',
                    'default' => true,
                    'name' => 'Дата/Квартал и год поверки трансформатора',
                ],
                [
                    'id' => 'MPI_LET',
                    'default' => true,
                    'name' => 'МПИ трансформатора',
                ],
                [
                    'id' => 'OP_MPI',
                    'default' => true,
                    'name' => 'Дата следующей поверки трансформатора',
                ],
            ],
            default => throw new SystemException('Ошибка! Некорректный тип лицевого счёта [' . $this->arParams['UF_CRM_1614584657198'] . '].'),
        };
    }

    /**
     * Возвращает общую для всех приборов учёта информацию.
     * @param mixed $element
     * @return array
     */
    public function getRowBaseData(mixed $element): array
    {
        $row = [];
        try {
            $row['id'] = $element->get('ID');
        } catch (ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }
        try {
            $row['columns']['NAME'] = $element->get('NAME');
        } catch (ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }
        $row['columns']['OBEKT'] = $this->arParams['TITLE'];
        try {
            $row['columns']['DATA_SLEDUYUSHCHEY_POVERKI_PU.VALUE'] = $element->get('DATA_SLEDUYUSHCHEY_POVERKI_PU')->getValue();
        } catch (ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }
        try {
            $row['columns']['TIP_PU.VALUE'] = $element->get('TIP_PU')->getValue();
        } catch (ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }
        return $row;
    }

    /**
     * Возвращает данные для заполнения строк при отсутствии информации по трансформаторам.
     * @param array $row
     * @return array
     */
    private function getEmptyTrData(array $row): array
    {
        $row['columns']['TYPE_TR'] = '—'; // Вид трансформатора
        $row['columns']['MOD_NAME'] = '—'; // Тип
        $row['columns']['PP_MPI'] = '—'; // Дата/Квартал и год поверки
        $row['columns']['MPI_LET'] = '—'; // МПИ
        $row['columns']['OP_MPI'] = '—';
        return $row;
    }
}