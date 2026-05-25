<?php
namespace Local\Integrations\Tools\Contacts;

use Bitrix\Crm;
use Bitrix\Crm\Service;

class ContactService
{
    public function __construct()
    {

    }

    public static function getFirstEmailByContactId($contactId = 0) {
        $entity = 'EMAIL';
        $result = self::getFirstEntityByContactId($contactId, $entity);
        return $result;
    }

    public static function getFirstPhoneByContactId($contactId = 0) {
        $entity = 'PHONE';
        $result = self::getFirstEntityByContactId($contactId, $entity);
        return $result;
    }

    private static function getFirstEntityByContactId($contactId = 0, $entity = '') {
        $entities = ['EMAIL', 'PHONE'];
        if (!isset($contactId) || intval($contactId) <= 0) return false;
        if (!in_array($entity, $entities)) return false;

        $contactFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Contact);

        $filter = ['=ID' => $contactId];
        $res = $contactFactory->getItems(['filter' => $filter])[0];

        if (!isset($res)) return false;
        $item = $res->getCompatibleData();

        $arData = $item['FM'][$entity];
        if (!isset($arData) || count($arData) <= 0) return false;

        $isFind = false;
        foreach ($arData as $data) {
            if (isset($data['VALUE']) && $data['VALUE'] != '') {
                $result = $data['VALUE'];
                $isFind = true;
                break;
            }
        }
        if (!$isFind) return false;

        return $result;
    }

    public static function getAllTheDealBindingContactIDs($dealId = 0) {
        if (!isset($dealId) || intval($dealId) <= 0) return [];
        $result = \Bitrix\Crm\Binding\DealContactTable::getDealContactIDs($dealId);
        return $result;
    }
}