<?php

namespace ZniVodaCounter;
use Bitrix\Main\Application;

class VodaCounter
{
    const iblockAdresov = '114';
  //  const iblockZayavok = '50';
    const iblockOrganization = '113';
    const Select = [
        "ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM", "DATE_CREATE", "PREVIEW_TEXT", "PROPERTY_*"
    ];
    const startSity = 'Челябинск';
    const CONNECT_PORTAL = 'intranet.uralsbyt.ru';

    public static function AdresFilterSearch($params){
        if(\CModule::IncludeModule('iblock'));
        $arFilter = [];
        if(isset($params['dop']) == 1){
            $arFilter = Array(
                "IBLOCK_ID" => IntVal(self::iblockAdresov),
                "ACTIVE_DATE" => "Y",
                "ACTIVE" => "Y",
                "PROPERTY_SITY"=>$params['sity'],
               // "PROPERTY_STREET"=>false
            );
        }else{
            if($params['sity'] && $params['street'] && $params['sity'] == self::startSity && empty($params['derevnya'] && empty($params['oblast']))){
                $arFilter = Array(
                    "IBLOCK_ID" => IntVal(self::iblockAdresov),
                    "ACTIVE_DATE" => "Y",
                    "ACTIVE" => "Y",
                    array(
                        "LOGIC" => "AND",
                        "PROPERTY_SITY"=>'%'.$params['sity'].'%',
                        "PROPERTY_STREET"=>'%'.$params['street'].'%',
                        //"PROPERTY_DISTRICT"=>'%'.$params['district'].'%'
                    ),

                );
            }elseif(!empty($params['oblast']) && $params['sity'] != self::startSity){
                $arFilter = Array(
                    "IBLOCK_ID" => IntVal(self::iblockAdresov),
                    "ACTIVE_DATE" => "Y",
                    "ACTIVE" => "Y",
                    array(
                        "LOGIC" => "AND",
                        "PROPERTY_SITY"=>$params['sity'],
                        "PROPERTY_STREET"=>$params['street']
                    ),

                );
            }
            elseif(!empty($params['derevnya'])){
                $arFilter = Array(
                    "IBLOCK_ID" => IntVal(self::iblockAdresov),
                    "ACTIVE_DATE" => "Y",
                    "ACTIVE" => "Y",
                    array(
                        "LOGIC" => "AND",
                        "PROPERTY_OBLAST"=>$params['oblast'],
                        "PROPERTY_SITY"=>$params['sity'],
                        "PROPERTY_DEREVNYA"=>$params['derevnya'],

                    ),
                );
            }
        }
        self::AdresResSearch($arFilter);
    }

    public static function AdresResSearch($arFilter){

        if(\CModule::IncludeModule('iblock'));
        $res = \CIBlockElement::GetList(Array("DATE_CREATE"=> "DESC"), $arFilter, false, Array("nPageSize" => 1), self::Select);
        $i = 0;
        $arResult = [];
        while ($ob = $res->GetNextElement()) {
            $i++;
            $arFields = $ob->GetFields();
            $arProps = $ob->GetProperties();
            $arResult = $arFields;
            $arResult['PROPERTY'] = $arProps;

        }
        if(!empty($arResult['PROPERTY']['SVAZ_ORGANIZATION']['VALUE'])){
            $arResult['ORGANISATION'] = self::IdOraganisation($arResult['PROPERTY']['SVAZ_ORGANIZATION']['VALUE']);
        }

        if($i == 0){
            if(!empty($arFilter[0]['PROPERTY_STREET'])){
                $params = [
                    "dop" => 1,
                    "sity"=>$arFilter[0]['PROPERTY_SITY']
                ];
                self::AdresFilterSearch($params);
            }else{
                $arResult = 'N';
                echo json_encode($arResult);
            }
        }else{

            self::baclog(json_encode($arResult), '$arResult');
            echo json_encode($arResult);

          die();

        }

    }

    public static function IdOraganisation($id){

        if($id > 0){
            if(\CModule::IncludeModule('iblock'));
            $arFilter = ["IBLOCK_ID"=>IntVal(self::iblockOrganization),'ID'=>$id];
            $res = \CIBlockElement::GetList(Array("DATE_CREATE"=> "DESC"), $arFilter, false, Array("nPageSize" => 10), self::Select);
            $i = 0;
            $arResult = [];
            while ($ob = $res->GetNextElement()) {
                $i++;
                $arFields = $ob->GetFields();
                $arProps = $ob->GetProperties();
                $arResult = $arFields;
                $arResult['PROPERTY'] = $arProps;
            }

            return $arResult;
        }
    }





    public static function GetPUData($url, $param){
        $queryUrl = $url;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $queryUrl);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $param);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, True);

        curl_close($ch);
        $res = curl_exec($ch);
        if(curl_exec($ch) === false)
        {
            // echo 'Ошибка curl: ' . curl_error($ch);
            $res['error'] = curl_error($ch);
            curl_close($ch);
            return $res;
        }
        else
        {
            // echo 'Операция завершена без каких-либо ошибок';
            curl_close($ch);
            //  self::baclog($res, 'GetPUData');
            return $res;
        }
    }


    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/wm.servicesettings/VODA-COUNTER-'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

}