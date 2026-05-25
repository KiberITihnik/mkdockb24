<?php
//TODO задан ID инфоблока = 105; Для получения свойства элемента используется старый метод \CIBlockElement::GetList
namespace Local\Services\BovidSlider;

use Bitrix\Main\Loader;
use CIBlockElement;
use Local\Integrations\Tools\Loggers\LogToFile;
use Local\Tools\WebService\CurlWebService;
use Bitrix\Main\Mail\Event;
use Bitrix\Iblock\ElementTable;

class BovidSliderService
{
    /**
     * @var
     */
    private $connection;
    private $connection1;
    private $baseLogDirectory;
    const BOVID_RESERVE = 105;
    const ERRORBOVID = 106;
    const PROPERTY_BOVID = 'VALUE_CONSTANT_BOVID';

    public function __construct()
    {
        Loader::includeModule('iblock');
        /*$this->connection = \Bitrix\Main\Application::getConnection('pgsql');
        if (!$this->connection) {
            echo 'Connection to pgsql is aborted!', PHP_EOL;
            exit();
        }*/

        $this->connection1 = \Bitrix\Main\Application::getConnection('pgsql1');
        if (!$this->connection1) {
            echo 'Connection to pgsql1 is aborted!', PHP_EOL;
            exit();
        }

        $this->baseLogDirectory = $_SERVER['DOCUMENT_ROOT'] . '/local/log/services/bovid/';
        //TODO Логирование
    }


    //  Service internal area

    private function getPgData($sql, $pgsql = 'pgsql')
    {
        $result = [];
        $recordset = $this->connection1->query($sql);
       /* if ($pgsql === 'pgsql') {
            $recordset = $this->connection->query($sql);
        } else {
            $recordset = $this->connection1->query($sql);
        }*/
        $error = pg_last_error();
        if ($error) {
            $this->logErrorConnection($error);
        } else {
            while ($record = pg_fetch_row($recordset)) {
                $result = $record;
            }
        }

        return $result;
    }

    private function sendErrorEmailNotification($errorMessage) {
        $emails = [];
        $filter = ['IBLOCK_ID' => self::ERRORBOVID, '=ACTIVE' => 'Y',];
        $select = ['NAME',];
        $elements = ElementTable::getList([
            'select' => $select,
            'filter' => $filter,
        ]);

        while ($element = $elements->fetch()) {
            $emails[] = $element['NAME'];
        }

        foreach ($emails as $email) {
            Event::send(array(
                "EVENT_NAME" => "ERROR_NOTIFICATION_BOVID",
                "LID" => "s1",
                "C_FIELDS" => array(
                    "TEXT" => "Сбой Бовид, подключены Константы Бовид",
                    "DATE_TIME" => date('Y-m-d H:i:s'),
                    "ERROR_MESSAGE" => $errorMessage,
                    "EMAIL" => $email,
                ),
            ));
        }
    }
    private function getElementByCode($code)
    {
        $element = \Bitrix\Iblock\Elements\ElementBovidsliderTable::getList([
            'select' => ['ID', 'CODE', 'DATA_FROM_BD'],
            'filter' => [
                'CODE' => $code
            ],
        ])->fetchObject();
        return $element;
    }

    private function setElementPropertyValue($element, $result, $final = false)
    {
        if ($result) {
            // Установим новое значение для данного свойства данного элемента
            CIBlockElement::SetPropertyValuesEx(
                $element->getId(), false, array('DATA_FROM_BD' => $result[0])
            );
        }

        $this->logFetchData($element['CODE'], $result[0], $final);
    }

