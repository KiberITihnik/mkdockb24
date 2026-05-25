<?php

use Bitrix\Main\EventManager;
use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Iblock\PropertyTable;
use Local\Tools\WebService\CurlWebService;

class serviceJornal{

    const suitUrl  = 'https://uralsbyt.ru';
    const tokenURL = '9TcjfS-3162EA-mSOxI2';
    const iblockId = 94;
    const MARK_COMPLETE_PROP = 'OTMETKA_O_VYPOLNENII_MEROPRIYATIY';
    const REQUIRES_ATTENTION_PROP = 'REQUIRES_ATTENTION';

    public static function resetRequiresAttentionField(&$arFields)
    {
        if ($arFields["IBLOCK_ID"] != self::iblockId) {
            return;
        }

        $dbRes = \Bitrix\Iblock\PropertyTable::getList([
            'filter' => ['CODE' => [self::MARK_COMPLETE_PROP, self::REQUIRES_ATTENTION_PROP]],
            'select' => ['ID', 'CODE'],
        ]);

        while ($arRes = $dbRes->fetch()) {
            $props[$arRes['CODE']] = $arRes['ID'];
        }

        if (empty($markCompletePropId = $props[self::MARK_COMPLETE_PROP] ?? '')
            || empty($requiresAttentionPropId = $props[self::REQUIRES_ATTENTION_PROP] ?? '')
        ) {
            return;
        }

        if (!empty($arFields["PROPERTY_VALUES"][$markCompletePropId])
            &&
            ((int)$arFields["PROPERTY_VALUES"][$markCompletePropId] > 0
                ||
                !empty($arFields["PROPERTY_VALUES"][$markCompletePropId][key($arFields["PROPERTY_VALUES"][$markCompletePropId])]["VALUE"])
            )
        ) {
            $dbRes = \CIBlockElement::GetList(
                [],
                ['ID' => $arFields['ID']],
                false,
                ['nTopCount' => 1],
                ['PROPERTY_'.self::MARK_COMPLETE_PROP]
            );
            if ($arRes = $dbRes->fetch()) {
                if (empty($arRes['PROPERTY_'.self::MARK_COMPLETE_PROP.'_ENUM_ID'])) {
                    $arFields["PROPERTY_VALUES"][$requiresAttentionPropId] = "";
                }
            }
        }
    }

    public static function sendDataToExternalSite(&$arFields)
    {
        //TODO Изменить ID= 88 на ID= 94 в интранете
        if ($arFields["IBLOCK_ID"] != 94) {
            return;
        }
        $db_props = CIBlockElement::GetProperty($arFields["IBLOCK_ID"], $arFields['ID'], "sort", "asc", array());
     	$PROPS = array();
 	    while($ar_props = $db_props->GetNext()){
            $PROPS[$ar_props['CODE']] = $ar_props['VALUE'];
 	    }
        self::baclog($PROPS, '$PROPS');
        $PROPS["FAYLY"] = '';
        $propertyCodes = [
            'ADRES_SOGLASNO_YANDEKS_KARTY', // Адрес согласно «Яндекс Карты»
            'NOMER_LS_DOGOVORA', // Номер ЛС (договора)
            'DATA_POSTUPLENIYA_V_UES', // Дата поступления в УЭС
            'PRINYATO_OBRASHCHENIE_FAYL', // «Принято обращение», файл
            'PROVEDENIE_IZMERENIY_NACHALO', // «Проведение измерений», начало
            'ZAPROS_V_SETEVUYU_ORGANIZATSIYU_NACHALO', // «Запрос в сетевую организацию», начало
            'PROVEDENIE_IZMERENIY_FAYL', // «Проведение измерений», файл
            'VYPOLNENIE_MEROPRIYATIY', // «Выполнение мероприятий»
            'VYPOLNENIE_MEROPRIYATIY_FAYL', // «Выполнение мероприятий», файл
            'KACHESTVO_SOOTVETSTVUET_GOST', // «Качество соответствует ГОСТ»
        ];

        // Получаем значения свойств из массива $arFields, используя коды свойств
        $propertyValues = self::getPropertyValues($PROPS, $propertyCodes);

        $requiredFields = [
            'DATA_POSTUPLENIYA_V_UES', // Дата поступления в УЭС
            'ADRES_SOGLASNO_YANDEKS_KARTY', // Адрес согласно «Яндекс Карты»
        ];

        // Проверяем, все ли обязательные поля присутствуют в значениях свойств
        foreach ($requiredFields as $valrequiredFields){
            if (!array_key_exists($valrequiredFields, $propertyValues)) {
                return;
            }
        }
        $requestData = $PROPS;
        $requestData["ID_CRM"] = $arFields["ID"];
        $requestData["token"] = self::tokenURL;
        $requestData["NAME"] = $arFields["NAME"];
        self::sendRequest($requestData);
    }

    public static function CheckSendID($id){
        file_put_contents('/home/bitrix/www/local/lib/services/service-lists-list/request-id/'.$id.'.ini',$id);
    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/journal/jornal_sender_map.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

//извлечение значений свойств, указанных в $propertyCodes, из $arFields.
    public static  function getPropertyValues($arFields, $propertyCodes)
    {
        Loader::includeModule('iblock');
        $propertyValues = [];
        foreach ($arFields as $propertyCode => $propertyValue) {
            $property = PropertyTable::getList(['filter' => ['=CODE' => $propertyCode], 'select' => ['CODE']])->fetch();

            if (in_array($property['CODE'], $propertyCodes)) {
                if (in_array($property['CODE'], ['PRINYATO_OBRASHCHENIE_FAYL', 'VYPOLNENIE_MEROPRIYATIY', 'PROVEDENIE_IZMERENIY_FAYL'])) {
                    $fileData = \CFile::GetPath($propertyValue);
                    $propertyValues[$property['CODE']] = (Application::getInstance()->getContext()->getServer()->getHttpHost()) . $fileData;
                } else {
                    $propertyValues[$property['CODE']] = $propertyValue;
                }
            }
        }

        return $propertyValues;
    }
    public static  function sendRequest($requestData)
    {
        $curlWebService = new CurlWebService();
        $url = self::suitUrl."/api/map/function/journal_hook.php";
        self::baclog($requestData, '$requestData-1');
        $result = $curlWebService->request($url, $requestData, 'POST');

    }

}