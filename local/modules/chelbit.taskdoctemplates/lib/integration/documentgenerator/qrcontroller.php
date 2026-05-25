<?php

namespace ChelBit\Arrival\QrGenerator;

use Bitrix\Crm\RequisiteAddress;
use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\NotImplementedException;
use CCrmOwnerType;
use ChelBit\Main\Dictionary;
use CIMNotify;
use Exception;
use const IM_NOTIFY_SYSTEM;

class QrController
{
    private array $data;
    private array $products;

    /**
     * @throws LoaderException
     */
    public function __construct(
        private readonly int    $dealID,
        private readonly string $targetUser
    )
    {
        Loader::includeModule('im');
    }

    /**
     * Генерирует документы для всех продуктов сделки
     */
    public function createDocsForDealProducts(): void
    {
        try {
            $this->loadDeal();
            $this->loadProducts();
            $this->loadManufacturerData();
            $this->loadRecipientData();

            foreach ($this->products as $product) {
                $qrGen = new QrGenerator(
                    $this->dealID,
                    [
                        ...$this->data,
                        'PRODUCT' => $product
                    ],
                    targetUser: $this->targetUser
                );

                try {
                    $qrGen->Run();
                } catch (Exception $e) {
                    $this->sendNotification($e->getMessage(), 'Ошибка запуска генератора документов');
                }
            }
        } catch (Exception $e) {
            $this->sendNotification($e->getMessage(), 'Ошибка');
        }
    }

    /**
     * Загружает данные сделки
     * @throws Exception
     */
    private function loadDeal(): void
    {
        $this->data['DEAL'] = $this->getDataFromFactory(CCrmOwnerType::Deal, $this->dealID);
    }

    /**
     * Получает данные из фабрики
     * @throws Exception
     */
    private function getDataFromFactory(int $typeID, int $entityID = null, $params = [], $notFoundError = null): array
    {
        $factory = Container::getInstance()->getFactory($typeID);

        $fields = $factory->getFieldsCollection()->toArray();

        $data = null;

        $element = '';
        switch ($typeID) {
            case 177:
                $element = 'Товар';
                break;
            case 141:
                $element = 'Товарная единица';
                break;
            case 152:
                $element = 'Доставка по России';
                break;
            case 143:
                $element = 'Торговая партия';
                break;
            case 164:
                $element = 'Машины';
                break;
            case 128:
                $element = 'Прицепы';
                break;
            case 158:
                $element = 'Приходы';
                break;
            case CCrmOwnerType::Company:
                $element = 'Компания';
                break;
            case CCrmOwnerType::Deal:
                $element = 'Сделка';
                break;
        }

        if (!is_null($entityID)) {
            $item = $factory->getItem($entityID);
            if (!$item) {
                throw new Exception($notFoundError ?? "Не найден элемент $element (ID: $entityID)!");
            }

            $data = [
                'data' => $item->getData(),
                'fields' => $fields
            ];
        } else {
            try {
                $items = $factory->getItems($params);
            } catch (Exception $e) {
                throw new Exception("Не удалось сделать выборку элементов '$element'");
            }

            if (!$items) {
                throw new Exception("Не найдено ни одного элемента '$element'!");
            }

            $data = [];
            foreach ($items as $item) {
                $data[] = [
                    'data' => $item->getData(),
                    'fields' => $fields
                ];
            }

        }

        return $data;
    }

    /**
     * Загружает данные по продуктам
     * @throws Exception
     */
    private function loadProducts(): void
    {

        $this->products = $this->getDataFromFactory(Dictionary::SP_PRODUCT, null, [
            'select' => [
                'ID',
                'TITLE',
                'UF_CRM_3_DESCRIPTION',
                'UF_CRM_3_NUMBER_OF_POSITIONS',
                'UF_CRM_3_MARKING',
                'UF_CRM_3_PRODUCT_MANUFACTURER',
            ],
            'filter' => [
                Dictionary::$PRODUCT_PARENT_DEAL => $this->dealID
            ],
        ]);

        foreach($this->products as &$product) {
            $manufacturerId = $product['data']["UF_CRM_3_PRODUCT_MANUFACTURER"] ?: 0;
            if($manufacturerId && intval($manufacturerId) > 0) {
                $manufacturer = $this->getDataFromFactory(CCrmOwnerType::Company, $manufacturerId, notFoundError: 'Не удалось получить элемент "производитель" в товаре');
                $product['data']["MANUFACTURER_TITLE"] = $manufacturer['data']['TITLE'] ?: 'Нет наименования производителя';
                $product['fields']['MANUFACTURER_TITLE'] = ['TYPE' => 'string'];
                $product['data']['MANUFACTURER_ADDRESS'] = !empty($manufacturer['data']) && !empty($manufacturer['data']['UF_PRODUCTION_ADDRESS']) ? explode('|', $manufacturer['data']['UF_PRODUCTION_ADDRESS'])[0] : '';
                $product['fields']['MANUFACTURER_ADDRESS'] = ['TYPE' => 'string'];
            }
        }
    }