    private function getElementPropertyValueReserve($elementCode)
    {
        Loader::includeModule('iblock');

        $element = \Bitrix\Iblock\ElementTable::getList(array(
            'select' => array('ID'),
            'filter' => array(
                'IBLOCK_ID' => self::BOVID_RESERVE,
                '=CODE' => $elementCode,
                '=ACTIVE' => 'Y'
            )
        ))->fetch();

        if (!$element) { return; }
        $elementID = $element['ID'];

        // Получение свойств элемента инфоблока
        $elementProps = \CIBlockElement::GetList(array(), array(
            'IBLOCK_ID' => self::BOVID_RESERVE,
            'ID' => $elementID
        ))->GetNextElement();
        $valueConstantBovid = null;
        if ($elementProps) {
            $arProps = $elementProps->GetProperties();

            foreach ($arProps as $arProp) {
                if ($arProp['CODE'] == self::PROPERTY_BOVID) {
                    $valueConstantBovid = $arProp['VALUE'];
                }
            }
        }
        return $valueConstantBovid;
    }
    private function logFetchData($property, $value, $final)
    {
        $file = $this->baseLogDirectory . 'fetchdata_' . date('Y-m-d') . '.log';
        $line = str_pad($property, 30) . '= ' . $value;

        $prefix = date('H:i:s') . '  ';
        file_put_contents($file, $prefix . $line . PHP_EOL, FILE_APPEND);
        if ($final) {
            file_put_contents($file, $prefix . '--------------------------' . PHP_EOL, FILE_APPEND);
        }

    }
    private function logErrorConnection($error)
    {
        $file = $this->baseLogDirectory . 'errorconnect_' . date('Y-m-d') . '.log';

        $prefix = date('H:i:s') . '  ';
        file_put_contents($file, $prefix . print_r($error, true), FILE_APPEND);
        file_put_contents($file, $prefix . '--------------------------' . PHP_EOL, FILE_APPEND);
    }
    private function  sendingFinalValue($elementCode, $element, $result){
        $final = false;
        $value = (empty($result) || is_null($result)) ? $this->getElementPropertyValueReserve($elementCode) : $result;
        if ($elementCode == 'countmobilepeopleReserve') $final = true;
        $this->setElementPropertyValue($element, $value, $final);
    }

