<?php

namespace Bit\DealRedactRestriction\Controller;

use DateTime;
use DateTimeZone;
use Bitrix\Main\Loader;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Controller;
use Bitrix\Crm\DealTable;

class ProcessController extends Controller
{
    public static function ExtensionLoad()
    {
        $entityEngine = new \CComponentEngine();
        $entityUrlTemplates = [
            "deal_detail" => "deal/details/#elem_id#/",
        ];

        $page = $entityEngine->guessComponentPath("/crm/", $entityUrlTemplates, $variables);

        if (array_key_exists($page, $entityUrlTemplates) && !self::isAllowedToRedact(
                $variables["elem_id"]
            ) && !CurrentUser::get()->isAdmin()) {
            \Bitrix\Main\UI\Extension::load('bit.dealredactrestriction');
        }
    }

    public function configureActions()
    {
        return [
            'isAllowedToRedact' => [
                'prefilters' => [
                    new ActionFilter\Authentication(),
                    new ActionFilter\HttpMethod([
                        ActionFilter\HttpMethod::METHOD_POST,
                    ]),
                ],
            ],
        ];
    }

    /**
     * @param $dealId
     * @return bool
     * @throws \Bitrix\Main\LoaderException
     */
    public static function isAllowedToRedact($dealId, $update = false)
    {
        if (!Loader::includeModule("crm") || !Loader::includeModule("tasks")) {
            return null;
        }

        if ($dealId <= 0) {
            return true;
        }

        $deal = DealTable::getList([
            'order' => ['ID' => 'DESC'],
            'filter' => ["=ID" => $dealId],
            'select' => ["DATE_CREATE", "CLOSED", "CATEGORY_ID"],
        ])->fetch();

        if($deal["CLOSED"] !== 'Y' && !$update)
            return true;

        $givenDate = new DateTime($deal["DATE_CREATE"]->toString(), new DateTimeZone(date_default_timezone_get()));
        $currentDate = new DateTime('now', new DateTimeZone(date_default_timezone_get()));
        $interval = $givenDate->diff($currentDate);
        $dayPassed = ($interval->days >= 1 || ($interval->days == 0 && $interval->h >= 24));

        $changeHistory = \Bitrix\Crm\History\Entity\DealStageHistoryTable::getList([
            'order' => [
                'ID' => "DESC"
            ],
            'filter' => [
                'OWNER_ID' => $dealId
            ],
            "select" => [
                "STAGE_ID"
            ],
            'limit' => 2
        ])->fetchAll();

        $closedWithNewStage = ($deal["CLOSED"] == "Y" && $changeHistory[1]["STAGE_ID"] == "NEW");
        $filterDealId = str_contains($dealId, "D_") ? $dealId : "D_$dealId";

        $taskTable = TaskTable::getList([
            "order" => [
                "ID",
            ],
            "filter" => [
                "=UF_CRM_TASK" => $filterDealId,
            ],
            "select" => [
                "ID",
            ],
        ])->fetchAll();

        $isTaskEmpty = empty($taskTable);

        if (!$dayPassed && $isTaskEmpty && $closedWithNewStage && $deal["CATEGORY_ID"] == 0) {
            return true;
        }

        return false;
    }
}