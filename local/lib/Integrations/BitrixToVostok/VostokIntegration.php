<?php


namespace Local\Integrations\BitrixToVostok;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Type\DateTime;
use Local\Tools\WebService\SoapClientService;


class VostokIntegration extends SoapClientService
{
    public const METHOD_GET_LIST_PU = 'get_list_pu';
    public const METHOD_CREATE_JOB = 'CreateJob';
    public const METHOD_GET_LIST_DATE = 'get_list_date';
    private const ENTITY_TYPE = 2;

    /** @var string сервер ИС Энергоучёт для прода */
    public const WSDL_PROD = 'http://10.88.46.10/GIS_FL/ws/FLLKExchange.1cws?wsdl';

    /** @var string сервер ИС Энергоучёт для разработки */
    public const WSDL_DEV = 'http://10.88.75.10/GIS_FL_TEST/ws/FLLKExchange.1cws?wsdl';

    //protected $wsdl = self::WSDL_DEV;
    protected $wsdl = self::WSDL_PROD;

    /**
     * VostokIntegration constructor.
     * @throws \Bitrix\Main\LoaderException
     */
    public function __construct()
    {
        parent::__construct();
        \Bitrix\Main\Loader::IncludeModule('crm');
        //$this->wsdl = self::WSDL_DEV;
        $this->wsdl = self::WSDL_PROD;

    }

    /**
     * @param $dealID
     * @param $companyID
     * @throws ArgumentException
     * @throws \Bitrix\Main\ObjectException
     */
    public function sendApplication($dealID, $companyID): void
    {
        global $USER;
        if (!$dealID && !$companyID) {
            return;
        }
        $company = $this->getCompany(intval($companyID));
		
        $deal = $this->getDeal(intval($dealID));
        if (!$company['UF_CRM_1613911308229']) {
            return;
        }

        $devisionCode = $this->getDevisionCode($company['UF_CRM_1613911308229']); // Отделение
        if (!$devisionCode) {
            return;
        }
        if (!$deal['UF_CRM_THEME_OBRASHCHENIYA']) {
            return;
        }

        $theme = $this->getTheme($deal['UF_CRM_THEME_OBRASHCHENIYA'], $company['UF_CRM_1614705839397']);
		
		
        if (!$theme) {
            return;
        }
        $params = [
            "LSNumber" => $company['UF_CRM_1618837700008'] . $company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $theme
        ];
        $listPU = $this->sendRequest(self::METHOD_GET_LIST_PU, $params);
        if ($deal['UF_CRM_1617651492475'] == 'null') $deal['UF_CRM_1617651492475'] = '';
        if ($theme == '3') {
            $arListPU = json_decode(json_encode($listPU->return->positiontable), true);
            if ($listPU->return->positiontable !== NULL) {
                $putable = ['position_guid' => $arListPU[0]['position_guid'], 'pu_number' => ''];
            }
        } else {
            if ($listPU->return->putable !== NULL) {
                $putable = $listPU->return->putable;
            }
        }

        $date = date_create();
        date_timestamp_set($date, strtotime(str_replace('/', '-', $deal['UF_CRM_1621840742443'])));
        $dateBegin = new DateTime($deal['BEGINDATE']);
        $dateClient = (new DateTime($deal['UF_CRM_1753952473']))->format('Y-m-d H:i:s'); // может быть пустой
        if (!$deal['UF_CRM_1753952473']) {
            $dateClient = null;
        }
        $paramsInc['incoming'] = [
            "LSNumber" => $company['UF_CRM_1618837700008'] . $company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $theme,
            'plan_date' => date_format($date, 'Y-m-d H:i:s'),
            'client_date' => $dateClient,
            'begin_date' => $dateBegin->format('Y-m-d H:i:s'),
            'number_phone' => $deal['UF_CRM_1616509023760'],
            'putable' => $putable,
            'request_number' => $deal['ID'], // номер обращения
            'comment' => $deal['UF_CRM_1615535331993'] . ' | '
                . $deal['UF_CRM_1635254420'] . ' | '
                . $deal['UF_CRM_1616747432915'] . ' | '
                . $deal['UF_CRM_1616509023760']
        ];
        $job = $this->sendRequest(self::METHOD_CREATE_JOB, $paramsInc);

        file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errCreateJob.log', print_r(date('d.m.Y H:i:s'), true).PHP_EOL, FILE_APPEND);
        file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errCreateJob.log', print_r($dealID, true).PHP_EOL, FILE_APPEND);
        file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errCreateJob.log', print_r($job->return->isError, true).PHP_EOL, FILE_APPEND);
        if ($job->return->isError == 1) {
            \Bitrix\Crm\Timeline\CommentEntry::create(
                array(
                    'TEXT' => 'Ошибка передачи заявки в Энергоучет!
                
                    [B]По причине -- [/B]' . $job->return->error,
                    'SETTINGS' => array('HAS_FILES' => 'N'),
                    'AUTHOR_ID' => $USER->GetID(),
                    'BINDINGS' => array(array('ENTITY_TYPE_ID' => self::ENTITY_TYPE, 'ENTITY_ID' => $dealID))
                ));
            $updateField = [
                'UF_CRM_1621422867' => '212' // Ошибка передачи в Энергоучет - ДА
            ];

        } else {
            \Bitrix\Crm\Timeline\CommentEntry::create(
                array(
                    'TEXT' => '[B]Номер заявки в Энергоучет: [/B]' . $job->return->task_number,
                    'SETTINGS' => array('HAS_FILES' => 'N'),
                    'AUTHOR_ID' => $USER->GetID(),
                    'BINDINGS' => array(array('ENTITY_TYPE_ID' => self::ENTITY_TYPE, 'ENTITY_ID' => $dealID))
                ));
            $updateField = [
                'UF_CRM_1638188539707' => $job->return->task_number // Номер заявки в Энергоучет
            ];
        }
        //$dealProvider = new \CCrmDeal(false);
        //$dealProvider->Update($dealID, $updateField);
        \Bitrix\Crm\DealTable::update($dealID, $updateField);
    }

