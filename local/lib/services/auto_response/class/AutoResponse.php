<?php

namespace autoresponse;
use \Bitrix\Main\Loader;
use \Bitrix\Main;
use \Bitrix\Crm;
use CIBlockElement;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;

class AutoResponse
{

    const els = 'UF_CRM_1624979509'; // ЕЛС
    const service = 'UF_CRM_1614705167584'; // код услуги
    const HiTable = '7'; // таблица hiloadblock
    const TechLSCompany = '2054459';
    const IdNumberPriemnoy = 'UF_CRM_1618320132521';

    public static function SearchDeal($id){
        $arSelect = ['ID', 'UF_CRM_1615483178917', self::IdNumberPriemnoy, self::service, self::els];
        $arfilter['CHECK_PERMISSIONS']="N";
        $arfilter['ID'] = $id;

        if(Loader::IncludeModule('crm')){
            $deal = \CCrmDeal::GetList(array(), $arfilter,  $arSelect);

            if ($arDealRes = $deal->Fetch())
            {
                self::baclog($arDealRes, '$arDealRes');
                if(isset($arDealRes[self::IdNumberPriemnoy])){
                    self::SearhDealDuble($arDealRes[self::IdNumberPriemnoy]);
                }

            }
        }
    }

    public static function SearhCompany($idCompany, $theme){
        Loader::IncludeModule('crm');

        $companyId = intval($idCompany);
        $arFilter = array("ID"=>$companyId,"CHECK_PERMISSIONS"=>"N");
        $arSelect = array("TITLE", self::els, self::service);

        $rsCompany = \CCrmCompany::GetList(Array(),$arFilter,$arSelect);
        if($arComp = $rsCompany->Fetch()){
            self::SearhCompanyEls($arComp[self::els], $theme);
        }
    }

    public static function SearhCompanyEls($els, $theme){
        Loader::IncludeModule('crm');

        $els = intval($els);
        $arFilter = array(self::els=>$els, "CHECK_PERMISSIONS"=>"N");
        $arSelect = array("TITLE", self::els, self::service);

        $rsCompany = \CCrmCompany::GetList(Array(),$arFilter,$arSelect);

        $arCompany = [];
        $i=0;
        while($arComp = $rsCompany->Fetch())
        {

            $arCompany[] = self::SearhDealDuble($arComp['ID'], $theme);

        }
        if(empty($arCompany)){
            $idCompany = self::TechLSCompany;
            $arCompany[] = self::SearhDealDuble($idCompany, $theme);
        }
       // self::baclog($arCompany, '$arCompany------');

        $arDuble = [];
        foreach ($arCompany as $komp){
            $i++;
            $arDuble[] = $komp;
        }
       self::baclog($i, '$i------');
        if($i>0){
           // $arDuble['duble'] = 'Y';
            echo json_encode($arDuble);
        }
    }

    /**
     * @param $id
     * @param $theme
     * @return void
     * поиск дубля по объекту и теме
     */
    public static function SearhDealDuble($id, $theme=null){

        $arSelect = ['ID',
            'UF_CRM_1615483178917',
            'SOURCE_ID',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'UF_CRM_1635254420',
            self::IdNumberPriemnoy,
            self::service, self::els,
            ];
        $arfilter['CHECK_PERMISSIONS']="N";

        $arfilter[self::IdNumberPriemnoy ] = $id;

        $arResult = [];
        if(Loader::IncludeModule('crm')){
            $deal = \CCrmDeal::GetList(array(), $arfilter,  $arSelect);
            while ($arDealRes = $deal->Fetch())
            {
                $arResult[] = $arDealRes;

            }

          //  self::baclog($arResult , '$arResult ');
            if(!empty($arResult[1])){
                echo json_encode($arResult);
            }

        }
    }

    public static function SearchMailTable($idDeal){
        Loader::includeModule("highloadblock");
        self::baclog($idDeal, '$idDeal');
        $hlbl = self::HiTable; // Указываем ID нашего highloadblock блока к которому будет делать запросы.
        $hlblock = HL\HighloadBlockTable::getById($hlbl)->fetch();

        $entity = HL\HighloadBlockTable::compileEntity($hlblock);
        $entity_data_class = $entity->getDataClass();

        $rsData = $entity_data_class::getList(array(
            "select" => array("*"),
            "order" => array("ID" => "ASC"),
            "filter" => array("UF_IDDEAL"=>$idDeal)  // Задаем параметры фильтра выборки
        ));

        $i=0;
        $arTable = [];
        while($arData = $rsData->Fetch()){
            $i++;
            $arTable = $arData;
           // self::baclog($arData, '$arData');
        }

        if($i>0){
            self::baclog(json_encode($arTable), '$arTable');
            echo json_encode($arTable);
            return $arTable;
        }else{
            echo 'null';
        }
    }

    public static function SaveMailTable($param){
        Loader::includeModule("highloadblock");

        $dataSearhMail = self::SearchMailTable($param['ID'])  ;

        self::baclog($dataSearhMail, '$dataSearhMail ');
        if($dataSearhMail['UF_IDDEAL'] == $param['ID'] && empty($param['duble'])){

           // echo json_encode($dataSearhMail);
          //  die();

        }elseif(!empty($dataSearhMail) && $param['duble'] == 'Y'){
         //   self::baclog($param, '$param --- 1');
            echo json_encode($dataSearhMail);

        }elseif(empty($param['duble']) && $dataSearhMail['UF_IDDEAL'] != $param['ID']){
          //  self::baclog($param, '$param');
            $hlbl = self::HiTable;
            $hlblock = HL\HighloadBlockTable::getById($hlbl)->fetch();

            $entity = HL\HighloadBlockTable::compileEntity($hlblock);
            $entity_data_class = $entity->getDataClass();

            // Массив полей для добавления
            $data = array(
                "UF_IDDEAL"=>$param['ID'],
                "UF_EMAIL_TEXT"=>$param['EMAIL_TEXT'],
                "UF_DATE"=>date("d.m.Y H:i:s"),
                "UF_EMAIL"=>$param['EMAIL'],
            );

            $result = $entity_data_class::add($data);
        }
       // self::baclog($result, '$result add SaveMailTable');

    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/auto_response/log_'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

}