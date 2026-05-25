<?php

use Bitrix\Crm\Service\Container;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/header.php");
?>
<?php

function getFilteredDeals() {
    $deals = [];

    $filter = [
        'CATEGORY_ID' => 1,
        '!UF_CRM_1620381200' => false, // Поле заполнено
    ];

    $select = ['ID', 'TITLE', 'UF_CRM_1620381200'];

    $dbDeals = \Bitrix\Crm\DealTable::getList([
        'filter' => $filter,
        'select' => $select,
        'order' => ['ID' => 'ASC'],
    ]);

    while ($deal = $dbDeals->fetch()) {
        $deals[$deal['ID']] = $deal;
    }

    return $deals;
}

function processDeals() {
    $result = [];
    $deals = getFilteredDeals();

    foreach ($deals as $dealId => $deal) {
        $history = Lib\Handler::getDealStageHistory($dealId);
        $periods = Lib\Handler::analyzeC1_11Periods($history);
        if (!empty($periods)) {
            $totalDays = 0;
            foreach ($periods as $period) {
                $totalDays += $period['days_in_stage'];
            }

            $result[$dealId] = [
                'deal_id' => $dealId,
                'deal_title' => $deal['TITLE'],
                'periods' => $periods,
                'total_days_in_c1_11' => $totalDays
            ];
        }
    }

    return $result;
}

function printResults($results) {
    echo '<table border="1" cellpadding="5" cellspacing="0">';
    echo '<tr><th>ID сделки</th><th>Название</th><th>Период в C1:11</th><th>Дней в периоде</th><th>Всего дней в C1:11</th></tr>';

    foreach ($results as $dealId => $data) {
        $rowspan = count($data['periods']);
        $firstRow = true;

        foreach ($data['periods'] as $index => $period) {
            echo '<tr>';

            if ($firstRow) {
                echo '<td rowspan="' . $rowspan . '">' . $dealId . '</td>';
                echo '<td rowspan="' . $rowspan . '">' . htmlspecialchars($data['deal_title']) . '</td>';
                $firstRow = false;
            }

            echo '<td>';
            echo $period['enter_date']->format('d.m.Y') . ' - ' . $period['exit_date']->format('d.m.Y');
            if (isset($period['is_current'])) {
                echo ' (текущий)';
            }
            echo '</td>';

            echo '<td>' . $period['days_in_stage'] . ' дн.</td>';

            if ($index === 0) {
                echo '<td rowspan="' . $rowspan . '">' . $data['total_days_in_c1_11'] . ' дн.</td>';
            }

            echo '</tr>';
        }
    }

    echo '</table>';
}
\Bitrix\Main\Loader::includeModule('crm');
$results = processDeals();
if (!empty($results)) {
    printResults($results);
    $factory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

    foreach ($results as $result) {
        $deal = $factory->getItem($result['deal_id']);
        $deal->set('UF_CRM_1766142839', (int)$result['total_days_in_c1_11']);
        $operation = $factory->getUpdateOperation($deal);
        $operation->disableCheckAccess()
        ->disableCheckWorkflows()
        ->disableFieldProcession()
        ->disableFieldProcession()
        ->disableCheckRequiredUserFields()
        ->disableSaveToHistory()
        ->disableBizProc()
        ->disableAutomation();
        $res = $operation->launch();
        if(!$res->isSuccess()) {
            echo '<pre>',print_r($res->getErrorMessages(),1),'</pre>';
        }
    }
} else {
    echo 'Не найдено сделок, соответствующих условиям.';
}
?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
