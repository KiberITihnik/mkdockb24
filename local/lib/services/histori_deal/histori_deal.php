<?php
namespace Local\Services\Histori_deal;
use \Bitrix\Main\Loader;
use CIBlockElement;


class HistoriDeal
{
    const historiDay = '-180'; //колличество дней назад
    const historiSort = 'ID'; // параметр для сортировки
    const historiSortParam = 'desc'; // направление сортировки
    const historiCount = 20; // колличесво элемнотов в выборке

    public static function HistoriDealList($object){

        $arSelect = [];
        $arfilter['CHECK_PERMISSIONS']="N";
        $arfilter['COMPANY_ID'] = $object;
        $arfilter['>=DATE_CREATE'] = date('d.m.Y H:i:s', strtotime(self::historiDay.' days'));

        if(Loader::IncludeModule('crm'))
            $deal = \CCrmDeal::GetList(array(self::historiSort=>self::historiSortParam), $arfilter,  $arSelect);
        $dealResult = [];
        $i=-1;
        $User = self::PersonalAuthUser();
        while ($arDealRes = $deal->Fetch())
        {
            $i++;
            if($i<=self::historiCount){
                $dealResult[$i]  = $arDealRes;
                if(isset($arDealRes['UF_CRM_THEME_OBRASHCHENIYA'])){
                    $dealResult[$i]['THEME'] = self::HistoriDealTheme($arDealRes['UF_CRM_THEME_OBRASHCHENIYA']);
                }else{
                    $dealResult[$i]['THEME'] = 'N';
                }

                $task = self::HistoriDeaTask($arDealRes['ID']);

                if(is_array($task)){
                    $dealResult[$i]['TASK']=$task;
                }else{
                    $dealResult[$i]['TASK'] = 'DEAL';
                }
                $dealResult[$i]['PERSONAL'] = $User;
            }
        }
        echo json_encode($dealResult);
    }

    public static function HistoriDeaTask ($idDeal){
        if(Loader::IncludeModule("tasks")){

            $autorId = 3073;

            $arSelect = array(
                "ID",
                "TITLE",
                "DATE_START",
                "DEADLINE",
                "CREATED_DATE",
                "CLOSED_DATE",
                "RESPONSIBLE_ID",
                "UF_*"
            );
            $arFilterTask = array("UF_CRM_TASK" => "D_".$idDeal, "CHECK_PERMISSIONS"=>"N");
            $res =  \CTasks::GetList(
                Array("TITLE" => "ASC"),
                $arFilterTask, //"D_".$idDeal ,
                $arSelect,
                array("USER_ID" => $autorId)
            );
            $idDeal=[];

            while ($arTask = $res->GetNext()) {
                $idDeal = $arTask;
            }

            if(isset($idDeal['UF_CRM_TASK'][0])){
                return $idDeal;
            }else{
                return 'DEAL';
            }
        }
    }

    public static function HistoriDealTheme($idTheme){
        if(isset($idTheme)){
            $yvalue= 55;
            $arSelectTheme = Array("ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM","PROPERTY_*");//IBLOCK_ID и ID обязательно должны быть указаны, см. описание arSelectFields выше
            $arFilterTheme = Array("IBLOCK_ID"=>IntVal($yvalue), "ID"=>$idTheme);
            $res3 = CIBlockElement::GetList(Array(),  $arFilterTheme, false, Array("nPageSize"=>50), $arSelectTheme);
            $arNumber = [];
            while($ob = $res3->GetNextElement()){
                $arFields = $ob->GetFields();
                //$arProps = $ob->GetProperties();
                $arNumber = $arFields;
                //$arNumber['THEME']['PROP'] = $arProps;
            }
            return $arNumber;
        }
    }

    public static function PersonalAuthUser(){

        global $USER;
        $rsUser = \CUser::GetByID($USER->GetID());
        $arUser = $rsUser->Fetch();
        return $arUser;

    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/histori_deal/histori_deal.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }

}