    public function getCalendarFreeDates($dataStd): array
    {
        $datesArray = [];
        $company = $this->getCompany(intval($dataStd->companyID));
        if (!$company['UF_CRM_1613911308229']) {
            return [];
        }
		$devisionCode = $this->getDevisionCode($company['UF_CRM_1613911308229']); // Отделение
        if (!$devisionCode) {
            return [];
        }
        $code = $this->getTheme($dataStd->theme, $company['UF_CRM_1614705839397']);
        if (!$code) {
            return [];
        }
        $params = [
            "LSNumber" => $company['UF_CRM_1618837700008'] . $company['UF_CRM_1613818666735'],
            "DivisionCode" => $devisionCode,
            "task_res" => 0,
            'type' => 0,
            'type_code' => $code
        ];
        $listDates = $this->sendRequest(self::METHOD_GET_LIST_DATE, $params);
        if ($listDates->return->error) {
            file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListDate.log', print_r(date('d.m.Y H:i:s'), true).PHP_EOL, FILE_APPEND);
            file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListDate.log', print_r($company['ID'], true).PHP_EOL, FILE_APPEND);
            file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListDate.log', print_r($listDates->return->error, true).PHP_EOL, FILE_APPEND);
            $datesArray['errorDates'] = 'error';
			return $datesArray;
        }
        if (!$datesArray['errorDates'] && $listDates->return->datetable) {
            foreach ($listDates->return->datetable as $dateObject) {
                $timestamp = strtotime($dateObject->plan_date);
                $date = date('j/n', $timestamp);
                $datesArray['dates'][] = $date;
            }
        }
        $listPU = $this->sendRequest(self::METHOD_GET_LIST_PU, $params);

        if ($listPU->return->error) {
            file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListPu.log', print_r(date('d.m.Y H:i:s'), true).PHP_EOL, FILE_APPEND);
			file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListPu.log', print_r($company['ID'], true).PHP_EOL, FILE_APPEND);
            file_put_contents('/home/bitrix/www/local/log/integrations/energouchet/errGetListPu.log', print_r($listPU->return->error, true), FILE_APPEND);
            $datesArray['errorPU'] = 'error';
        }
      if(!$datesArray['errorPU'] && $listPU->return->putable) {
          foreach ($listPU->return->putable as $pu) {
              $datesArray['listPU'][] = [
                  //'values' => $pu->pu_number . ' ' . $pu->device_place,
                  'values' => $pu->position_guid,
                  'style' => '',
                  'name' => $pu->pu_number,
                  'position' => $pu->position_guid
              ];
          }
      }
        return $datesArray;
    }

