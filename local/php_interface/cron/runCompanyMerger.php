<?php
//Поиск и объединение дубликатов компаний с кодом услуги ТЭ ЮЛ

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);


$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

file_put_contents('/home/bitrix/www/local/log/mergeCompaniesInfo.log', 'Начало: ' . date('d.m.Y H:i:s') . PHP_EOL, FILE_APPEND);
try {
    \Bitrix\Main\Loader::includeModule('crm');
} catch (\Bitrix\Main\LoaderException $e) {
    die($e);
}

$companyFactory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(CCrmOwnerType::Company);
$companyItems = $companyFactory->getItems(['order' => ['TITLE' => 'ASC'], 'filter' => ['UF_CRM_1614705167584' => 122, '!UF_CRM_1614706087461' => false], 'select' => ['ID', 'TITLE', 'UF_CRM_1614706087461']]);

$allCompanies = [];
foreach ($companyItems as $companyItem) {
    $formattedDate = new \Bitrix\Main\Type\DateTime($companyItem['UF_CRM_1614706087461']);
    $allCompanies[$companyItem['ID']] = ['title' => $companyItem['TITLE'], 'date' => $formattedDate->format('d.m.Y')];
}
unset($companyItems);
unset($companyItem);

try {
    $companyManager = new \Bitrix\Crm\Merger\CompanyMerger(3073, false);
} catch (\Bitrix\Main\ArgumentException $e) {
    die($e);
}

$mergedCompanies = [];
$result = [];
foreach ($allCompanies as $companyID1 => $companyData1) {
    if (in_array($companyID1, $mergedCompanies)) continue;

    $sameCompanies = [];
    foreach ($allCompanies as $companyID2 => $companyData2) {
        if ($companyData1['title'] == $companyData2['title']) $sameCompanies[$companyID2] = $companyData2['date'];
    }
    if (count($sameCompanies) == 1) continue;

    foreach ($sameCompanies as $sameCompanyID => $ignored) {
        $mergedCompanies[] = $sameCompanyID;
    }

    $recentDate = max(array_map('strtotime', $sameCompanies));
    $newestCompany = array_search(date('d.m.Y', $recentDate), $sameCompanies);
    unset($sameCompanies[$newestCompany]);

    try {
        $companyManager->mergeBatch(array_keys($sameCompanies), $newestCompany);
    } catch (\Bitrix\Crm\Merger\EntityMergerException $e) {
        die($e);
    }

    $result[] = ['Del' => array_keys($sameCompanies), 'Sta' => $newestCompany];
}
file_put_contents('/home/bitrix/www/local/log/mergeCompanies.json', json_encode($result).PHP_EOL, FILE_APPEND);
file_put_contents('/home/bitrix/www/local/log/mergeCompaniesInfo.log', 'Конец: ' . date('d.m.Y H:i:s') . PHP_EOL, FILE_APPEND);