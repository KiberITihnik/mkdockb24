<?php
/*
*  Документ ЗНИ - 3794220
*  В Битрикс 24 на лицевых счетах с кодом услуги ЭЭ ФЛ добавить
*  кнопку «Проверить отключения» на карточке Объекта раздел дополнительная информация.
*
*  Интеграция с Россетями и Озером данных
* */

namespace Local\Integrations\RossetiOutage;

use Bitrix\Main\Loader;
use Bitrix\Crm\CompanyTable;
class RossetiOutageService

{
    private const URL = 'https://rosseti-ural.ru/outages-api/outages/fias/';
    private const USERNAME = "uralsbyt";
    private const PASSWORD = '<UralSbyt2024>';
    public function __construct()
    {
        Loader::includeModule('crm');
    }
    public static function getAddress($objectId)
    {
        $companyData = \Bitrix\Crm\AddressTable::getList([
            'filter' => [
                'ANCHOR_ID' => $objectId,
                'ANCHOR_TYPE_ID' => \CCrmOwnerType::Company
            ],
            'select' => ['ADDRESS_1']
        ])->fetch();

        return $companyData['ADDRESS_1'] ?? "Address not found";
    }

    public static function getRequestRossetiOutage($addressParts)
    {
        $curlService = new \Local\Tools\WebService\CurlWebService();
        $curlService->auth(self::USERNAME, self::PASSWORD);
        $curlService->setHeader('Content-Type', 'application/json');

        $fullUrl = self::URL . '?id=' . $addressParts;

        try {
            $response = $curlService->request($fullUrl, [], $curlService::METHOD_GET);
            $statusCode = $curlService->getStatusCode();

            if ($statusCode === 200) {
                return json_decode($response, true);
            } else {
                return ['error' => "Request failed with status code $statusCode", 'response' => json_decode($response, true)];
            }
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    public static function filteredRossetiOutage($rossetiOutage): array
    {
        $result = [];

        foreach ($rossetiOutage as $item) {
            $filteredItem = [];
            if (isset($item['outage_id'])) {
                $filteredItem['outage_id'] = $item['outage_id'];
            }
            $filteredItem['outage_vid_otkl'] = $item['outage_vid_otkl'];
            $filteredItem['outage_dat_p'] = $item['outage_dat_p'];
            $filteredItem['outage_dat_vp_plan'] = $item['outage_dat_vp_plan'];

            if (!empty($filteredItem)) {
                $result[] = $filteredItem;
            }
        }

        return $result;
    }

}