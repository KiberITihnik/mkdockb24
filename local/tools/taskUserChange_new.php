<?php

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
$DOCUMENT_ROOT = $_SERVER['DOCUMENT_ROOT'];

const NO_KEEP_STATISTIC = true;
const STOP_STATISTICS = true;
const NO_AGENT_STATISTIC = 'Y';
const NOT_CHECK_PERMISSIONS = true;
const BX_NO_ACCELERATOR_RESET = true;
const DisableEventsCheck = true;
const NO_AGENT_CHECK = true;

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

@set_time_limit(0);
@ignore_user_abort(true);

try {
    \Bitrix\Main\Loader::requireModule('iblock');
} catch (\Exception $e) {
    die($e->getMessage());
}

$objAbsenceList = \CIBlockElement::GetList(
    ['ID'=>'DESC'],
    [
        'IBLOCK_ID' => 3,
        '<=DATE_ACTIVE_FROM' => date('d.m.Y', time()),
        '>=DATE_ACTIVE_TO' => date('d.m.Y', time()),
        'CHECK_PERMISSIONS' => 'N',
        '!PROPERTY_ZUP_INTEGRATION' => 288,
    ],
    false,
    false,
    ['ID', 'IBLOCK_ID', 'PROPERTY_1', 'ACTIVE_TO', 'ACTIVE_FROM']
);

$strAbsenceIds = '';
while ($arrAbsence = $objAbsenceList->GetNext()){
    if ($strAbsenceIds === '') {
        $strAbsenceIds .= $arrAbsence['ID'];
    } else {
        $strAbsenceIds .=  ', ' . $arrAbsence['ID'];
    }
    $arrAbsences[] = $arrAbsence;
}
echo 'На текущее время найдены следующие отсутствия: ' . $strAbsenceIds . '.' . PHP_EOL;
if (empty($arrAbsences)) die('Получен пустой список отсутствий.');
unset($objAbsenceList, $arrAbsence, $strAbsenceIds);

try {
    \Bitrix\Main\Loader::requireModule('tasks');
} catch (\Exception $e) {
    die($e->getMessage());
}

echo PHP_EOL;
foreach ($arrAbsences as $arrAbsenceData) {
    if (empty($arrAbsenceData['PROPERTY_1_VALUE']) || empty($arrAbsenceData['ACTIVE_TO'])) continue;

    try {
        $arrTaskList = \Bitrix\Tasks\TaskTable::getList([
            'filter' => [
                'RESPONSIBLE_ID' => $arrAbsenceData['PROPERTY_1_VALUE'],
                '!STATUS'=>'5',
            ],
            'select' => ['ID']
        ])->fetchAll();
    } catch (\Exception $e) {
        die($e->getMessage());
    }
    if (empty($arrTaskList)) continue;

    $changeUser = \CUser::GetByID($arrAbsenceData['PROPERTY_1_VALUE'])->Fetch()['UF_REPLACEMENT_USER'];
    if (empty($changeUser)) continue;

    try {
        $objDateTime = new DateTime();
    } catch (\Exception $e) {
        die($e->getMessage());
    }
    $objDateTime->setTimestamp(strtotime($arrAbsenceData['ACTIVE_TO']) + 86400);
    $agentStartDate = $objDateTime->format('d.m.Y H:i:s');

    $strTaskIds = '';
    foreach ($arrTaskList as $arrTask) {
        try {
            $taskItem = \CTaskItem::getInstance($arrTask['ID'], 3073);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        try {
            $taskItem->update(['RESPONSIBLE_ID' => $changeUser]);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        if ($strTaskIds === '') {
            $strTaskIds .= $arrTask['ID'];
        } else {
            $strTaskIds .= ', ' . $arrTask['ID'];
        }

        \CAgent::AddAgent("transferTaskToOwner({$arrTask['ID']},{$arrAbsenceData['PROPERTY_1_VALUE']},{$changeUser});",
            '',
            'Y',
            0,
            '',
            'Y',
            $agentStartDate,
            30);
    }

    try {
        \Bitrix\Main\Loader::requireModule('bizproc');
    } catch (\Exception $e) {
        die($e->getMessage());
    }

    $objBPTaskList = CBPTaskService::GetList(
        ['ID' => 'DESC'],
        [
            'USER_ID' => $arrAbsenceData['PROPERTY_1_VALUE'],
            'STATUS' => '0',
            'CHECK_PERMISSIONS' => 'N',
        ]
    );

    $strBPTaskIds = '';
    while ($arrBPTask = $objBPTaskList->Fetch()) {
        try {
            \CBPDocument::delegateTasks($arrAbsenceData['PROPERTY_1_VALUE'], $changeUser, $arrBPTask['ID']);
        } catch (\Exception $e) {
            die($e->getMessage());
        }

        if ($strBPTaskIds === '') {
            $strBPTaskIds .= $arrBPTask['ID'];
        } else {
            $strBPTaskIds .= ', ' . $arrBPTask['ID'];
        }

        \CAgent::AddAgent(
            "checkBPTask({$arrBPTask['ID']},{$changeUser},{$arrAbsenceData['PROPERTY_1_VALUE']});",
            '',
            'Y',
            0,
            '',
            'Y',
            $agentStartDate,
            30
        );
    }

    echo 'ID отсутствия: ' . $arrAbsenceData['ID'] .
        ', ID заменяющего сотрудника: ' . $changeUser .
        ', ID изменённых задач: ' . $strTaskIds .
        ', ID делегированных заданий бизнес-процессов: ' . $strBPTaskIds . '.' .
        PHP_EOL;
}

\CMain::FinalActions();