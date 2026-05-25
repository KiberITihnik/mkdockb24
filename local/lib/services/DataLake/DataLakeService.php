<?php
namespace Local\Integrations\DataLake;


class DataLakeService
{
    /**
     * @param string $address
     * @return array
     */
    private static function getAddressPartFromLake(string $address):array
    {
        $addressPart = (new DataLakeIntegration())->getAddressPartFromLake($address);

        return $addressPart;
    }

    /**
     * @param string $address
     * @return array
     */
    public static function getAddressPartForSupertable(string $address):array
    {
        $addressForSupertable = [];
        $addressFromLake = self::getAddressPartFromLake($address);
        $addressForSupertable['post_code'] = $addressFromLake['post_code'];
        if (!$addressFromLake['adm_hierarchy']) {
            return $addressForSupertable;
        }
        foreach ($addressFromLake['adm_hierarchy'] as $item) {
            switch ($item['object_type']) {
                case 'region':
                    $addressForSupertable['region'] = $item['name'];
                    break;
                case 'adm_district':
                    $addressForSupertable['district'] = $item['full_name_short'];
                    break;
                case 'city':
                    $addressForSupertable['locality'] = $item['full_name_short'];
                    break;
                case 'locality':
                    $addressForSupertable['locality'] = $item['full_name_short'];
                    break;
                case 'street':
                    $addressForSupertable['street'] = $item['full_name_short'];
                    break;
                case 'house':
                    $addressForSupertable['house'] = $item['number'];
                    break;
                case 'apartment':
                    $addressForSupertable['apartment'] = $item['number'];
                    break;
                default:
                    break;
            }
        }

        return $addressForSupertable;
    }

}