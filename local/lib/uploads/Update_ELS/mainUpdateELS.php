<?php
use Bitrix\Main;
use Bitrix\Crm\Item;
use Bitrix\Crm\Service;

require_once('config.php');
require_once('tools.php');

ini_set('max_execution_time', '0');
ini_set('max_input_vars', '10000');
ini_set('max_input_time', '0');
ini_set('memory_limit', '-1');

ini_set('display_errors', 'on');

define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");


class MainUpdateELS
{
    protected $elsDB = '';

    protected $partCsvFile = '';
    protected $errorLogFile = '';

    protected $arCsvFileKeys = [];
    protected $arServiceCode = [];


    public function __construct($file)
    {
        $this->elsDB = 'b_crm_dynamic_items_'.ELS_ID;

        $this->partCsvFile = $file;
        $this->errorLogFile = DIR_LOGS.'/Errors_'.Date('Y-m-d').'.log';

        $this->arCsvFileKeys = FILE_CSV_KEYS;
        //$this->arServiceCode = AR_KOD_USLUGI;

        $this->parseFile();
    }

    public function parseFile()
    {
        while (ob_get_level()) {
            ob_end_flush();
        }
        ob_start();

        Logs('Запуск основного скрипта mainUpdateELS.php'.PHP_EOL);
        $timeStart = microtime(true);
        
        if (!CModule::IncludeModule("crm")) die('Не доступен модуль CRM');
        global $DB;
        $dealProvider = new CCrmDeal(false);
        
        $factoryDeal = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $factoryCompany = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);
        $factoryEls = Service\Container::getInstance()->getFactory(ELS_ID);
        
        $filePath = $this->partCsvFile;

        $i = 0;
        //function readCsvFileYield($filePath, $buffer = 2000)
        foreach (readCsvFileYield($filePath, 1000) as $arData) 
        {
            $i++;
            
            //  Не забыть удалить!!!
            // if ($i > 50) continue;

            $timeDebug = microtime(true);

            $arData = clearBadCharsInArray($arData);
            $arTest = array_combine($this->arCsvFileKeys, $arData);
            if ($arTest === false) {
                LogsErrorToFile('Ошибка, Неправильно прочитана CSV строка!', $this->errorLogFile, ['Line №: ' => $i]);
                continue;
            }
            unset($arTest);
            
            $sourceEls = $arData[0];
            if (!isset($sourceEls) || $sourceEls == '') {
                LogsErrorToFile('Ошибка, Отсутствует ЕЛС!', $this->errorLogFile, ['Line №: ' => $i]);
                continue;
            }

            $query = "SELECT ID FROM $this->elsDB WHERE TITLE='$sourceEls'";
            $searchRes = $DB->Query($query)->Fetch()['ID'];

            $timeOperation = microtime(true) - $timeDebug;
            echo "Поиск ЕЛС через DB Query: $timeOperation сек.".PHP_EOL;
            $timeDebug = microtime(true);

            if ($searchRes) {
                $bitrixElsID = $searchRes;
                Logs("Найден ЕЛС: $sourceEls, Битрикс ID = $bitrixElsID");
            } else {
                $createElsObject = $factoryEls->createItem();
                $createElsObject->setTitle($sourceEls);
                $addOperation = $factoryEls->getAddOperation($createElsObject)
                    ->disableBizProc()
                    ->disableAutomation()
                    ->disableCheckAccess()
                    ->disableCheckFields();
                $res = $addOperation->launch();
                if (!$res->isSuccess()) {
                    LogsErrorToFile('Ошибка при создании нового ЕЛС (СП): ' . print_r($res->getErrorMessages(), true), $this->errorLogFile, ['Line №: ' => $i]);
                    continue;
                }
                $bitrixElsID = $createElsObject->getid();
                Logs("Создан новый ЕЛС: $sourceEls, Битрикс ID = $bitrixElsID");
                unset($createElsObject);

                $timeOperation = microtime(true) - $timeDebug;
                echo "Создание ЕЛС через фабрику: $timeOperation сек.".PHP_EOL;
                $timeDebug = microtime(true);

            }
            unset($searchRes);

            $count = 0;
            foreach ($arData as $principal) {
                $count++;
                $arFilter = [];
                if ($count === 1) continue;         // ELS
                if ($count === 2) $arFilter[FIELDS_SERVICE_CODE] = 120; // ЭЭ ФЛ
                if ($count === 3) $arFilter[FIELDS_SERVICE_CODE] = 121; // ТЭ ФЛ
                if ($principal === '') continue;     // Null principal

                $arFilter[FIELD_LS] = $principal;
                $arSelect = ['ID', FIELD_ELS, FIELD_PARENT_ELS_ID];
                $itemCompany = $factoryCompany->getItems(['filter' => $arFilter, 'select' => $arSelect])[0];
                if (!$itemCompany) {
                    LogsErrorToFile("Ошибка, в Битриксе не найден принципал: $principal !", $this->errorLogFile, ['Line №: ' => $i]);
                    continue;
                }
                
                $arCompany = $itemCompany->getData();
                unset($arFilter, $arSelect);

                $timeOperation = microtime(true) - $timeDebug;
                echo "Поиск принципала через фабрику: $timeOperation сек.".PHP_EOL;
                $timeDebug = microtime(true);

                echo "ЛС $principal (ID={$arCompany['ID']}) ЕЛС {$arCompany[FIELD_ELS]} ({$arCompany[FIELD_PARENT_ELS_ID]})".PHP_EOL;

                if (!isset($arCompany) || $arCompany['ID'] == '') {
                    LogsErrorToFile("Ошибка, в Битриксе не найден принципал: $principal !", $this->errorLogFile, ['Line №: ' => $i]);
                    continue;
                }
                
                //$isPrincipalConnected = ($arCompany[FIELD_ELS] == $sourceEls 
                //            && $arCompany[FIELD_PARENT_ELS_ID] == $bitrixElsID);

                //if (!$isPrincipalConnected) {
				
                $itemCompany->set(FIELD_ELS, $sourceEls);
                $itemCompany->set(FIELD_PARENT_ELS_ID, $bitrixElsID);

                $updateOperation = $factoryCompany->getUpdateOperation($itemCompany)
                    ->disableCheckAccess()
                    ->disableAutomation()
                    ->disableBizProc()
                    ->disableFieldProcession();

                $updateResult = $updateOperation->launch();

                if (!$updateResult->isSuccess()) {
                    LogsErrorToFile("Ошибка, Нет доступа update данных компании $principal !", $this->errorLogFile, ['Line №: ' => $i]);
                    continue;
                }
                Logs("Лицевой счет: $principal, успешно связан с ЕЛС: $sourceEls (Битрикс ID = $bitrixElsID)");

                $timeOperation = microtime(true) - $timeDebug;
                echo "Привязка принципала к ЕЛС через фабрику: $timeOperation сек.".PHP_EOL;
                $timeDebug = microtime(true);
                unset($itemCompany);
                unset($arCompany);
            }
            unset($principal);

            $timeDebug = microtime(true);
            unset($arData);
            echo 'Memory usage true: '. round(memory_get_usage(true) / 1024 / 1024, 0) . ' MB'. PHP_EOL;
            echo '------------------------------------------------------------------------------'.PHP_EOL;
        }

        echo PHP_EOL;
        Logs('Окончание работы основного скрипта mainUpdateUL.php');

        $workTime = microtime(true) - $timeStart;
        Logs("Время работы скрипта: $workTime сек");
        Logs("обработано : $i ЕЛС");

        ob_end_flush();
    }

}


$import = new MainUpdateELS($argv[1]);
