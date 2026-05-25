<?php
/*
*  Документ ЗНИ - 3794220
*  В Битрикс 24 на лицевых счетах с кодом услуги ЭЭ ФЛ добавить
*  кнопку «Проверить отключения» на карточке Объекта раздел дополнительная информация.
*
*  Интеграция с Россетями и Озером данных
* */

namespace Local\Integrations\RossetiOutage;

use Local\Integrations\RossetiOutage\RossetiOutageService,
    Local\Integrations\DataLake\DataLakeIntegration;
class RossetiOutageController
{
    private $rossetiOutageService;
    private $objectId;

    public function __construct($objectId)
    {
        $this->rossetiOutageService = new RossetiOutageService();
        $this->objectId = $objectId;
    }

    public function processRequest()
    {
        $address = $this->rossetiOutageService->getAddress($this->objectId);
        try {
            $integration = new DataLakeIntegration();
            $addressParts = $integration->getAddressPartFromLake($address);

            if ($addressParts) {
                $rossetiOutage = $this->rossetiOutageService->getRequestRossetiOutage($addressParts['object_id']);

                if (empty($rossetiOutage['result']))
                    return [];

                $filteredRossetiOutage = $this->rossetiOutageService->filteredRossetiOutage($rossetiOutage['result']);

                return $filteredRossetiOutage;
            }
        } catch (\Exception $e) {
            return htmlspecialchars($e->getMessage());
        }
        return '';
    }
}
