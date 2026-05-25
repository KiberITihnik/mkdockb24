<?php
define('token', '9TcjfS-3162EA-mSOxI2');
require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");
$idFile = $_POST['IDFILE'];
if($_POST['TK'] == token){
    $filesrc = CFile::GetFileArray($idFile);
    $linkFile = $_SERVER["DOCUMENT_ROOT"].$filesrc['SRC'];
    if(file_exists($linkFile)){
     $fileDetail = base64_encode(file_get_contents($linkFile));
     echo $fileDetail;
    }
}


