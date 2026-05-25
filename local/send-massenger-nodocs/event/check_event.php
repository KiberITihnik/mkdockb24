<?php
require_once($_SERVER["DOCUMENT_ROOT"] . "/local/send-massenger-nodocs/function.php");

if (!empty($_REQUEST['DEAL_ID'])) {
    $idDeal = (int)$_REQUEST['DEAL_ID'];
    $idTask = taskIdSearhNoDoc($idDeal);
    $_REQUEST['taskID'] = $idTask;
}

if ($_REQUEST['taskID'] && $_COOKIE['idTask' . $_REQUEST['taskID']] == 'Y') {
    // echo "<pre>"; print_r($_REQUEST); echo "</pre>";
    $idTask = $_REQUEST['taskID'];
    $fileEvent = $_SERVER["DOCUMENT_ROOT"] . '/local/send-massenger-nodocs/param/idevent_task_' . $idTask . '.ini';

    if (file_exists($fileEvent)) {
        $resEvent = file_get_contents($fileEvent, true);
        $linkEventCheck = 'https://' . $_SERVER['SERVER_NAME'] . '/local/send-massenger-nodocs/task-result.php?idtask=' . $idTask . '&event=' . $resEvent . '&ct=' . TOKEN . '&eventCheck=Y';
        $options = array(
            'http' => array(
                'method' => "GET",
                'header' => "Accept-Language: en-US,en;q=0.9,ru;q=0.8\r\n" .
                    "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/78.0.3904.50 Safari/537.36 OPR/65.0.3467.16 (Edition beta)\r\n"
            )
        );
        $context = stream_context_create($options);
        file_get_contents($linkEventCheck, false, $context);
    }
}