<?php

namespace Local\Components\Bitrix\CrmItemList\Reports;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/report_manager.php');

class UnauthorizedActivationCheckWithoutShutdownReportManager extends ReportManager
{
    private const REPORT_NAME = 'Проверка без откл отчёт';

    public function __construct()
    {
        static::$categoryId = 7;
    }

    public static function getOrmFilter(string $gridId): array
    {
        $ormFilter = parent::getOrmFilter($gridId);

        $ormFilter['=CATEGORY_ID'] = static::$categoryId;

        return $ormFilter;
    }

    /**
     * @return string
     */
    public static function getReportName(): string
    {
        return self::REPORT_NAME;
    }

    public static function getReportFieldsMap(): array
    {
        $fieldsMap = parent::getReportFieldsMap();
        $fieldsMap['UF_CRM_4_CURRENT_BALANCE_RUB'] = [
            'header' => 'Сальдо',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1701428943914'] = [
            'header' => 'Дата постановки задания',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1701429002959'] = [
            'header' => 'Крайний срок выполнения',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1710413190'] = [
            'header' => 'Приоритет',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1701427037236'] = [
            'header' => 'Результат выполненной работы',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1701427223521'] = [
            'header' => 'Подключение осуществлено',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1700039848178'] = [
            'header' => 'Примечание',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_ACT_NUMBER'] = [
            'header' => 'Номер акта',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_ACT_DATE'] = [
            'header' => 'Дата акта (ДД.ММ.ГГГГ)',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1700039785929'] = [
            'header' => 'Акты',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1700039806098'] = [
            'header' => 'Фото',
            'type' => 'string',
        ];
        return $fieldsMap;
    }

    /**
     * @return int[]
     */
    public static function getEnumUserFieldIds(): array
    {
        return [2390, 2391];
    }
}