    /**
     * Загружает данные производителя
     * @throws Exception
     */
    private function loadManufacturerData(): void
    {
        $id = $this->data['DEAL']['data'][Dictionary::$DEAL_FIELD_MANUFACTURER];
        if (!$id) {
            throw new Exception('Не заполнено поле "Производитель" в сделке ID ' . $this->data['DEAL']['data']['ID'] . '!');
        }

        $manufacturer = $this->getDataFromFactory(CCrmOwnerType::Company, $id, notFoundError: 'Не удалось получить элемент "производитель" в сделке');

        $manufacturer['data']['ADDRESS'] = $this->getAddressString(CCrmOwnerType::Company, $manufacturer['data']['ID'], 'Производитель');
        $manufacturer['fields']['ADDRESS'] = ['TYPE' => 'string'];

        $this->data['MANUFACTURER'] = $manufacturer;
    }

    /**
     * Получает адресную строку из сущности
     * @param int $typeID
     * @param int $entityID
     * @return string
     * @throws Exception
     */
    private function getAddressString(int $typeID, int $entityID, $entity = null): string
    {
        $address = RequisiteAddress::getByEntities($typeID, [$entityID]);
        $entityMsg = $entity ?  "'$entity' (ID: $entityID)" : "(typeID: $typeID, entityID: $entityID)";
        if (!$address) {
            throw new Exception("Не удалось получить юр. адрес у сущности $entityMsg!");
        }

        $address = $address[$entityID][array_key_first($address[$entityID])][6];
        if (!$address) {
            throw new Exception("Не удалось получить юр. адрес у сущности $entityMsg!");
        }
        $address = [
            $address['COUNTRY'],
            $address['PROVINCE'],
            $address['REGION'],
            $address['CITY'],
            $address['ADDRESS_1'],
            $address['ADDRESS_2']
        ];
        $address = array_diff($address, ['', ' ', null, 0, []]);

        $address = implode(', ', $address);
        if (!strlen($address)) {
            throw new Exception("Не заполнен адрес у сущности $entityMsg!");
        }

        return $address;
    }

    /**
     * Загружает данные получателя
     * @throws Exception
     */
    private function loadRecipientData(): void
    {
        if (!$this->data['DEAL']['data'][Dictionary::$DEAL_FIELD_RECIPIENT]) {
            throw new Exception('Не заполнено поле "Компания-получатель" в сделке ID ' . $this->data['DEAL']['data']['ID'] . '!');
        }

        $recipient = $this->getDataFromFactory(CCrmOwnerType::Company, $this->data['DEAL']['data'][Dictionary::$DEAL_FIELD_RECIPIENT], notFoundError: 'Не удалось получить элемент "Получатель" в сделке');

        $recipient['data']['ADDRESS'] = $this->getAddressString(CCrmOwnerType::Company, $recipient['data']['ID'], 'Получатель');
        $recipient['fields']['ADDRESS'] = ['TYPE' => 'string'];

        $this->data['RECIPIENT'] = $recipient;
    }

    /**
     * Отправка уведомления пользователю
     *
     * @param $text
     * @param string $title
     * @param int $type
     * @return void
     */
    protected function sendNotification($text, string $title = '', int $type = IM_NOTIFY_SYSTEM): void
    {
        if (empty($title) || empty($this->targetUser)) {
            return;
        }

        $text = "<b>$title.</b>" . PHP_EOL . $text;

        if (empty($this->notifyTAG)) {
            $this->notifyTAG = md5(__CLASS__ . microtime());
        }

        CIMNotify::Add([
            "TO_USER_ID" => (int)explode('_', $this->targetUser)[1],
            "NOTIFY_MESSAGE" => $text,
            "NOTIFY_TAG" => $this->notifyTAG,
            "NOTIFY_TYPE" => $type,
        ]);
    }
}