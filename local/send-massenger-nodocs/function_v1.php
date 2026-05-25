<?php

function taskComment ($taskID){
    /**
     * @var int ID задачи
     */
    $taskId = $taskID;

    /**
     * @var int ID форума
     */
    $forumId = \Bitrix\Tasks\Integration\Forum\Task\Comment::getForumId();
    //echo "<pre>"; print_r($forumId); echo "</pre>";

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

    foreach ($messages as $message)
    {
        if (strpos($message['POST_MESSAGE'], 'VIBER') !== false) {
            $docs = explode(':', $message['POST_MESSAGE']);
            return trim($docs[1]);

        }

    }
}

function addTaskComent($taskId, $comment){
    $autorId = 3073;
    $TaskItem = \CTaskItem::getInstance($taskId, $autorId); // 1 - USER_ID от чьего имени работаем с задачей
    // добавить коммент

    $fields = array(
        'AUTHOR_ID' => $autorId, // Идентификатор пользователя, от имени которого создается комментарий.
        'USE_SMILES' => 'N',  // (Y|N) - парсить или нет комментарии на наличие смайлов.
        'POST_MESSAGE' => $comment, // Текст сообщения.
        'FILES' => array(), // Массив файлов.
        'AUX' => 'N', // (Y|N) - обновить модуль статистики и отправить сообщение о новом сообщении получателям.
    );
    \CTaskCommentItem::add($TaskItem, $fields);
}


/*function ViberSend($phone=null, $text=null, $taskID=null){

    $res_phone = $phone;
    $viber_text = $text;
    if($phone !=null && $text !=null){
        $param = [
            'login'=>'URALENERGO_API',
            'password'=>'5qma5x',
            'phone'=>$res_phone,
            'send_viber'=>1,
            'sender_viber'=>'URALENERGO',
            'text_viber'=>$viber_text,
        ];
    }

    $queryData = http_build_query($param);

    $ProntoUrl = 'https://clk.prontosms.ru/sendmessage.php?'.$queryData; // адрес сервера

   // file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/viber_test2.log', print_r($ProntoUrl, 1), FILE_APPEND);
    $ch = curl_init($ProntoUrl );
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    $result = curl_exec($ch);
    curl_close($ch);
  //  sendMail($result);
    if(curl_exec($ch) === false)
    {
        echo 'Ошибка curl: ' . curl_error($ch);
    }
    else
    {
       // echo "<pre>"; print_r($result); echo "</pre>";
    }
   // file_put_contents($_SERVER['DOCUMENT_ROOT'] . '/viber_test2.log', print_r($result, 1), FILE_APPEND);
    curl_close($ch);

    sleep(10);
    viberVerify($result, $taskID);

}*/
/*function viberVerify($idmasseg, $taskID){
    $params = [
        'login'=>'URALENERGO_API',
        'password'=>'5qma5x',
        // 'sender_viber'=>'URALENERGO',
        'id_message'=>$idmasseg
    ];
    sendMail($params);
    $querylink = http_build_query($params);
    $ProntoUrl = 'https://clk.prontosms.ru/sendmessage.php?'.$querylink; // адрес сервера
    $ch = curl_init($ProntoUrl );
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HEADER, false);
    $resultCurl = curl_exec($ch);
    curl_close($ch);

    if(curl_exec($ch) === false)
    {
        echo 'Ошибка curl: ' . curl_error($ch);
    }
    else
    {
        // echo "<pre>"; print_r($result); echo "</pre>";
    }

    switch ($resultCurl){
        case 'deliver':
            $resultCurl = 'Сообщение успешно доставлено';
            break;
        case 'not_deliver':
            $resultCurl = 'Сообщение не было доставлено';
            break;
        case 'expired':
            $resultCurl = 'Сообщение не было доставлено. Абонент находился не в сети в те моменты, когда делалась попытка доставки';
            break;
        case 'send':
            $resultCurl = 'Статус доставки сообщения не получен';
            break;
        case 'partly_deliver':
            $resultCurl = 'Сообщение было отправлено, но статус так и не был получен. В этом случае для разъяснения причин отсутствия статуса необходимо связаться со службой тех. поддержки';
            break;

    }


    addTaskComent($taskID, $resultCurl);
}*/


function sendMail($param){
    $current = print_r( $param, true);
    $send_to = 'ues@wm76.ru';
    $headers = 'From: ues@wm76.ru';
    mail($send_to ,'LOGS',$current, '');
}