    /**
     * @param $companyID
     * @return array
     */
    private function getCompany($companyID): array
    {
        $arFilter = [
            'ID' => $companyID,
            "CHECK_PERMISSIONS" => "N"
        ];
        $arSelect = [
            'ID',
            'UF_CRM_1618837700008',
            'UF_CRM_1613818666735',
            'UF_CRM_1613911308229',
            'UF_CRM_1614705839397'
        ];
        // TODO переписать на d7
        $company = \CCrmCompany::GetList(
            [],
            $arFilter,
            $arSelect,
            false)->Fetch();
        // TODO если компания не найдена? пишем в лог? прерываем работу скрипта?
        return $company;
    }

    /**
     * @param $dealID
     * @return array
     */
    private function getDeal($dealID): array
    {
        $arFilter = [
            'ID' => $dealID,
            "CHECK_PERMISSIONS" => "N"
        ];
        $arSelect = [
            'ID',
            'BEGINDATE',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'UF_CRM_1617651492475',
            'UF_CRM_1621840742443',
            'UF_CRM_1616509023760',
            'UF_CRM_1615535331993',
            'UF_CRM_1635254420',
            'UF_CRM_1616747432915',
            'UF_CRM_1753952473'
        ];
        // TODO переписать на d7
        $deal = \CCrmDeal::GetList(
            [],
            $arFilter,
            $arSelect,
            false)->Fetch();
        // TODO если сделка не найдена? пишем в лог? прерываем работу скрипта?
        return $deal;

    }

    /**
     * @param $companyDivision
     * @return string
     */
    private function getDevisionCode($companyDivision): string
    {
        $code = intval(preg_replace('/[^0-9]/', '', $companyDivision));
        $devisionCode = '';
        switch ($code) {
            case 201:
                $devisionCode = 'OSE201';
                break;
            case 202:
                $devisionCode = 'OSE202';
                break;
            case 204:
                $devisionCode = 'OSE204';
                break;
            case 205:
                $devisionCode = 'OSE205';
                break;
            case 216:
                $devisionCode = 'OSE216';
                break;
        }
        return $devisionCode;
    }

    /**
     * @param $themeDeal
     * @return string
     */
    private function getTheme($themeDeal, $mkd = '')
    {
        $code = '';
        switch ($themeDeal) {
            case '3128954': //ИС ЭУ. Замена в МКД ПУ заявка
                $code = '9';
                break;
            case '3128951': //ИС ЭУ. Ввод в эксплуатацию прибора учета  установленного потребителем при этом прибор учета расчетный ?? убрать
                $code = '2';
                break;
            case '3098688': //ИС ЭУ. Настройка  времени в  ПУ МКД ????? проверить убрать
                $code = '7';
                break;
            case '3128956': //ИС ЭУ. Проверка в МКД ПУ, в т.ч. Неисправность
                $code = '8';
                break;
            case '3140200': //ИС ЭУ. Установка в МКД ПУ заявка
                $code = '3';
                break;
            case '3140201': //ИС ЭУ. Настройка тарификатора в  ПУ МКД
                $code = '6';
                break;
            case '3140202': //ИС ЭУ. Восстановить пломбу после распломбировки (ПУ не выводился из расчетов) ???? убрать
                $code = '1';
                break;
            case '3140203': //ИС ЭУ. Ввод в эксплуатацию прибора учета установленного потребителем ??? убрать
                $code = '4';
                break;
            case '3283147': //ИС ЭУ. Поверка в МКД ПУ с истекшим МПИ заявка
                $code = '5';
                break;
            case '3341185': //ИС ЭУ. Ввод в эксплуатацию прибора учета, восстановление пломбы
                $code = '10';
                break;

            case '3471162': //Замена
                if($mkd == 'МКД')
                    $code = '9';
                else
                    $code = '0';
                break;
            case '3471163': //Установка
                if($mkd == 'МКД')
                    $code = '3';
                else
                    $code = '0';
                break;
            case '3471164': //Проверка ПУ, в т.ч. Неисправность
                if($mkd == 'МКД')
                    $code = '8';
                else
                    $code = '0';
                break;
            case '3471165': //Настройка тарификатора
                if($mkd == 'МКД')
                    $code = '6';
                else
                    $code = '0';
                break;
            case '3471166': //Опломбирование
                if($mkd == 'МКД')
                    $code = '10';
                else
                    $code = '0';
                break;
            case '3471168': //Поверка
                if($mkd == 'МКД')
                    $code = '5';
                else
                    $code = '0';
                break;

            default:
                $code = '0';
                break;
        }
        return $code;
    }

    /**
     * @param $method
     * @param null $params
     * @param null $type
     * @return mixed|string
     */
    public function sendRequest($method, $params = null, $type = null)
    {
        return parent::sendRequest($method, $params);
    }


}