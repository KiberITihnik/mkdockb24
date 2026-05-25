<?php
use Bitrix\Main\Loader;
use Bitrix\Main\Application;



class two_comment_task
{
    const GlavUserID = '277'; //Исакова Елена Ураловна
    const PathDateFile = '/local/lib/services/two_comment_task/task-date/';
    const portal = 'https://intranet.uralsbyt.ru';
    const commentCount = '2'; // число комментариев в задаче
    const istochnik = '8'; // ЛК ЮЛ
    /**
     * refactoring 21-06-24
     */
    const iblockTheme = '87'; // intranet 87

    public static function OnTaskCommentAddEvent(&$arFields){

        $taskIDXML =   $arFields['XML_ID'];
        $taskIDXML = explode('_', $taskIDXML);
        $taskID = $taskIDXML[1];
        //  self::baclog($taskID, '$taskID');
        if($taskID){
            $dealUL = self::CheckedDeal ($taskID);
            if($dealUL == 'Y'){
                self::taskComment($taskID);
            }
        }
    }

    /**
     * refactoring 21-06-24
     */
    public static function CheckedDeal ($taskID){

        $arSelect = array("ID", "TITLE", "RESPONSIBLE_ID", "UF_*");
        $arFilterTask = array("ID" => $taskID, "CHECK_PERMISSIONS"=>"N");
        $res =  CTasks::GetList(
            Array("TITLE" => "ASC"),
            $arFilterTask, //"D_".$idDeal ,
            $arSelect,
            array()
        );
        $idDeal='';
        while ($arTask = $res->GetNext()) {
            if(!empty($arTask['UF_CRM_TASK'][0])){
                $idDeal = explode('D_', $arTask['UF_CRM_TASK'][0]);
                $idDeal = $idDeal[1];
            }
        }
        if(!empty($idDeal)){
            if(CModule::IncludeModule('crm')){
                $dealProvider = new CCrmDeal(false);
                $deal = $dealProvider->GetByID($idDeal);
                $arSelect = [];

                $ardeal =[];
                $dealUF = CCrmDeal::GetList(array(), array('ID'=>$idDeal), $arSelect, array());
                if ($ar = $dealUF->Fetch())
                {
                    $ardeal = $ar;
                }
                // self::baclog($ardeal, '$deal');
                $theme = self::CheckedTheme($ardeal['UF_CRM_THEME_OBRASHCHENIYA']);
                self::baclog($deal['SOURCE_ID'], 'SOURCE_ID');
                if($deal['SOURCE_ID'] == self::istochnik && $theme['PROP']['DEADLINE_DIALOGUE_NOTIFICATION']['VALUE'] == 'Активно') {
                    return 'Y';
                }
            }
        }
    }

    /**
     * refactoring 21-06-24
     */
    public static function CheckedTheme($idTheme)
    {
        CModule::IncludeModule('iblock');
        $iblock = self::iblockTheme;
        $arSelect = array("ID", "IBLOCK_ID", "NAME", "PROPERTY_*");
        $arFilter = array("IBLOCK_ID" => IntVal($iblock), "ID" => $idTheme);
        $res = CIBlockElement::GetList(array(), $arFilter, false, array("nPageSize" => 1), $arSelect);
        $arResIblock = [];
        while ($ob = $res->GetNextElement()) {
            $arResIblock = $ob->GetFields();
            $arResIblock['PROP'] = $ob->GetProperties();

        }

        return $arResIblock;
    }

    public static function taskComment ($taskID){
        /**
         * @var int ID задачи
         */
        $taskId = $taskID;

        /**
         * @var int ID форума
         */
        $forumId = \Bitrix\Tasks\Integration\Forum\Task\Comment::getForumId();

        $messages = \Bitrix\Forum\MessageTable::getList([
            'select' => ['ID','POST_MESSAGE','AUTHOR_ID'],
            'filter' => [
                'REAL_TOPIC.FORUM_ID' => $forumId,
                'REAL_TOPIC.XML_ID'   => 'TASK_'.$taskId,
                '!=PARAM1' => 'TK',
            ],
            'runtime' => [
                new \Bitrix\Main\Entity\ReferenceField(
                    'REAL_TOPIC',
                    '\Bitrix\Forum\TopicTable',
                    array('=this.TOPIC_ID' => 'ref.ID')
                )
            ],
        ]);

        $i=0;
        while ($arGroup = $messages->fetch()) {
            if($arGroup['AUTHOR_ID'] != '3073' && empty($arGroup['SERVICE_TYPE'])){
                $i++;
                // self::baclog($arGroup, '$taskID');
                // self::baclog($i, 'commentCount');
            }
        }

        if($i > self::commentCount){

            self::SaveTaskFile($taskID);
        }
    }

    public static function SaveTaskFile($taskID){
        $dateFile = date('d.m.Y');
        $fileSaveIDTask = $_SERVER['DOCUMENT_ROOT'] .self::PathDateFile.$dateFile.'.ini';
        $linkTask = self::portal.'/company/personal/user/'.self::GlavUserID.'/tasks/task/view/'.$taskID.'/';
        $content = '<a href="'.$linkTask.'">Задача №'.$taskID.'</a>,';

        if(file_exists($fileSaveIDTask)){
            file_put_contents($fileSaveIDTask, PHP_EOL .$content,FILE_APPEND);
            $taskLine = file_get_contents($fileSaveIDTask, true);
            $taskLine = explode(',', $taskLine);
            $str = array_unique($taskLine);
            $str = implode(',', $str);
            file_put_contents($fileSaveIDTask, $str);
            //  self::baclog($str, '$str2');
        }else{
            file_put_contents($fileSaveIDTask, PHP_EOL .$content,FILE_APPEND);

        }
    }

    public static function SenderMail(){
        $dateFile = date('d.m.Y');
        $fileSaveIDTask = $_SERVER['DOCUMENT_ROOT'] .self::PathDateFile.$dateFile.'.ini';
        if(file_exists($fileSaveIDTask)){
            $content = file_get_contents($fileSaveIDTask);
            $arEventFields = array(
                "CONTENT"                 => $content,
            );

            $arrSITE =  ['s1', 'ex'];
            $idEvent =  CEvent::Send("SEND_MASSEGE_TWO_COMMENTS", $arrSITE, $arEventFields, "Y", 199, [], 'ru');
           // self::baclog($idEvent, '$idEvent');
        }
        unlink($fileSaveIDTask);
        return "two_comment_task::SenderMail();";
    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/local/log/services/two-comment-task/ZNI-two-comment_'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog.' = '.$log,
            FILE_APPEND);
    }
}