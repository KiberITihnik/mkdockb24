<?php

use Bitrix\Main\Application;

require __DIR__ . '/RedsmsApiSimple.php';
error_reporting(E_ALL & ~E_NOTICE);
ini_set('log_errors', 'On');
ini_set('error_log', $_SERVER['DOCUMENT_ROOT'] . '/php-errors.log');
define('TOKEN', 'RXRZFnRB8JyBokCBz5-6hEuqMCB4xds');

function taskComment($taskID)
{
    /**
     * @var int ID задачи
     */
    $taskId = $taskID;

    /**
     * @var int ID форума
     */
    $forumId = \Bitrix\Tasks\Integration\Forum\Task\Comment::getForumId();

    $messages = \Bitrix\Forum\MessageTable::getList([
        'select' => ['ID', 'POST_MESSAGE', 'AUTHOR_ID'],
        'filter' => [
            'REAL_TOPIC.FORUM_ID' => $forumId,
            'REAL_TOPIC.XML_ID' => 'TASK_' . $taskId,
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
    $docs = [];
    while ($arGroup = $messages->fetch()) {

        if (strpos($arGroup['POST_MESSAGE'], 'VIBER:') !== false && strpos($arGroup['POST_MESSAGE'], 'Сообщение не отправлено') !== 0) {

            $docs[] = explode(':', $arGroup['POST_MESSAGE']);
        }
    }
    $mess = '';
    if ($docs[0][1]) {
        $mess = $docs[0][1];
    }
    return $mess;

}

/**
 * @param $idDeal
 * @return array
 * @throws TasksException
 */
function taskIdSearhNoDoc($idDeal)
{
    // sleep(60);
    if (CModule::IncludeModule("tasks")) {
        $arSelect = array("ID", "TITLE", "UF_*");
        $res = CTasks::GetList(
            array("TITLE" => "ASC"),
            array("=UF_CRM_TASK" => "D_" . $idDeal), //"D_".$idDeal ,
            $arSelect
        //  array("USER_ID" => 1)
        );

        while ($arTask = $res->GetNext()) {
            // baclog($arTask, 'task');
            return $arTask;
        }
    }
}

function addViberTaskComent($taskId, $comment)
{

    $autorId = 3073;
    $TaskItem = \CTaskItem::getInstance($taskId, $autorId); // 1 - USER_ID от чьего имени работаем с задачей
    // добавить коммент
    $fields = array(
        'AUTHOR_ID' => $autorId, // Идентификатор пользователя, от имени которого создается комментарий.
        'USE_SMILES' => 'N',  // (Y|N) - парсить или нет комментарии на наличие смайлов.
        'POST_MESSAGE' => $comment['result'], // Текст сообщения.
        'FILES' => array(), // Массив файлов.
        'AUX' => 'N', // (Y|N) - обновить модуль статистики и отправить сообщение о новом сообщении получателям.
    );

    \CTaskCommentItem::add($TaskItem, $fields);

    if ($comment['status'] == 'N') {
        $fileUserIDResponsible = $_SERVER["DOCUMENT_ROOT"] . '/local/send-massenger-nodocs/param/responsible_' . $taskId . '.ini';

        if (file_exists($fileUserIDResponsible)) {
            $UserIDResponsible = file_get_contents($fileUserIDResponsible, true);

            $oTaskItem = new CTaskItem($taskId, $autorId);

            try {
                if ($comment['responsible'] == 'N') {
                    $rs = $oTaskItem->Update(array("RESPONSIBLE_ID" => $UserIDResponsible));
                    // @unlink($fileUserIDResponsible);
                } else {
                    $rs = $oTaskItem->Update(array("RESPONSIBLE_ID" => $autorId));
                    @unlink($fileUserIDResponsible);

                }
            } catch (Exception $e) {
                // baclog($e, 'error RESPONSIBLE_ID');
            }
        }

    }
    if ($comment['status'] == 'Y') {
        taskCompleted($taskId);
    }

}

function baseQuery($param)
{
    $connection = Application::getConnection();
    $sqlHelper = $connection->getSqlHelper();
    $sql = "SELECT " . $param['column'] . " FROM " . $param['from'] . " WHERE " . $param['where'];
    //$connection->query($sql, $limit);
    //$connection->query($sql, $offset, $limit);
    $recordset = $connection->query($sql);

    while ($record = $recordset->fetch()) {

        return $record;

    }
}


/*function ViberSend($phone = null, $text = null, $taskID = null, $config)
{

    $login = $config['login'];
    $apiKey = $config['apiKey'];

    $testNumber = $phone;
    $viberSenderName = $config['viberSenderName'];

    $redsmsApi = new \Redsms\RedsmsApiSimple($login, $apiKey);
    $lastMessageUuid = '';

    try {
        //  $path = __DIR__.'/../data/image/REDSMS.png';
        // $files = $redsmsApi->uploadFile($path);

        //  $file = array_shift($files['items']);
        //  $buttonText = 'Кнопка';
        //  $buttonUrl = 'https://cp.redsms.ru/';
        $textViber = $text;

        if (isset($file)) {
            $imageUrl = $file['url'];
        } else {
            $imageUrl = '';
        }

        $lastMessageUuid = '';
        $data = [
            'to' => $testNumber,
            'text' => $textViber,
            'from' => $viberSenderName,
            'route' => \Redsms\RedsmsApiSimple::VIBER_TYPE,
            // 'viber.btnText' => $buttonText,
            // 'viber.btnUrl' => $buttonUrl,
            // 'viber.imageUrl' => $imageUrl,
        ];
        // baclog($data, '$data sendMessage ----------');
        $sendResult = $redsmsApi->sendMessage($data);

        if (!empty($sendResult['items']) && $messages = $sendResult['items']) {
            foreach ($messages as $message) {
                echo $message['to'] . ':' . $message['uuid'] . PHP_EOL;
                $lastMessageUuid = $message['uuid'];
            }
        }
        if ($lastMessageUuid) {
            echo 'Get message info: ';
            $resultMess = json_encode($redsmsApi->messageInfo($lastMessageUuid)) . PHP_EOL;
            echo 'wait 10 sec... ';
            sleep(10);
            $resultMess = json_encode($redsmsApi->messageInfo($lastMessageUuid)) . PHP_EOL;

            $resultMess = json_decode($resultMess, true);
            switch ($resultMess['item']['status']) {
                case 'delivered':
                case 'created':
                    $resultCurl = array(
                        'result' => 'Сообщение успешно доставлено',
                        'status' => 'Y',
                    );
                    break;
                case 'undelivered':

                    $resultCurl = array(
                        'result' => 'Сообщение не было доставлено',
                        'status' => 'N',
                        'responsible' => 'N'
                    );
                    break;

            }
            addViberTaskComent($taskID, $resultCurl);
            //viberVerify($lastMessageUuid, $taskID);
        }
    } catch (\Exception $e) {
        echo 'error code: ' . $e->getCode() . PHP_EOL;
        echo 'error message: ' . $e->getMessage() . PHP_EOL;
        //  baclog($e->getCode(), '$e->getCode() ----------');
        //  baclog($e->getMessage(), '$e->getMessage() ----------');

        if ($e->getCode() == '400') {
            $resultCurl = array(
                'result' => 'Сообщение не было доставлено, ошибка - ' . $e->getMessage(),
                'status' => 'N',
                'responsible' => 'N'
            );
            addViberTaskComent($taskID, $resultCurl);
        }
    }
}*/

function taskCompleted($taskID)
{
    CModule::IncludeModule('tasks'); // подключаем модуль задач
    $taskUserId = 3073;
    $arFields = array('STATUS' => CTasks::STATE_COMPLETED, "RESPONSIBLE_ID" => $taskUserId); // статус завершена

    $oTaskItem2 = new CTaskItem($taskID, $taskUserId);
    try {
        $rs = $oTaskItem2->Update($arFields);

    } catch (Exception $e) {
        // baclog($e, '$e$e$e$e');

    }

}
function baclog($arResIblock, $nameLog = null)
{
    // print_r($arResIblock);
    $log = "\n------------------------\n";
    $log .= print_r($arResIblock, 1);
    $log .= "\n------------------------\n";
    file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/testViber.log', date('d.m.Y H:i:s') . ' - ' . $nameLog . ' = ' . $log,
        FILE_APPEND);
}