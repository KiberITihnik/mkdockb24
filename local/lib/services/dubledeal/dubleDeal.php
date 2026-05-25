<?php

use Bitrix\Im\Model\MessageTable;

class dubleDeal
{
    const minusDay = '-10';
    const dopFile = 'UF_CRM_1757681581652'; // поле для доп файлов
    const fildsFile = 'UF_CRM_1615486334735'; // поле файлов
    const portal = 'intranet.uralsbyt.ru';
    const idDubleFilds = 'UF_CRM_1757681673330'; //UF_CRM_1752503776877 идентификатор дубля
    const otvetOperatora = 'UF_CRM_1613758972533'; // final correct


    public static function companyStatus($id){
        CModule::IncludeModule("crm");
        $company = CCrmCompany::GetListEx([],['ID'=>$id,'CHECK_PERMISSIONS'=>'N'], false,
            false,['UF_CRM_1613818666735'],false);
        $arResCompany=[];
        while($itemCompany = $company->Fetch())
        {
            $arResCompany = $itemCompany;
        }
        if($arResCompany['UF_CRM_1613818666735'] == 'Технический ЛС' || $arResCompany['UF_CRM_1613818666735'] == 'Технический договор'){
            return 'N';
        }else{
            return 'Y';
        }
    }

    public static function CheckOnAfterCrmDealUpdate($arFields){
        self::deleter($_SERVER['DOCUMENT_ROOT'].'/local/request-suit/request-id/', 0);
        // собираем параметры для поиска дубликата
        $arSelect = [];
        $id = $arFields['COMPANY_ID'];
        if($arFields['STAGE_ID'] == 'WON'
            || $arFields['CATEGORY_ID'] != 0
            || empty($arFields['UF_CRM_1615535331993']) || $arFields['SOURCE_ID'] == 8 ){ return false; } // final correct

        $company = self::companyStatus($id);
        // self::baclog($company, '$company 2');
        //  self::baclog($arFields, '$arFields 2');
        if($company == 'Y'){
            if(empty($arFields['UF_CRM_1615483178917'])){
                $filter = array(
                    'COMPANY_ID'=>$id,
                    'CHECK_PERMISSIONS'=>'N',
                    'UF_CRM_GROUP_THEME'=> $arFields['UF_CRM_GROUP_THEME'],// тема
                    'UF_CRM_THEME_OBRASHCHENIYA'=>$arFields['UF_CRM_THEME_OBRASHCHENIYA'],
                    ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime(self::minusDay.' days')),
                    "!STAGE_ID"=>"WON",
                    "CATEGORY_ID"=>0,
                    "!UF_CRM_1615535331993"=>false // final correct
                );
            }else{
                $filter = array(
                    'COMPANY_ID'=>$id,
                    'CHECK_PERMISSIONS'=>'N',
                    'UF_CRM_1615483178917'=> $arFields['UF_CRM_1615483178917'],// код услуги
                    'UF_CRM_GROUP_THEME'=> $arFields['UF_CRM_GROUP_THEME'],// тема
                    'UF_CRM_THEME_OBRASHCHENIYA'=>$arFields['UF_CRM_THEME_OBRASHCHENIYA'],
                    ">=DATE_CREATE" => date('d.m.Y H:i:s', strtotime(self::minusDay.' days')),
                    "!STAGE_ID"=>"WON",
                    "CATEGORY_ID"=>0,
                    "!UF_CRM_1615535331993"=>false // final correct
                );
            }

            $paramDeal = [
                'ID'=>$arFields['ID'],
                'UF_CRM_1615483178917'=> $arFields['UF_CRM_1615483178917'],// код услуги
                'UF_CRM_GROUP_THEME'=> $arFields['UF_CRM_GROUP_THEME'],// тема
                self::otvetOperatora =>$arFields[self::otvetOperatora] // final correct
            ];

            if($arFields[self::fildsFile]){
                $arFileDeal = [];

                foreach ($arFields[self::fildsFile] as $d=> $idFile){
                    if(!empty($idFile['ID'])){
                        $arFileDeal[$d] = CFile::MakeFileArray($idFile['ID']);
                        $arFileDeal[$d]['ID'] = $idFile['ID'];
                        $arFileDeal[$d]['MODULE_ID'] = 'crm';
                    }else{
                        if(empty($idFile['tmp_name'])){
                            $arFile = CFile::MakeFileArray($idFile);
                            $arFileDeal[$d] = $arFile;
                            $arFileDeal[$d]['ID'] = $idFile;
                        }else{
                            $arFileDeal[$d] = CFile::MakeFileArray($idFile['tmp_name']);
                            $arFileDeal[$d]['ID'] = CFile::SaveFile($idFile, "crm");
                        }
                        $arFileDeal[$d]['MODULE_ID'] = 'crm';
                    }

                }
            }

            $dlaBeka = '';
            if(!empty($arFields['UF_CRM_1615535331993'])){
                $dlaBeka = '👉 Дополнение из обращения '.$arFields['ID'].' от '.$arFields['DATE_CREATE'].': '.$arFields['UF_CRM_1615535331993']. ' | ';
            }
            $param = [
                'deal'=> $paramDeal,
                'filter'=>$filter,
                'select'=>$arSelect,
                'comment'=> $dlaBeka.'Комментарий: '.$arFields['COMMENTS'],
                'file'=>$arFileDeal,
                'fileIds' => $arFields[self::fildsFile],
                'date'=>$arFields['BEGINDATE'],
                'taskcomment' => $arFields['COMMENTS'],
                'dlaBeka'=>$arFields['UF_CRM_1615535331993'],
                'datecreate'=>date('d.m.Y'),
            ];

            self::dealSuitSearh($param);

        }
    }


    public static function dealSuitSearh($param){
        /**
         * $id,$filter, $arSelect
         * ищем дубликат
         */

        if(CModule::IncludeModule('crm'))
            self::baclog($param, '$param');
        $deal = CCrmDeal::GetList(array(), $param['filter'],  $param['select']);

        $dealID = '';
        $comment = '';
        while ($arDealRes = $deal->Fetch())
        {
            // self::baclog($arDealRes, '$arDealRes');
            if($param['deal']['ID'] != $arDealRes['ID'] && $arDealRes['STAGE_ID'] !='WON'){
                $dealID = $arDealRes['ID'];
                $comment = $arDealRes['COMMENTS'];
                $name= $arDealRes['TITLE'];
                $idDeaiSuit = $arDealRes['UF_CRM_1618320132521'];
                $stageID = $arDealRes['STAGE_ID'];
                $beginDate =  $arDealRes['DATE_CREATE'];
            }
        }

        if($dealID){
            // проверка задачи в целевом обращении, если нет выходим
            $idTask = self::searhDealOrTask($dealID);
            self::baclog($idTask, '$idTask');
            if(empty($idTask)){ return false; } // final correct

            if(!empty($idDeaiSuit) && $_REQUEST['params']['DOPER'] == 'Y'){
                $idDealComment = $idDeaiSuit;

            }else{
                $idDealComment = $param['deal']['ID'];
            }
            $paramUpdate = [
                'id' => $dealID,// id result searh deal
                'name'=>$name,
                'COMMENTS'=> $comment. '👉 Дополнение из обращения '.$idDealComment.' от '.$param['datecreate'].' --- '.$param['comment'],
                'file'=>$param['file'],
                'fileIds' => $param['fileIds'],
                'idclosed'=>$param['deal']['ID'],
                'stageID'=>$stageID,
                self::otvetOperatora=>$param['deal'][self::otvetOperatora] // final correct
            ];

            $TaskArray = self::searhDealOrTask($dealID);

            if(!empty($TaskArray)){
                $paramUpdate['task'] = '1';
                self::addUpdateFildsTaskOrDopolnenie($TaskArray);

                $arFilesTask = [];
                /*foreach ($paramUpdate['fileIds'] as $fileTaska){
                    $arFilesTask [] = CFile::MakeFileArray($fileTaska);
                }*/
                $arResultCommentTask = '
                    👉 Дополнение из обращения №'.$param['deal']['ID'].' от '.$param['datecreate']. '
                     Описание задачи в Бэкофис: '.$param['dlaBeka'].' 
                     Комментарий : '.$param['taskcomment'];
                //self::baclog($arFilesTask, '$arFilesTask');
                /*$ids = array_filter(array_column($param['file'] ?? [], 'ID'));
                if(!empty($ids)){*/
                    self::addUpdateTaskAndComent($TaskArray['ID'], $arResultCommentTask, $paramUpdate['fileIds']);
                /*}else{
                    self::addUpdateTaskAndComent($TaskArray['ID'], $arResultCommentTask, $arFilesTask);
                }*/

            }else{
                //self::updateDealDuble($paramUpdate);
            }
            if($_REQUEST['params']['DOPER'] != 'Y' ) {
                self::baclog($paramUpdate, 'updateDealDubleNEW $paramUpdate');
                self::updateDealDubleNEW($paramUpdate);
            }
        }
    }

    public static function dataDeal($idDeal){
        \Bitrix\Main\Loader::includeModule('crm');
        $entityTypeId = \CCrmOwnerType::Deal;
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory($entityTypeId);
        $item = $factory->getItem($idDeal);
        $result = $item ->getCompatibleData();
        return $result;
    }

    /**
     * @return
     * duble update
     */
    public static function updateDealDubleNEW($paramUpdate){
        \Bitrix\Main\Loader::includeModule('crm');
        $joinFiles = [];
        //создаем фабрику
        $entityTypeId = \CCrmOwnerType::Deal;
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory($entityTypeId);
        //перекидываем поля в основную сделку

        //  self::baclog($paramUpdate, '$paramUpdate ===========');
        $item = $factory->getItem($paramUpdate['id']);
        if (!is_array($paramUpdate['file']) && empty($paramUpdate['file'])) {
            $paramUpdate['file'] = [];
        }else{
            $ids = array_filter(array_column($paramUpdate['file'] ?? [], 'ID'));
            self::baclog($ids, 'fileIds $paramUpdate $ids ');
            if(!empty($ids)){
                $paramUpdate['fileIds'] = array_column($paramUpdate['file'], 'ID');
            }
        }
        if ($paramUpdate['fileIds']) {
            $dealFiles = $item ->getCompatibleData()[self::fildsFile];
            $mergedFiles = array_merge($dealFiles, $paramUpdate['fileIds']);
            $dealFiles = array_unique($mergedFiles);
        }

        $item->set("COMMENTS", $paramUpdate['COMMENTS']);
        if($paramUpdate['task'] != '1'){
            $item->set("TITLE", $paramUpdate['name'].' ✋');
        }

        $operation = $factory->getUpdateOperation($item);
        $operation->disableAllChecks();
        $item->save();
        //$result = $operation->launch();
        self::addCommentDealDopolnenie($paramUpdate['id'], $paramUpdate['COMMENTS']);
        // закрываем дубль
        $CommentClosed = 'Обращение является дублем обращения <a href="https://'.self::portal.'/crm/deal/details/'.$paramUpdate['id'].'/">№'.$paramUpdate['id'].'</a>';
        $itemDuble = $factory->getItem($paramUpdate['idclosed']);
        $CommentClosed2 = 'Обращение является дублем обращения №'.$paramUpdate['id'];

        if(empty($paramUpdate[self::otvetOperatora])){ // final correct
            $itemDuble->set (self::otvetOperatora, $CommentClosed2); // ответ оператора
        }
        $operation = $factory->getUpdateOperation($itemDuble);
        $itemDuble->set(self::idDubleFilds, $paramUpdate['id']);
        $itemDuble->set("STAGE_ID", 'WON');

        $operation->disableAllChecks();
        $itemDuble->save();
        //$result = $operation->launch();

        if ($paramUpdate['fileIds'] )  { //&& !empty($_REQUEST['fields'])
            $paramDealDoper = [
                'id' => $paramUpdate['id'],
                'files' => $dealFiles,
            ];
            // self::baclog($paramDealDoper, 'UpdateDealDopolnenieTwoo ');
            self::UpdateDealDopolnenieTwoo($paramDealDoper);
            file_put_contents('/home/bitrix/www/local/request-suit/request-id/'.$paramUpdate['id'].'.ini', time());
        }
        self::addCommentDealDopolnenie($paramUpdate['idclosed'], $CommentClosed);

    }

    public static function deleter($path, $day=15){
        $directory = $path;

// Количество дней, после которых файлы считаются устаревшими
        $daysToKeep = $day;

// Проверяем, существует ли указанная папка
        if (!is_dir($directory)) {
            self::baclog("Ошибка: Указанная папка не существует или не является директорией.", 'err 398');
        }
// Открываем папку
        if ($handle = opendir($directory)) {
            // Получаем текущее время
            $now = time();
            // Читаем содержимое папки
            while (false !== ($file = readdir($handle))) {
                // Пропускаем текущую и родительскую папки
                if ($file == '.' || $file == '..') {
                    continue;
                }
                $filePath = $directory . DIRECTORY_SEPARATOR . $file;

                // Проверяем, является ли элемент файлом (а не папкой)
                if (is_file($filePath)) {
                    // Получаем время последнего изменения файла
                    $fileTime = filemtime($filePath);

                    // Вычисляем возраст файла в днях
                    $fileAgeInDays = ($now - $fileTime) / (60 * 60 * 24);

                    // Если файл старше заданного количества дней - удаляем его
                    if ($fileAgeInDays > $daysToKeep) {
                        if (unlink($filePath)) {

                            self::baclog("Удален файл: $file (возраст: " . floor($fileAgeInDays) . " дней)", 'err 396');
                        } else {

                            self::baclog("Не удалось удалить файл: $file", 'err 398');
                        }
                    }
                }
            }
            closedir($handle);
        } else {
            // self::baclog('Ошибка: Не удалось открыть указанную папку', 'err 404');

        }
    }

    /**
     * @param $fields
     * @return bool
     * Блокируем смену стадии если сделка закрыта
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function CorrectOnBeforeCrmDealUpdate(&$fields): bool
    {
        if ($fields['MODIFY_BY_ID'] == 0 || $fields['MODIFY_BY_ID'] != \Bitrix\Main\Engine\CurrentUser::get()->getId()) return true;

        if (empty($fields['ID'])) return true;

        // Получаем текущую сделку
        $deal = \Bitrix\Crm\DealTable::getRow(
            [
                'filter' => ['=ID' => $fields['ID']],
                'select' => ['STAGE_ID']
            ]
        );

        if (empty($deal)) return true;

        $closedStages = ['WON'];
        $isCurrentlyClosed = in_array($deal['STAGE_ID'], $closedStages);

        // Если сделка закрыта и пытаются изменить стадию
        if ($isCurrentlyClosed && isset($fields['STAGE_ID']) && !empty($fields['UF_CRM_1752503776877'])) {
            // Запрещаем изменение
            $GLOBALS['APPLICATION']->ThrowException("Изменение стадии закрытой сделки (дубля) запрещено");
            return false;
        }

        return true;
    }

    public static function SelectedOnAfterCrmDealUpdate(&$arFields){

        if ($arFields['MODIFY_BY_ID'] == 0 || $arFields['MODIFY_BY_ID'] != \Bitrix\Main\Engine\CurrentUser::get()->getId()) {
            return;
        }

        if(!empty($arFields[self::dopFile]) ){
            $arDuble = self::dataDeal($arFields['ID']);
            foreach ($arFields[self::dopFile] as $file){
                $arFiles[] = CFile::SaveFile($file, 'tmp');
            }

            if(is_array($arFiles) && is_array($arDuble[self::fildsFile])){
                $mergedFiles = array_merge($arFiles , $arDuble[self::fildsFile]);
                $arFilesDoper = array_unique($mergedFiles );
            }else{
                $arFilesDoper = $arFiles;
            }
            $paramDealDoper = [
                'id'=>$arFields['ID'],
                'files'=>$arFilesDoper,
                //'df'=>'Y'
            ];
            //    self::baclog($paramDealDoper, '$paramDealDoper ** 423 ******');
            self::UpdateDealDopolnenieTwoo($paramDealDoper);
            $paramDealClear = [
                'id'=>$arFields['ID'],
                'files'=>NULL,

            ];
            self::UpdateDealDopolnenie($paramDealClear);

        }
    }


    /**
     * ZNI DOUBLE PARTH 2
     */
    /**
     * @param $arResIblock
     * @param $nameLog
     * @return void
     */

    public static function OnBeforeCrmDealUpdateDopolnenieObrashenie($arFields){
        //file_put_contents("/home/bitrix/www/local/log/test23.log", "arFields" . print_r($arFields, true) . PHP_EOL, FILE_APPEND);

        if ($arFields['MODIFY_BY_ID'] == 0 || $arFields['MODIFY_BY_ID'] != \Bitrix\Main\Engine\CurrentUser::get()->getId()) {
            return;
        }

        global $USER;

        // if ($arFields['DATE_MODIFY']) return;


        // Если у нас нет предыдущих данных, получаем их
        $prevDealData = [];

        /* if($arFields['STAGE_ID'] == 'WON'
             || $arFields['CATEGORY_ID'] != 0
             || empty($arFields['UF_CRM_1615535331993']) ){ return false; } // final correct
 */

        $ruk = false;
        if(empty($arFields['DATE_CREATE']) && $arFields["ID"]){
            $DubleDate = self::dataDeal($arFields["ID"]);
            $arFields['DATE_CREATE'] = $DubleDate['DATE_CREATE'];
            $ruk = true;
        }
        if(isset($_REQUEST['PARAMS']['DEAL_ID'])){
            if ($_REQUEST['PARAMS']['DEAL_ID'] != $arFields['ID'] && $_REQUEST['PARAMS']['DEAL_ID'] != $DubleDate['ID']) {
                return;
            }
        }


        if(CModule::IncludeModule('crm') && !empty($arFields['DATE_CREATE']) ) { //&& !empty($arResultdeal['STAGE_ID'])


            $dateString = $arFields['DATE_CREATE'];
            $timestampCreate = strtotime($dateString) + 24*(2 * 3600) + 120;

            if($arFields['DATE_CREATE'] || $ruk == true ){

                if($arFields['ID']){
                    $arFilter = array(
                        "ID"=>$arFields['ID'], //выбираем определенную сделку по ID
                        "CHECK_PERMISSIONS"=>"N" //не проверять права доступа текущего пользователя
                    );
                    $arSelect = [];
                    $arResultdeal =[];

                    // $resdeal =   CCrmDeal::GetListEx(Array(), $arFilter, false,false, $arSelect);
                    $resdeal = CCrmDeal::GetList(array(), $arFilter, $arSelect);
                    while ($arDealRes = $resdeal->Fetch())
                    {
                        $arResultdeal = $arDealRes;
                    }
                }else{
                    return;
                }

            }else if($_REQUEST['params']['DOPER'] == 'Y'){
                $arFilter = array(
                    "ID"=>$arFields['ID'], //выбираем определенную сделку по ID
                    "CHECK_PERMISSIONS"=>"N" //не проверять права доступа текущего пользователя
                );
                $arSelect = [];
                $arResultdeal =[];

                // $resdeal =   CCrmDeal::GetListEx(Array(), $arFilter, false,false, $arSelect);
                $resdeal = CCrmDeal::GetList(array(), $arFilter, $arSelect);
                while ($arDealRes = $resdeal->Fetch())
                {
                    $arResultdeal = $arDealRes;
                }
            }else{
                return;
            }

            if(!empty($arResultdeal['STAGE_ID']))
                //self::baclog($_REQUEST, ' $_REQUEST --- 414' );

                /**
                 * дополнение в обрашение из ИП
                 * START
                 */

                if($_REQUEST['params']['DOPER'] == 'Y' ){
                    $linkSaveFile = $_SERVER['DOCUMENT_ROOT'].'/local/request-suit/request-id/dop_'.$arResultdeal['ID'].'.ini';
                    if(file_exists($linkSaveFile)){
                        $creationTime = filectime($linkSaveFile);
                        $diff = time() - $creationTime;
                        //  self::baclog($diff, '$diff 427');
                        if($diff < 120){
                            return;
                        }else{
                            self::deleter($_SERVER['DOCUMENT_ROOT'].'/local/request-suit/request-id/', 0);
                        }
                    }
                    file_put_contents($linkSaveFile, $arResultdeal['ID']);

                    if ($_REQUEST['fields'][self::dopFile][0]
                        || $_REQUEST['fields']['COMMENTS']) {
                        //  self::baclog($arResultdeal, '$arResultdeal 424');
                        if (CModule::IncludeModule('im')) {

                            $arNotifyFields = array(
                                "NOTIFY_TITLE" => "Изменение в обращении №" . $arResultdeal['ID'], //заголовок
                                "MESSAGE" => "В обращении №" . $arResultdeal['ID'] .
                                    " произошли изменения  <a href='https://".self::portal."/crm/deal/details/" .
                                    $arResultdeal['ID'] . "/'>подробнее</a>",

                                "MESSAGE_TYPE" => IM_MESSAGE_SYSTEM,
                                // IM_MESSAGE_PRIVATE, IM_MESSAGE_CHAT, IM_MESSAGE_OPEN, IM_MESSAGE_SYSTEM, IM_MESSAGE_OPEN_LINE
                                "TO_USER_ID" => $arResultdeal['ASSIGNED_BY_ID'],
                                "FROM_USER_ID" => 3259,
                                //"AUTHOR_ID" => $userIdOther, //может отличаться от FROM_USER_ID

                                "NOTIFY_TYPE" => IM_NOTIFY_SYSTEM,  // IM_NOTIFY_CONFIRM, IM_NOTIFY_SYSTEM, IM_NOTIFY_FROM
                                "NOTIFY_MODULE" => "main", // module id sender (ex: xmpp, main, etc)
                                "NOTIFY_EVENT" => "manage",

                            );
                            //  CIMMessenger::Add($arNotifyFields);
                        }
                        if($arResultdeal['ID']){
                            $TaskArray = self::searhDealOrTask($arResultdeal['ID']);
                            //   self::baclog($arResultdeal['ID'], '$arResultdeal ID ***************');
                            if($arResultdeal['STAGE_ID'] == '1'){
                                if(!empty($_REQUEST['fields'][self::dopFile][0])){
                                    //   self::baclog($_REQUEST['fields'], '$arFiles ** 445 ******');
                                    $arFiles = [];
                                    self::addUpdateFildsTaskOrDopolnenie($TaskArray);
                                    $arDopFilesTask = [];
                                    foreach ($arResultdeal[self::dopFile] as $filesTaska){
                                        $arDopFilesTask [] = CFile::MakeFileArray($filesTaska);
                                    }

                                    self::addUpdateTaskAndComent($TaskArray['ID'], ' 👉 Дополнение : '. $_REQUEST['fields']['UF_CRM_1615535331993'], $arResultdeal[self::dopFile]);
                                    //   self::baclog($arResultdeal[self::dopFile], 'dopFile ** 475 ******');
                                    if(is_array($arResultdeal[self::dopFile]) && is_array($arResultdeal[self::fildsFile])){
                                        $arFiles = array_merge($arResultdeal[self::dopFile], $arResultdeal[self::fildsFile] );
                                        //    self::baclog($arFiles, '$arFiles ** 454 ******');
                                        $paramDealDoper = [
                                            'id'=>$arResultdeal['ID'],
                                            'files'=>$arFiles,
                                            // 'df'=>'Y'
                                        ];
                                        //    self::UpdateDeal($paramDealDoper);
                                    }
                                }
                            }
                            if($arResultdeal['STAGE_ID'] == 'NEW'){
                                self::addCommentDealDopolnenie($arResultdeal['ID'], $_REQUEST['fields']['UF_CRM_1615535331993']);
                            }
                        }
                    }
                }else{
                    if(!empty($_REQUEST['fields'])){
                        return;
                    }
                    if(!empty($arFields[self::fildsFile]) || !empty($arFields['COMMENTS'])){
                        if($arResultdeal['STAGE_ID'] == 'WON' && !empty($arResultdeal[self::idDubleFilds]) )
                        {
                            self::baclog($_REQUEST, ' $_REQUEST --- 414' );
                            $filePath = '/home/bitrix/www/local/request-suit/request-id/'.$arFields['ID'].'.ini';
                            if (file_exists($filePath)) {
                                return;
                            }
                            //DATE_CREATE
                            $doper = self::DetailDeal($arResultdeal[self::idDubleFilds]);
                            $IDDuble = $doper['ID'];
                            $commentDoperDeal = $doper['COMMENTS'].' 👉  Дополнение: '.$arResultdeal['COMMENTS'];
                            $arResultCommentTask = '
                    👉 Дополнение из обращения №'.$arResultdeal['ID'].' от '.$arResultdeal['DATE_CREATE']. '
                     Описание задачи в Бэкофис: '.$arResultdeal['UF_CRM_1615535331993'].' 
                     Комментарий : '.$arResultdeal['COMMENTS'];
                            if($IDDuble){
                                $TaskArray = self::searhDealOrTask($IDDuble);
                                if($doper['STAGE_ID'] == '1'){
                                    //   if( $doper['UF_CRM_1615486334735'][0]){  }

                                    $arFilesDoper = $doper[self::fildsFile];
                                    $mergedFiles = array_merge($arResultdeal[self::fildsFile] , $doper[self::fildsFile]);
                                    if(!empty($arResultdeal[self::dopFile])){
                                        $mergedFiles = array_merge($arResultdeal[self::dopFile], $mergedFiles);
                                    }
                                    $arFilesDoper = array_unique($mergedFiles );
                                    $paramDealDoper = [
                                        'id'=>$IDDuble,
                                        'files'=>$arFilesDoper,
                                        'COMMENTS'=>$commentDoperDeal,
                                    ];
                                    self::UpdateDeal($paramDealDoper);
                                    self::addUpdateFildsTaskOrDopolnenie($TaskArray, 1);
                                    // CFile::MakeFileArray($idFile);
                                    $arFilesTask = [];
                                    foreach ($arResultdeal[self::fildsFile] as $fileTaska){
                                        $arFilesTask [] = CFile::MakeFileArray($fileTaska);
                                    }
                                    self::addUpdateTaskAndComent($TaskArray['ID'], $arResultCommentTask, $arResultdeal[self::fildsFile]);
                                    file_put_contents('/home/bitrix/www/local/request-suit/request-id/'.$arFields['ID'].'.ini', time());

                                }
                            }
                        }
                    }
                }
        }
        /**
         * END
         */
    }

    /**
     * @param $param
     *  'id'=>$IDDuble,
    'files'=>$arFiles,
    'comments'=>$arResultdeal['COMMENTS'],
     *
     */
    public static function UpdateDealDopolnenie($paramUpdate){
        $connection = \Bitrix\Main\Application::getConnection();
        $sqlHelper = $connection->getSqlHelper();
        //  self::baclog($paramUpdate, '1-- UpdateDealDopolnenie $serializedValue');
        if(empty($paramUpdate['files'])){
            $connection->queryExecute(
                "UPDATE b_uts_crm_deal 
     SET ".self::dopFile." = NULL
     WHERE VALUE_ID = ".$paramUpdate['id']);
        }else{
            $fileIds = $paramUpdate['files'];
            $serializedValue = $sqlHelper->forSql(serialize($fileIds));
            $connection->queryExecute(
                "UPDATE b_uts_crm_deal 
     SET ".self::dopFile." = ".$serializedValue."
     WHERE VALUE_ID = ".$paramUpdate['id']);
        }
    }

    public static function UpdateDealDopolnenieTwoo($paramUpdate){

        $connection = \Bitrix\Main\Application::getConnection();
        $sqlHelper = $connection->getSqlHelper();
        $newValue = serialize($paramUpdate['files']);
        $escapedValue = $sqlHelper->forSql($newValue);

        $connection->queryExecute("
    UPDATE b_uts_crm_deal 
    SET ".self::fildsFile." = '{$escapedValue}'
    WHERE VALUE_ID = ".$paramUpdate['id']);

// Проверим результат
        /*  $updatedValue = $connection->query("SELECT UF_CRM_1615486334735 FROM b_uts_crm_deal WHERE VALUE_ID = 4029898")
              ->fetch()['UF_CRM_1615486334735'];
          self::baclog("Значение после прямого SQL: " . $updatedValue, 'DIRECT_SQL_RESULT');
        */ // die();
    }


    public static function UpdateDeal($paramUpdate){
        // self::baclog($paramUpdate, '$paramUpdate 1  ***************');
        \Bitrix\Main\Loader::includeModule('crm');
        $joinFiles = [];
        //создаем фабрику
        $entityTypeId = \CCrmOwnerType::Deal;
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory($entityTypeId);
        //перекидываем поля в основную сделку
        $item = $factory->getItem($paramUpdate['id']);

        $filesFormatted = [];
        foreach ($paramUpdate['files'] as $index => $fileId) {
            if (CFile::GetByID($fileId)->Fetch()) {
                $filesFormatted["n{$index}"]['VALUE'] = $fileId;
            }else{
                // self::baclog("Файл с ID {$fileId} не существует!\n", 'не существует ** 606 ***************');
            }
        }

        if($paramUpdate['df']=='Y'){
            //  self::baclog($filesFormatted, '-- filesFormatted ** 708 ***************');
            $item->setFromCompatibleData([self::dopFile =>$filesFormatted]);

            $operation = $factory->getUpdateOperation($item);
            $operation->disableAllChecks(); // Отключаем проверки
            $result = $operation->launch(); // Сохраняем

            if (!$result->isSuccess()) {
                $errors = $result->getErrorMessages();
                //  self::baclog($errors, 'FORCED_UPDATE_ERROR');
            }

        }else{
            // self::baclog($filesFormatted, '$normalizedFiles ** 636 ***************');
            $paramTwoo =[
                'id'=>$paramUpdate['id'],
                'files'=>$paramUpdate['files'],
            ];
            self::UpdateDealDopolnenieTwoo($paramTwoo);

            if(!empty($item ->getCompatibleData()[self::dopFile]) ){
                $paramDealClear = [
                    'id'=>$paramUpdate['id'],
                    'files'=>NULL,

                ];
                self::UpdateDealDopolnenie($paramDealClear);
            }

            // $item->set('UF_CRM_1615486334735', $filesFormatted);
            //$item->setFromCompatibleData(['UF_CRM_1615486334735' =>$filesFormatted]);
        }

    }

    /**
     * @param $ID
     * @return array|void
     */
    public static function DetailDeal($ID ){
        if(CModule::IncludeModule('crm')) {

            $arFilter = array(
                "ID"=>$ID, //выбираем определенную сделку по ID
                "CHECK_PERMISSIONS"=>"N" //не проверять права доступа текущего пользователя
            );

            $arSelect = [
                'ID',
                self::fildsFile,
                self::idDubleFilds,
                'SOURCE_ID',
                'COMMENTS',
                self::dopFile,
                'STAGE_ID',
                'BEGINDATE'
            ];
            // $arSelect = [];
            $arResultdeal =[];
            $resdeal = CCrmDeal::GetList(array(), $arFilter, $arSelect);
            while ($arDealRes = $resdeal->Fetch())
            {
                $arResultdeal = $arDealRes;
            }
            return $arResultdeal;
        }
    }

    public static function addCommentDealDopolnenie($dealId, $text){
        $authorID = '3073';
        if (!empty($attachments))
            $settings = array('HAS_FILES' => 'Y');
        else
            $settings = array('HAS_FILES' => 'N');

        $text = str_replace("<br>", " ", $text);
        $entryID = \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => '✋ '.$text,
                'FILES' => $attachments,
                'SETTINGS' => $settings,
                'AUTHOR_ID' => $authorID,
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealId))
            )
        );

        $resultUpdating = Bitrix\Crm\Timeline\Entity\TimelineBindingTable::update(
            array('OWNER_ID' => $entryID, 'ENTITY_ID' => $dealId, 'ENTITY_TYPE_ID' => CCrmOwnerType::Deal),
            array('IS_FIXED' => 'Y')
        );
        // file_put_contents('/home/bitrix/www/local/log/dubledealtest.log', (print_r('опубликовали коммент стр446',true).PHP_EOL),FILE_APPEND);

    }

    public static function searhDealOrTask($deal){

        if(CModule::IncludeModule("tasks")){
            $autorId = 3073;
            $arSelect = array("ID", "TITLE", "RESPONSIBLE_ID", "UF_*");
            $arFilterTask = array("UF_CRM_TASK" => "D_".$deal, "CHECK_PERMISSIONS"=>"N");
            $res =  CTasks::GetList(
                Array("TITLE" => "ASC"),
                $arFilterTask, //"D_".$idDeal ,
                $arSelect,
                array("USER_ID" => $autorId)
            );
            $idTask=[];
            while ($arTask = $res->GetNext()) {
                $idTask = $arTask;
            }
            return $idTask;
        }
    }


    public static function addUpdateTaskAndComent($taskId, $comment, $arFiles=[], $flag=null) {
        if (!\Bitrix\Main\Loader::includeModule('tasks') ||
            !\Bitrix\Main\Loader::includeModule('im')) {
            return false;
        }
        $authorId = 3073;
        $chatData = \Bitrix\Im\Model\ChatTable::getList(Array(
            'select' => ['ID'],
            'filter' => [
                '=ENTITY_TYPE' => 'TASKS_TASK',
                '=ENTITY_ID' => $taskId,
            ]
        ))->fetch();

        if($flag == null && empty($_REQUEST['ACTION_ENTITY_ID'])){
            $patternData = self::extractPatternData($comment);

            if (!$patternData) {
                self::baclog("No pattern data found, skip duplicate check", 'PATTERN');
            } else {
                $res = MessageTable::getList([
                    'select' => ['ID', 'MESSAGE'],
                    'filter' => [
                        'CHAT_ID' => $chatData['ID'],
                    ]
                ]);
                foreach ($res as $msg) {
                    if (stripos($msg['MESSAGE'], 'Дополнение из обращения') !== false &&
                        stripos($msg['MESSAGE'], $patternData['number']) !== false &&
                        stripos($msg['MESSAGE'], $patternData['date']) !== false) {
                        self::baclog($patternData, '$patternData');
                        return false;
                    }
                }
            }
        }
        if(is_array($arFiles) && !empty($arFiles)){
            $arFiles = \CIMDisk::UploadFileFromMain($chatData['ID'], $arFiles);
            $arFiles = array_map(fn($id) => 'upload' . $id, $arFiles);
            return \CIMDisk::UploadFileFromDisk($chatData['ID'], $arFiles, $comment, ['SKIP_USER_CHECK' => true, 'AS_FILE' => true]);
        }else{
            $arFields = array(
                "MESSAGE" => $comment,
                "TO_CHAT_ID" => $chatData['ID'],
            );
            return \CIMMessenger::Add($arFields);
        }
        // Добавляем комментарий
        /*$TaskItem = \CTaskItem::getInstance($taskId, $authorId);
        $fields = [
            'AUTHOR_ID' => $authorId,
            'USE_SMILES' => 'N',
            'POST_MESSAGE' => $comment,
            'FILES' => $arFiles,
            'AUX' => 'N'
        ];

        return \CTaskCommentItem::add($TaskItem, $fields);*/
    }

    private static function extractPatternData($comment) {
        // Ищем паттерн: "Дополнение из обращения №XXXXXXX от DD.MM.YYYY"
        if (preg_match(
            '/Дополнение из обращения №?(\d+)\s*от\s*(\d{2}\.\d{2}\.\d{4})/',
            htmlspecialchars_decode($comment, ENT_QUOTES | ENT_HTML401),
            $matches
        )) {
            return [
                'number' => $matches[1],
                'date' => $matches[2]
            ];
        }
        return null;
    }
    /**   public static function addUpdateTaskAndComent($taskId, $comment, $arFiles){
    if (CModule::IncludeModule("tasks")){
    $autorId = 3073;
    $TaskItem = \CTaskItem::getInstance($taskId, $autorId); // 1 - USER_ID от чьего имени работаем с задачей
    // добавить коммент

    $fields = array(
    'AUTHOR_ID' => $autorId, // Идентификатор пользователя, от имени которого создается комментарий.
    'USE_SMILES' => 'N',  // (Y|N) - парсить или нет комментарии на наличие смайлов.
    'POST_MESSAGE' => $comment, // Текст сообщения.
    'FILES' => $arFiles, // Массив файлов.
    'AUX' => 'N', // (Y|N) - обновить модуль статистики и отправить сообщение о новом сообщении получателям.
    );

    if (!empty($arFiles)) {
    // $fields["UF_FORUM_MESSAGE_DOC"] = $arFiles;
    // CTasks::AddFiles($taskId, $arFiles, array('CHECK_RIGHTS_ON_FILES'=>"N", "USER_ID"=>$autorId));
    }
    $idComment = \CTaskCommentItem::add($TaskItem, $fields);
    self::baclog($idComment, '$idComment');
    }
    }
     */
    public static function addUpdateFildsTaskOrDopolnenie($idTask, $doper=false){
        if(CModule::IncludeModule("tasks")){
            $obTask = new CTasks;
            if($doper == 1){
                /*   $idTask['TITLE'] =   str_replace('✋','',$idTask['TITLE']);
                   $obTask->Update(
                       $idTask['ID'],
                       array(
                           "TITLE" =>  $idTask['TITLE']
                       ),
                       array('USER_ID' => 3073)
                   );*/
            }else{
                $obTask->Update(
                    $idTask['ID'],
                    array(
                        "TITLE" => '✋ '.$idTask['TITLE']
                    ),
                    array('USER_ID' => 3073)
                );
            }
        }
    }

    public static function baclog($arResIblock, $nameLog=null){
        $log = "\n------------------------\n";
        $log .= print_r($arResIblock, 1);
        $log .= "\n------------------------\n";
        file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/upload/ZNI-dubledeal_'.date('d.m.Y').'.log', date('d.m.Y H:i:s').' - '.$nameLog
            .' = '.$log,
            FILE_APPEND);
    }

}