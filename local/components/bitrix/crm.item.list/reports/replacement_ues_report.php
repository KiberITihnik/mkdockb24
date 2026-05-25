<?php

namespace Local\Components\Bitrix\CrmItemList\Reports;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/report_manager.php');

class ReplacementUESReportManager extends ReportManager
{
    private const REPORT_NAME = 'Замена УЭС отчёт';

    public function __construct()
    {
        static::$categoryId = 17;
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
        $fieldsMap['UF_CRM_4_1749623023'] = [
            'header' => 'Тип клиента',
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
        $fieldsMap['UF_CRM_4_1749622154194'] = [
            'header' => 'Дата передачи подрядчику в ГИС',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1707826323285'] = [
            'header' => 'Крайний срок для подрядчика',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749624398'] = [
            'header' => 'Канал Поступления',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749625110878'] = [
            'header' => '№ документа обращения',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749630705277'] = [
            'header' => 'Файл из почты',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749632168189'] = [
            'header' => 'Адрес производства работ',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749633756'] = [
            'header' => 'Вид СИ',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1708792220075'] = [
            'header' => '№ письма напоминания подрядчику при истечении рабочего срока',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1708792243976'] = [
            'header' => 'Дата письма напоминания подрядчику при истечении рабочего срока',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749634733'] = [
            'header' => 'По результату поверки узел учёта',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1700039848178'] = [
            'header' => 'примечание',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_ACT_NUMBER'] = [
            'header' => 'Номер акта ',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_ACT_DATE'] = [
            'header' => 'Дата акта (ДД.ММ.ГГГГ) ',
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
        $fieldsMap['UF_CRM_4_1749634956353'] = [
            'header' => 'В случае не дозвонов, № письма о прекращении заявки',
            'type' => 'string',
        ];
        $fieldsMap['UF_CRM_4_1749634987994'] = [
            'header' => 'В случае не дозвонов, дата письма о прекращении заявки',
            'type' => 'string',
        ];
        return $fieldsMap;
    }

    /**
     * @return int[]
     */
    public static function getEnumUserFieldIds(): array
    {
        return [109, 145, 147, 149];
    }
}