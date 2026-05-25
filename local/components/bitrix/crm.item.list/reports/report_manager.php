<?php

namespace Local\Components\Bitrix\CrmItemList\Reports;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/replacement_ues_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/restriction_control_with_repeated_shutdown_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/restrictions_of_individuals_10000_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/restrictions_of_individuals_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/restrictions_of_legal_entities_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/skp_ivs_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/skp_lists_2_3_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/skp_nsu_report.php');
require_once($_SERVER['DOCUMENT_ROOT'] . '/local/components/bitrix/crm.item.list/reports/unauthorized_activation_check_without_shutdown_report.php');

use Bitrix\Crm\Filter\Filter;
use Bitrix\Crm\Filter\ItemDataProvider;
use Bitrix\Crm\Filter\ItemSettings;
use Bitrix\Crm\Filter\ItemUfDataProvider;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Service\Factory;
use Bitrix\Main\SystemException;
use Bitrix\Main\UI\Filter\Options;
use Exception;

abstract class ReportManager
{
    /** Идентификатор смарт-процесса "Супертаблица" */
    public const SUPERTABLE_ENTITY_ID = 159;
    protected static int $categoryId;

    /**
     * Метод возвращает ORM-фильтр для использования в DataManager::getList
     * @param string $gridId
     * @return array
     */
    public static function getOrmFilter(string $gridId): array
    {
        $filterOptions = new Options($gridId);
        $itemSettings = new ItemSettings(
            [
                'ID' => $gridId,
            ],
            Container::getInstance()->getTypeByEntityTypeId(self::SUPERTABLE_ENTITY_ID)
        );
        $sptFactory = Container::getInstance()->getFactory(self::SUPERTABLE_ENTITY_ID);
        $itemDataProvider = new ItemDataProvider($itemSettings, $sptFactory);
        $ufProvider = new ItemUfDataProvider($itemSettings);
        $objFilter = new Filter($gridId, $itemDataProvider, [$ufProvider]);
        $filterFields = $objFilter->getFieldArrays();
        $ormFilter = $filterOptions->getFilterLogic($filterFields);

        if (!empty($ormFilter['STAGE_SEMANTIC_ID']) && !empty(static::$categoryId)) {
            $stageIds = [];
            $stages = $sptFactory->getStages(static::$categoryId);
            foreach ($stages as $stage) {
                foreach ($ormFilter['STAGE_SEMANTIC_ID'] as $stageSemanticId) {
                    if ($stageSemanticId === 'P') {
                        if ($stage->getSemantics() === $stageSemanticId || $stage->getSemantics() === null) {
                            $stageIds[] = $stage->getStatusId();
                        }
                    } else {
                        if ($stage->getSemantics() === $stageSemanticId) {
                            $stageIds[] = $stage->getStatusId();
                        }
                    }
                }
            }
            unset($ormFilter['STAGE_SEMANTIC_ID']);

            if (!empty($stageIds)) {
                $ormFilter['STAGE_ID'] = $stageIds;
            }
        }

        return $ormFilter;
    }


    /**
     * @param string $reportName
     * @return ReportManager
     * @throws Exception
     */
    public static function getReport(string $reportName): ReportManager
    {
        if ($reportName === 'replacement_ues') {
            return new ReplacementUESReportManager();
        } elseif ($reportName === 'restriction_control_with_repeated_shutdown') {
            return new RestrictionControlWithRepeatedShutdownReportManager();
        } elseif ($reportName === 'restrictions_of_individuals_10000') {
            return new RestrictionsOfIndividuals10000ReportManager();
        } elseif ($reportName === 'restrictions_of_individuals') {
            return new RestrictionsOfIndividualsReportManager();
        } elseif ($reportName === 'restrictions_of_legal_entities') {
            return new RestrictionsOfLegalEntitiesReportManager();
        } elseif ($reportName === 'skp_ivs') {
            return new SkpIvsReportManager();
        } elseif ($reportName === 'skp_lists_2_3') {
            return new SkpLists23ReportManager();
        } elseif ($reportName === 'skp_nsu') {
            return new SkpNsuReportManager();
        } elseif ($reportName === 'unauthorized_activation_check_without_shutdown') {
            return new UnauthorizedActivationCheckWithoutShutdownReportManager();
        } else {
            throw new Exception('Некорректное имя отчёта: ' . $reportName);
        }

    }

    /**
     * @return string
     */
    public static abstract function getReportName(): string;

    /**
     * @return int[]
     */
    public static abstract function getEnumUserFieldIds(): array;

    /**
     * @return array[]
     */
    public static function getReportFieldsMap(): array
    {
        return [
            'UF_CRM_4_1700037858330' => [
                'header' => 'Участок',
                'type' => 'string',
            ],
            'UF_CRM_4_1715840054' => [
                'header' => 'Район',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038054060' => [
                'header' => 'Населенный пункт',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038060887' => [
                'header' => 'Улица',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038067815' => [
                'header' => 'Дом',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038074415' => [
                'header' => 'Литера',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038081111' => [
                'header' => 'Корпус',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038088199' => [
                'header' => 'Квартира',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038195779' => [
                'header' => 'Литера квартиры',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038221741' => [
                'header' => 'Абонентский номер',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038239431' => [
                'header' => 'Лицевой счет',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038248861' => [
                'header' => 'ФИО потребителя',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038257805' => [
                'header' => '№ ИПУ',
                'type' => 'string',
            ],
            'UF_CRM_4_1700038266493' => [
                'header' => 'Тип ИПУ',
                'type' => 'string',
            ],
        ];
    }
}