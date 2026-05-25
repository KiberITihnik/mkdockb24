<?php
//ini_set('display_errors', '1');
//ini_set('display_startup_errors', '1');
//error_reporting(E_ALL);
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");


define('itkn', 'd1717bc266b80d13f70c91a951b11eb72d98e9b1c7a149126afd0783e6e30004');
 //echo 'fff';
$arPost = $_POST;
//echo "<pre>"; print_r($arPost); echo "</pre>";
if($arPost) {


    $token = $_POST['tkn'];
    $sender = new ZniVodaCounter\VodaCounter();
   // $sender::baclog($_POST, '$_POST');

    if ($token == itkn && !isset($_POST['dataform']) && isset($_POST['datapost'])) {
        $param = [
            'sity' => $_POST['sity'],
            'street' => $_POST['street'],
            'oblast' => $_POST['oblast'],
            'derevnya' => $_POST['derevnya'],
            'district' => $_POST['district'],
        ];

       $sender::AdresFilterSearch($param);
    }

}




