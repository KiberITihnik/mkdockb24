<?php
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");
use Bitrix\Main\Type\DateTime;
\Bitrix\Main\Loader::includeModule('tasks');
\Bitrix\Main\Loader::IncludeModule('forum');
$config = include __DIR__.'/config.php';
require_once($_SERVER["DOCUMENT_ROOT"]."/local/send-massenger-nodocs/function.php");
if(!CModule::IncludeModule('crm')) die('error');
$idTask = $_GET['idtask'];
$textEndDocs = '';
$token = $_GET['ct'];


if($token == TOKEN){
    if($idTask){
        $fields = \Bitrix\Tasks\Internals\TaskTable::getById($idTask)->fetch();
        $task = new \Bitrix\Tasks\Item\Task($idTask, 3073);
        $data = $task->export(array('ID', 'UF_#'));

        $dateChange = $fields['CHANGED_DATE'];
        $dateChangeFormat = $dateChange->toString(new \Bitrix\Main\Context\Culture(array("FORMAT_DATETIME" => "d.m.Y")));
        $dateChangeFormat = $dateChange->add("25 day");
        /**
         * Дата окончания рассылки
         */
        $dateEnd = $dateChangeFormat->toString(new \Bitrix\Main\Context\Culture(array("FORMAT_DATETIME" => "d.m.Y")));
       // sendMail($fields);
       // echo "<pre>"; print_r($fields); echo "</pre>";
        if($_GET['step']>1){
            $textEndDocs = 'Документы требуется предоставить до '.$dateEnd;
        }


        $idDeal = explode('_', $data['UF_CRM_TASK'][0]);

        if($idDeal[1]>0){
            $arFilter = array(
                "ID"=>$idDeal[1],
                "CHECK_PERMISSIONS" => "N" //не проверять права доступа текущего пользователя
            );

            $arSelect = array();
            $res = CCrmDeal::GetList(Array(), $arFilter, $arSelect);
            if($row = $res->Fetch()){

                $phoneClienta = $row['UF_CRM_1616509023760']; // телефон
                $emailClienta = $row['UF_CRM_1635254420']; //$row['UF_CRM_1635254420']; // емайл
                $dateCreate = explode(' ', $row['DATE_CREATE']); // дата создания обращения
                $dateCreate = $dateCreate[0];
                /**
                 * comment verify
                 */

                $docs =  taskComment($idTask);

                /**
                 * источник
                 */
                $resDeal = CCrmDeal::GetListEx(Array(), $arFilter, false,false, $arSelect);

                if($rowfilds = $resDeal->Fetch()){


                    if($rowfilds['SOURCE_ID'] == '2'){ // приемная
                        /**
                         * send email
                         */
                        $numberPriemnayaObrachenia = $row['UF_CRM_1618320132521']; // номер бращения из применой
                        $arEventFields = array(
                            "EMAIL_CLIENTA"                 => $emailClienta,
                            "TEXT_END_DOCS"                 => $textEndDocs,
                            "NUMBER_OBRACHENIE"             => $numberPriemnayaObrachenia,
                            "DATE_OBRACHENIE"               => $dateCreate,
                            "END_DATE"                      => $dateEnd,
                            "DOC"                           => $docs

                        );

                      //  sendMail($arEventFields);
                        if(empty($docs)){
                            $taskCommentNotDoc['result'] = 'Сообщение не отправлено, не прописаны документы. Пропишите документы в формате VIBER: doc1, doc2, doc3, и т.д';
                            $taskCommentNotDoc['status'] = 'N';
                            $taskCommentNotDoc['responsible'] = 'N';
                            addViberTaskComent($idTask, $taskCommentNotDoc);
                            die();
                        }elseif(empty($emailClienta)){
                            $taskCommentNotDoc['result'] = 'Не удалось отправить сообщение, в обращении отсутствует контактная информация, не указан емайл';
                            $taskCommentNotDoc['status'] = 'N';
                            $taskCommentNotDoc['responsible'] = 'N';
                            addViberTaskComent($idTask, $taskCommentNotDoc);
                           // die();
                        }else{

                            $idTaskCook = $APPLICATION->get_cookie('idTask'.$idTask);

                            if($_REQUEST['eventCheck']=='Y' && $_REQUEST['event'] ){ //&& $idTaskCook == 'Y'

                                $eventLinkID = file_get_contents($_SERVER["DOCUMENT_ROOT"].'/local/send-massenger-nodocs/param/idevent_task_'.$idTask.'.ini', true);
                                $paramQuery = [
                                    'base'=>'siteadmin',
                                    'table'=>'*',
                                    'column'=>'*',
                                    'from'=>'b_event',
                                    'where'=>'ID='. $eventLinkID
                                ];
                                $seccesEcsec = baseQuery($paramQuery);

                                if($seccesEcsec['SUCCESS_EXEC'] == 'Y' ){

                                    setcookie("idTask".$idTask, "", time() - 10);

                                  //  taskCompleted($idTask);
                                    $taskMessComment['status'] = 'Y';
                                    $taskMessComment['result'] = 'Сообщение отправлено клиенту на емайл, сообщение ушло из системы';

                                    @unlink($_SERVER["DOCUMENT_ROOT"].'/local/send-massenger-nodocs/param/idevent_task_'.$idTask.'.ini');
                                    @unlink($_SERVER["DOCUMENT_ROOT"].'/local/send-massenger-nodocs/param/responsible_'.$idTask.'.ini');

                                    addViberTaskComent($idTask, $taskMessComment);
                                    taskCompleted($idTask);
                                } else {
                                    $taskMessComment['result'] = 'сообщение не ушло из системы';
                                    addViberTaskComent($idTask, $taskMessComment);
                                }

                            }else{
                                if(!file_exists($_SERVER["DOCUMENT_ROOT"].'/local/send-massenger-nodocs/param/idevent_task_'.$idTask.'.ini')){
                                    $arrSITE =  ['s1', 's2', 'ex'];
                                    $idEvent =  CEvent::Send("DEAL_NOT_DOCUMENT", $arrSITE, $arEventFields, "Y", 189, [], 'ru');
                                    $taskMessComment['status'] = 'N';
                                    $taskMessComment['responsible'] = 'N';
                                    $taskMessComment['result'] = 'Сообщение отправлено клиенту на емайл';

                                    file_put_contents($_SERVER["DOCUMENT_ROOT"].'/local/send-massenger-nodocs/param/idevent_task_'.$idTask.'.ini', $idEvent);
                                    addViberTaskComent($idTask, $taskMessComment);

                                    if(!empty($idEvent)){
                                        $paramQuery = [
                                            'base'=>'siteadmin',
                                            'table'=>'*',
                                            'column'=>'*',
                                            'from'=>'b_event',
                                            'where'=>'ID='.$idEvent
                                        ];
                                        $seccesEcsec = baseQuery($paramQuery);
                                    }
                                    taskCompleted($idTask);
                                }
                            }


                            if($_REQUEST['eventCheck']=='Y'){  }else{
                           //     baclog($seccesEcsec, '$seccesEcsec========');
                                    if($seccesEcsec['SUCCESS_EXEC'] == 'N' || $seccesEcsec['SUCCESS_EXEC'] == 'F' || empty($seccesEcsec['SUCCESS_EXEC'])){
                                        $taskMessComment['responsible'] = 'N';
                                        $taskMessComment['result'] = 'Сообщение стоит в очереди на отправку клиенту, задача возвращена ответственному';
                                        $taskMessComment['status'] = 'N';
                                        addViberTaskComent($idTask, $taskMessComment);
                                }else{
                                    taskCompleted($idTask);
                                }
                            }
                        }
                    }

                    if($rowfilds['SOURCE_ID'] == '1'){ //ВЦОК
                        /**
                         * send VIBER
                         */
                        $text  = 'Добрый день! Рассмотрев Ваше обращение № '.$row['ID'].' от '.$dateCreate.' года
ООО «Уралэнергосбыт» сообщает, 
что предоставленной информации (документов) недостаточно для принятия решения по Вашему вопросу.  
Просим дополнительно предоставить  '.$docs.' по следующим каналам: 
1. офисы компании http://uralsbyt.ru/contacts/otdeleniya-ooo-uralenergosbyt. 
2. интернет-приемная https://uralsbyt.ru/new-internet-priemnaya. 
Задать вопрос: Viber - https://viber.com/uralsbyt-bot  
При повторном обращении просьба ссылаться на номер первоначального обращения. 
В случае отсутствия полного пакета документов до '.$dateEnd.', 
организация оставляет за собой право закрыть Ваше обращение без рассмотрения.
'.$textEndDocs.'
 
Ваш «Уралэнергосбыт».
 
Вы получили это письмо, потому что обратились в ООО «Уралэнергосбыт».';
                        $phone = $phoneClienta; //$phoneClienta

                        if(empty($docs)){
                            $taskMessComment['result'] = 'Сообщение не отправлено, не прописаны документы. Пропишите документы в формате VIBER: doc1, doc2, doc3, и т.д';
                            $taskMessComment['status'] = 'N';
                            $taskMessComment['responsible'] = 'N';
                            addViberTaskComent($idTask, $taskMessComment);
                            die();
                        }elseif(empty($phone)){
                            $taskCommentNotDoc['result'] = 'Не удалось отправить сообщение, в обращении отсутствует контактная информация, не указан телефон';
                            $taskCommentNotDoc['status'] = 'N';
                            $taskCommentNotDoc['responsible'] = 'N';
                            addViberTaskComent($idTask, $taskCommentNotDoc);
                            die();
                        }/*else{
                            // echo "<pre>"; print_r($rowfilds); echo "</pre>";
                            $taskMessComment['result'] = 'сообщение отправлено клиенту в viber';
                            $taskMessComment['status'] = 'N';
                            addViberTaskComent($idTask, $taskMessComment);
                            ViberSend($phone, $text, $idTask, $config);
                        }*/

                    }
                }

            }

        }

    }
}

