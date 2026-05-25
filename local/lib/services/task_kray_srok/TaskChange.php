<?php
namespace TaskDeadline;
use Bitrix\Main\Loader;


class TaskChange
{
    const DEADLINE1 = 'UF_CRM_1721119820453';
    const PERIOD_CREATE = '150';


    public static function OnBeforeTaskUpdateChangeDeadline($arTask){
        global $USER;

        if(\CModule::IncludeModule('tasks')){
            $taskProvider = new \CTasks(false);
            $task = $taskProvider->GetById($arTask['IDtask'])->Fetch();
        }
       // self::baclog($task, '$task------');
        $dealID = explode('D_', $task['UF_CRM_TASK'][0]);
        $dealID = $dealID[1];
        // self::baclog($arTaskCopy, '$arTaskCopy');

        if(!empty($dealID)){
            $param = [
                'ID'=>$dealID,
                'DATE_DEADLINE1'=> date('d.m.Y', strtotime($task['DEADLINE'])),
                'MARKER'=>'Y',
                'CREATED_DATE'=>strtotime($task['CREATED_DATE'])
            ];

            TaskChange::DealUpdate($param);
        }

    }

    public static function DealUpdate($param){
        if(\CModule::IncludeModule('crm'))
            //TaskChange::baclog($param['ID'], '$dealID -- $id');
            $deal = new  \CCrmDeal( false ); //false - не учитывать права
        global $DB;
        $DB->StartTransaction();
        $arUpdateData = array(
            self::DEADLINE1 => $param['DATE_DEADLINE1']
        );  //поля которые обновляем

        $arOptions = array(
            "CURRENT_USER"=> '3259', //из под кого обновляем
        );

        /*  $paramCheked = [
              'ID'=>$param['ID'],
              'DATE_DEADLINE1'=>$param['DATE_DEADLINE1']
          ];
         $cheked = self::DealCheckedDeadline($paramCheked);
        */
        $periodCreate = $param['CREATED_DATE'] + intval(self::PERIOD_CREATE);
        self::baclog($periodCreate, '$periodCreate------');
        self::baclog($param['CREATED_DATE'], 'CREATED_DATE------');
        if($periodCreate > strtotime(date('d.m.Y H:i:s'))){

        }else{

            $isUpdateSuccess =  $deal->Update(
                $param['ID'],
                $arUpdateData,
                true,
                true,
                $arOptions
            );

            if($isUpdateSuccess){
                $DB->Commit();


            }else{
                $DB->Rollback();
            }
        }

    }

    public static function DealCheckedDeadline($param){
        $arSelect = [];
        $arfilter['CHECK_PERMISSIONS']="N";
        $arfilter['ID'] = $param['ID'];

        $paramCorrect['MARKER'] = 'Y';
        if(\Loader::IncludeModule('crm')){
            $deal = \CCrmDeal::GetList(array(), $arfilter,  $arSelect);

            if ($arDealRes = $deal->Fetch())
            {
                //self::baclog($param['DATE_DEADLINE1'], 'DATE_DEADLINE1------');
                // self::baclog($arDealRes[self::DEADLINE1], 'UF_CRM_1709278100431------');

                if($arDealRes[self::DEADLINE1] == $param['DATE_DEADLINE1'] ){
                    $paramCorrect = [
                        'ID'=>$param['ID'],
                        'DATE_DEADLINE1'=> '',
                        'MARKER'=>'N'
                    ];
                    // self::baclog($paramCorrect, '$paramCorrect------');
                    //self::DealUpdate($paramCorrect);

                }
            }
            return $paramCorrect;
        }
    }



    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/taskChange/ZNI-taskChange.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }
}
