<?php

function file_log($dataItem = '', $fileName = 'log')
{
    $FILE_APPEND = 8;
    $printData = "\n";
    if (func_num_args() === 0) {
        $FILE_APPEND = 0;
        $printData = '';
    }
    if (is_array($dataItem) || is_object($dataItem)) {
        $printData .= var_export($dataItem, true);
    } elseif (is_bool($dataItem)) {
        $printData .= $dataItem ? 'bool true' : 'bool false';
        $printData .= "\n";
    } elseif (is_null($dataItem)) {
        $printData .= 'NULL' . "\n";
    } else {
        $printData .= $dataItem . "\n";
    }
    file_put_contents('/home/bitrix/www/local/log/' . $fileName . '.log', $printData, $FILE_APPEND | LOCK_EX);
}


// ------------------ TaskUserChange Start ------------------

function transferTaskToOwner($taskID, $owner, $changeUser = ''): void
{
    // ВРЕМЕННОЕ РЕШЕНИЕ.
    // НА 07.04.2025 НЕ РАБОТАЕТ CTaskItem->delegate ИЗ ЭТОЙ ФУНКЦИИ
    $params = base64_encode(json_encode([
        'TASK_ID' => $taskID,
        'OWNER' => $owner,
        'CHANGE_USER' => $changeUser,
    ]));
    exec('php /home/bitrix/www/local/lib/features/taskuserchange/main.php ' . $params);
}

function checkBPTask($ID,$FROM_USER,$TO_USER){
    if(CModule::IncludeModule('bizproc')){
        $errors = [];
        $bpTaskService = new CBPAllTaskService(false);
        $task = $bpTaskService->GetList(['ID'=>'DESC'],[
            'ID' => $ID,
            'STATUS' => '0'
        ])->Fetch();
        if($task){
            CBPDocument::delegateTasks($FROM_USER,$TO_USER,$task['ID'],$errors);
        }
    }
}

// ------------------ TaskUserChange End ------------------

function getSiteDomainById($lid)
{
    $intranetSite = \Bitrix\Main\SiteTable::getRow([
        'filter' => ['LID' => $lid],
        'select' => ['SERVER_NAME', 'SITE_DOMAIN' => 'DOMAIN.DOMAIN'],
        'runtime' => [
            new \Bitrix\Main\Entity\ReferenceField(
                'DOMAIN',
                \Bitrix\Main\SiteDomainTable::class,
                ['=this.LID' => 'ref.LID'],
                ['join_type' => 'LEFT']
            )
        ]
    ]);

    if (!empty($intranetSite)) {
        $domain = $intranetSite['SERVER_NAME'] ?: $intranetSite['SITE_DOMAIN'];
    }

    if (empty($domain)) {
        $domain = \Bitrix\Main\Config\Option::get("main", "server_name", $_SERVER['SERVER_NAME']);
    }

    return $domain;
}

function pluralForm($n, array $forms)
{
    $i = (($n % 10 == 1 && $n % 100 != 11) ? 0 : ($n % 10 >= 2 && $n % 10 <= 4 && ($n % 100 < 10 || $n % 100 >= 20) ? 1 : 2));

    return isset($forms[$i]) ? $forms[$i] : '';
}

function getNeedRequestTooltip()
{
    $settings = \Bitrix\Iblock\Elements\ElementCustomSettingsTable::getRow([
        'select' => ['TOOLTIP' => 'OBJECT_NEED_REQUEST_DOCS_TEXT.VALUE']
    ]);

    if (!empty($settings['TOOLTIP'])) {
        $settings['TOOLTIP'] = unserialize($settings['TOOLTIP'])['TEXT'];
    }

    return $settings['TOOLTIP'] ?? '';
}