    //  Requests and result data save area
    private function getCountPeopleInOffice()               // №3 at Excel
    {
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" 
            WHERE "Channel" = \'CHANNEL.VIDEOCHAT\' 
            AND "TimeRegistered" > date_trunc(\'month\', current_date)';

        $sum = 0;
        $successCount = 0; // Счетчик живых баз

        $connections = [
            'base_primary' => $this->connection,
            'base_secondary' => $this->connection1
        ];

        foreach ($connections as $key => $conn) {
            if ($key == 'base_primary') {
                continue;
            }
            try {
                $recordset = $conn->query($sql);
                if ($recordset && ($record = pg_fetch_row($recordset))) {
                    $sum += (int)$record[0];
                    $successCount++; // База ответила, данные есть
                }
            } catch (\Exception $e) {
                $errorMsg = "Недоступна база $key: " . $e->getMessage();
                $this->logErrorConnection($errorMsg);
                // Email шлем, но не падаем, надеемся на вторую базу
                $this->sendErrorEmailNotification($errorMsg);
            }
        }

        // КРИТИЧЕСКИЙ МОМЕНТ: если ни одна база не ответила
        if ($successCount === 0) {
            $criticalError = "Критическая ошибка: Все источники данных PostgreSQL недоступны.";
            $this->logErrorConnection($criticalError);

            // Прерываем выполнение.
            // Выбрасываем исключение, чтобы вызывающий метод (setCountPeopleInOffice) понял, что данных НЕТ
            throw new \Exception($criticalError);
        }

        return [(string)$sum];

    }

    public function setCountPeopleInOffice()
    {
        try {
            $code = 'countpeopleinoffice';
            $elementCode = "countpeopleinofficeReserve";
            $element = $this->getElementByCode($code);
            $result = $this->getCountPeopleInOffice();
            $this->sendingFinalValue($elementCode, $element, $result);
            // тут логика сохранения в Битрикс
        } catch (\Exception $e) {
            // Просто тихо записываем в лог, что обновление не удалось
            self::getLogger("errorBovid.log")->logData("Skip update: ", [$e->getMessage()], true);
        }

    }

    private function getCountPeopleInOfficeMonth()           // №4 at Excel
    {
        //$sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.VIDEOCHAT\' and "TimeRegistered">date_trunc(\'month\', current_date)';
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel" = \'CHANNEL.VIDEOCHAT\' and "TimeRegistered" > CURRENT_DATE';
        $result = 0;
        //$result = $this->getPgData($sql);
        $result1 = $this->getPgData($sql, 'pgsql1');

        $sum = (int)$result[0] + (int)$result1[0];

        return array((string)$sum);
    }

    public function setCountPeopleInOfficeMonth()
    {
        $code = 'countpeopleinofficemonth';
        $elementCode = "countpeopleinofficemonthReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountPeopleInOfficeMonth();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getAvgWaiting()                         // №5 at Excel
    {
        $curl = new CurlWebService();
        $url = 'http://rest2-portal.uralsbyt.ru/api/v1/eomean/';
        $params = ['eoid' => '13'];
        $method = $curl::METHOD_GET;

        $json = $curl->request($url, $params, $method);
        $res = json_decode($json, true);
        $mean = (isset($res[0]['mean']) && is_numeric($res[0]['mean'])) ? (int)(min(round($res[0]['mean'] / 60), 30)) : (int)(min(round(300 / 60), 30));
        return [$mean];
    }

    public function setAvgWaiting()
    {
        $code = 'avgwaiting';
        $elementCode = "avgwaitingReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getAvgWaiting();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountPeoplePreEntry($pgsql = 'pgsql')               // №6 at Excel
    {
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.VIDEOCHAT\' and "QueueId"=\'42\' and "TimeRegistered">date_trunc(\'month\', current_date)';

        if($pgsql === 'pgsql') {
            $result = $this->getPgData($sql);
        } else{
            $result = $this->getPgData($sql, 'pgsql1');
        }

        return $result;
    }

    public function setCountPeoplePreEntry()
    {
        $code = 'countpeoplepreentry';
        $elementCode = "countpeoplepreentryReserve";
        $element = $this->getElementByCode($code);
        $result = 0;
        //$result = $this->getCountPeoplePreEntry();
        $result1 = $this->getCountPeoplePreEntry('pgsql1');

        $sum = $result[0] * 13 + $result1[0] * 13;
        $resultArr = array((string)$sum);
        $this->sendingFinalValue($elementCode, $element, $resultArr);
    }

    private function getCountPeopleCallToday()              // №7 at Excel
    {
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.VOICE\' and "TimeRegistered">CURRENT_DATE';
        return $this->getPgData($sql, 'pgsql1');
    }

    public function setCountPeopleCallToday()
    {
        $code = 'countpeoplecalltoday';
        $elementCode = "countpeoplecalltodayReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountPeopleCallToday();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountPeopleCall()                   // №8 at Excel
    {
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.VOICE\' and "TimeRegistered">date_trunc(\'month\', current_date)';
        return $this->getPgData($sql, 'pgsql1');
    }

    public function setCountPeopleCall()
    {
        $code = 'countcallpeople';
        $elementCode = "countcallpeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountPeopleCall();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountCallBack()                     // №9 at Excel
    {
        //$sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.BACKCALL\' and "TimeRegistered">date_trunc(\'month\', current_date)';
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "Channel"=\'CHANNEL.VOICE\' and "TimeRegistered" > date_trunc(\'month\', current_date)';
        return $this->getPgData($sql, 'pgsql1');
    }

    public function setCountCallBack()
    {
        $code = 'countcallback';
        $elementCode = "countcallbackReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountCallBack();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountActiveLinePeople()            // №10 at Excel
    {
        //$sql = 'SELECT count("OPERATOR_ID") FROM "CALC"."V_OPERATOR_STATUSES" where "STATUS_CODE" in (\'InWork\',\'Ready\')';
        $sql = 'SELECT count("OPERATOR_ID") FROM "CALC"."V_OPERATOR_STATUSES" where "STATUS_CODE" in (\'Ready\',\'InWork\');';
        $result = 0;
        //$result = $this->getPgData($sql);
        $result1 = $this->getPgData($sql, 'pgsql1');

        $sum = (int)$result[0] + (int)$result1[0];
        return array((string)$sum);
    }

    public function setCountActiveLinePeople()
    {
        $code = 'countactivelinepeople';
        $elementCode = "countactivelinepeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountActiveLinePeople();

        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountChatPeople()                   // №11 at Excel
    {
        $sql = 'SELECT count("Id") FROM "CALC"."REQUESTSVIEW" where "QueueId" in (11, 47) and "TimeRegistered">CURRENT_DATE';
        return $this->getPgData($sql, 'pgsql1');
    }

    public function setCountChatPeople()
    {
        $code = 'countchatpeople';
        $elementCode = "countchatpeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountChatPeople();

        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountChatPeopleMonth()              // №12 at Excel
    {
        $sql = 'SELECT count(*) FROM "CALC"."REQUESTSVIEW" where "QueueId" in (11, 47) and "TimeRegistered">date_trunc(\'month\', current_date)';
        return $this->getPgData($sql, 'pgsql1');
    }

    public function setCountChatPeopleMonth()
    {
        $code = 'countchatpeoplemonth';
        $elementCode = "countchatpeoplemonthReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountChatPeopleMonth();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountSitePeople()                   // №13 at Excel
    {
        $date = date('d.m.Y');
        $filter = [
            '=SOURCE_ID' => '2',               // Интернет-приемная
            '=BEGINDATE' => $date,
        ];
        $dbDeal = \Bitrix\Crm\DealTable::getList(['filter' => $filter, 'select' => ['ID']]);
        $result = count($dbDeal->fetchAll());
        return [$result];
    }

    public function setCountSitePeople()
    {
        $code = 'countsitepeople';
        $elementCode = "countsitepeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountSitePeople();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountSitePeopleMonth()               // №14 at Excel
    {
        $date = '01.' . date('m.Y');      // first day of current month
        $filter = [
            '=SOURCE_ID' => '2',              // Интернет-приемная
            '>=BEGINDATE' => $date,
        ];
        $dbDeal = \Bitrix\Crm\DealTable::getList(['filter' => $filter, 'select' => ['ID']]);
        $result = count($dbDeal->fetchAll());
        return [$result];
    }

    public function setCountSitePeopleMonth()
    {
        $code = 'countsitepeoplemonth';
        $elementCode = "countsitepeoplemonthReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountSitePeopleMonth();
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountFetchChatPeople()              // №15 at Excel
    {
        return false;                                       // mock function, manual enter will be
    }

    public function setCountFetchChatPeople()
    {
        $code = 'countfetchchatpeople';
        $element = $this->getElementByCode($code);
        $result = $this->getCountFetchChatPeople();
        $this->setElementPropertyValue($element, $result);
    }

    private function getCountFetchSitePeople()              // №16 at Excel
    {
        return false;                                       // mock function, manual enter will be
    }

    public function setCountFetchSitePeople()
    {
        $code = 'countfetchsitepeople';
        $element = $this->getElementByCode($code);
        $result = $this->getCountFetchSitePeople();
        $this->setElementPropertyValue($element, $result);
    }

    private function getCountFetchLkPeople()                // №17 at Excel
    {
        return false;                                       // mock function, manual enter will be
    }

    public function setCountFetchLkPeople()
    {
        $code = 'countfetchlkpeople';
        $element = $this->getElementByCode($code);
        $result = $this->getCountFetchLkPeople();
        $this->setElementPropertyValue($element, $result);
    }

    private function getCountLkPeople($element)            // №18 at Excel
    {
        $value = (int)($element->get('DATA_FROM_BD')->getValue());
        $delta = (int)(floor(rand(10, 39) / 10));          // Random at [1,2,3] with equal probability
        $result = strval($value + $delta);
        return [$result];
    }

    public function setCountLkPeople()
    {
        $code = 'countlkpeople';
        $elementCode = "countlkpeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountLkPeople($element);
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private function getCountMobilePeople($element)       // №19 at Excel
    {
        $value = (int)($element->get('DATA_FROM_BD')->getValue());
        $delta = (int)(floor(rand(0, 133) / 100));       // Random at [0,1] with probability: (0->0.75, 1->0.25)
        $result = strval($value + $delta);
        return [$result];
    }

    public function setCountMobilePeople()
    {
        $code = 'countmobilepeople';
        $elementCode = "countmobilepeopleReserve";
        $element = $this->getElementByCode($code);
        $result = $this->getCountMobilePeople($element);
        $this->sendingFinalValue($elementCode, $element, $result);
    }

    private static function getLogger($logFileName) {
        $logDir = $_SERVER["DOCUMENT_ROOT"] . '/local/log/services/bovid/error/';

        if (!is_dir($logDir)) {
            mkdir($logDir, 0755, true);
        }
        return new LogToFile($logDir . $logFileName);
    }
}