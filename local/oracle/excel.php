<?
//echo "<pre>"; print_r($_POST); echo "</pre>";
Header("Content-Type: application/force-download");
Header("Content-Type: application/octet-stream");
Header("Content-Type: application/download");
Header("Content-Disposition: attachment;filename=excel_price.xls");
Header("Content-Transfer-Encoding: binary");

?>



<? $content = '<html><head><title></title>';
$content .='<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">';
$content .= '<style>td {mso-number-format:\@;}.number0 {mso-number-format:0;}.number2 {mso-number-format:Fixed;} </style>';
   $content .= '</head><body>';
    $content .=$_POST['htmlBody'];
    $content .= '</body></html>';





$file = $_SERVER["DOCUMENT_ROOT"].'/upload/autoinform/'.time().'_export.xls';
$filedownload = '/upload/autoinform/'.time().'_export.xls';
file_put_contents($file, $content);
echo $filedownload;
?>