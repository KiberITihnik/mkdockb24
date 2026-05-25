<?php

namespace Local\Components\Bitrix\CrmItemList\Reports;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/report_manager.php');

class RestrictionControlWithRepeatedShutdownReportManager extends ReportManager
{
    private const REPORT_NAME = 'Контроль ограничения с повторным отключением отчёт';

    public function __construct()
    {
        static::$categoryId = 9;
    }
    public static function getOrmFilter(string $gridId): array
    {
        $ormFilter = parent::getOrmFilter($gridId);

        $ormFilter['=CATEGORY_ID'] = static::$categoryId;

        return $ormFilter;
    }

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
        $fieldsMap['UF_CRM_4_RCWRS_PERFORMED_WORK_RESULT'] = [
            'header' => 'Состояние электроустановки клиента',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_RCWRD_CONNECTION_COMPLETED'] = [
            'header' => 'Подключение осуществлено',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1702978686230'] = [
            'header' => 'Повторное ограничение введено',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1702978891629'] = [
            'header' => 'Причина, если «Нет»',
            'type' => 'string',
        ];
        return $fieldsMap;
    }

    /**
     * @return int[]
     */
    public static function getEnumUserFieldIds(): array
    {
        return [2397, 2399, 2463, 2464];
    }
}
