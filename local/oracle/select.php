<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

use Local\Oracle\OCIdb;

require_once($_SERVER['DOCUMENT_ROOT'] . '/local/oracle/OCIdb.php');
/*class MessageModel extends OCIdb{
    public function setSource(){
        $this->_table_name='sm_sdz.bitrix_inform';
    }


    public function initialize()
    {
        // Skips fields/columns on all operations: SLECT/INSERT/UPDATE operations
        $this->setDataFormat('dd.mm.yyyy');
    }
}*/

$user = 'ues_bitrix';
$password = '<Bnhbr$;';
$ident = '10.88.66.10:1521/dbia.ad.uralsbyt.ru'; //ip_or_computer_name:1523/THE_SID
//$dbOCIPHP=new OCIdb();
$dbOCIPHP = new OCIdb($user, $password, $ident);
if (!$dbOCIPHP->sql_connect($user, $password, $ident)) {
    die('No database connection! Reason: ' . $dbOCIPHP->_error_message);
}

//$MessageController=$dbOCIPHP->loadModel('MessageModel');
$MessageController = $dbOCIPHP->loadModel('sm_sdz.bitrix_inform', 'dd.mm.yyyy', $user, $password, $ident);

$dateSend = '';


if (!empty($_GET['dateSend'])) {
    $dateSend = $_GET['dateSend'];
    $elsSend = $_GET['elsSend']; //7400000589
}

$elsSend = $_GET['elsSend'];
if (!empty($_GET['channel'])) {
    $channel = $_GET['channel'];
}


if (!empty($dateSend) && !empty($elsSend)) {
    $param = array(
        "where" => "( ELS_NKR=" . $elsSend . " AND TRUNC(DAT) = TO_DATE('" . $dateSend . "', 'dd.mm.yyyy'))",
        "order" => 'order by DAT',
    );
} elseif (empty($dateSend) && !empty($elsSend)) {
    $param = array(
        "where" => "ELS_NKR=" . $elsSend . "",
        "order" => 'order by DAT',
    );
} elseif (empty($dateSend) && empty($elsSend)) {
    $param = 'not param';
}

/* if(!empty($channel) && !empty($elsSend) && empty($dateSend)){
     $param = array(
         //"where"=>'( ELS_NKR='.$elsSend.' AND CHANNEL="'.$channel.'")',
         "where"=>   ' CHANNEL="'.$channel.'"',
         "order"=>   'order by DAT',
     );
 }*/


if ($param == 'not param') {
    echo $param;
} else {
    $sEls = $MessageController->findColumn($param);
    if ($sEls) {
        $sEls = json_encode($sEls);
        echo $sEls;
    } else {
        echo 'N';
    }
}






