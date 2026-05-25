<?php

namespace Local\Integrations\Tools\Deals;

use Bitrix\Crm;
use Bitrix\Crm\Service;


class DealService
{
    public function __construct()
    {

    }

    public static function getAllFieldsByDealId($dealId = 0)
    {
        $result = [];
        if (!isset($dealId) || intval($dealId) <= 0) return $result;

        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $res = $dealFactory->getItem($dealId);

        if (isset($res)) $result = $res->getCompatibleData();
        return $result;
    }

    public function getDealsByThemesAndSemanticStages($themes = [], $stageSemantic = [])
    {
        $result = [];
        if (!isset($themes) || count($themes) === 0) return $result;

        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

        $filter = [
            CS_UF_DEAL_THEME_DEAL => $themes,
            'SOURCE_ID' => CS_LI_DEAL_SOURCE_ID_LKUL,
            'STAGE_SEMANTIC_ID' => $stageSemantic,
        ];

        if (!isset($stageSemantic) || count($stageSemantic) === 0) {
            unset($filter['STAGE_SEMANTIC_ID']);
        }

        $select = ['ID'];
        $dealItems = $dealFactory->getItems(['filter' => $filter, 'select' => $select]);

        foreach ($dealItems as $deal) {
            $result[] = $deal['ID'];
        }
        unset($deal);

        return $result;
    }

    public function getDealsBySedAnswerStatusAndSemanticStages($status = [], $stageSemantic = [])
    {
        $result = [];
        if (!isset($status) || count($status) === 0) return $result;

        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

        $filter = [
            CS_UF_DEAL_GROUP_THEME_DEALS => CS_LI_GROUP_THEME_DEALS_LKUL,
            CS_UF_DEAL_STATUS_SED => $status,
            'SOURCE_ID' => CS_LI_DEAL_SOURCE_ID_LKUL,
            'STAGE_SEMANTIC_ID' => $stageSemantic,
        ];

        if (!isset($stageSemantic) || count($stageSemantic) === 0) {
            unset($filter['STAGE_SEMANTIC_ID']);
        }

        $select = ['ID'];
        $dealItems = $dealFactory->getItems(['filter' => $filter, 'select' => $select]);

        foreach ($dealItems as $deal) {
            $result[] = $deal['ID'];
        }
        unset($deal);

        return $result;
    }

    public static function getDealsIdByFilter($filter = [])
    {      // TODO Check!!!
        $result = [];
        if (!isset($filter) || count($filter) === 0) return $result;

        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

        $select = ['ID'];
        $dealItems = $dealFactory->getItems(['filter' => $filter, 'select' => $select]);

        foreach ($dealItems as $deal) {
            $result[] = $deal['ID'];
        }
        unset($deal);

        return $result;
    }

    public static function getListDealStagesAtCategory($category = 0)
    {
        if (!is_int($category)) return false;

        $entity = ($category === 0) ? 'DEAL_STAGE' : 'DEAL_STAGE_' . $category;
        $dbRow = \CCrmStatus::GetList(['SORT' => 'asc'], ['ENTITY_ID' => $entity]);
        $result = [];
        while ($row = $dbRow->fetch()) {
            $result[$row['STATUS_ID']] = $row['NAME'];
        }
        return $result;
    }

    public static function getListDealSources()
    {
        $dbRow = \CCrmStatus::GetList(['SORT' => 'asc'], ['ENTITY_ID' => 'SOURCE']);
        $result = [];
        while ($row = $dbRow->fetch()) {
            $result[$row['STATUS_ID']] = $row['NAME'];
        }
        return $result;
    }
}