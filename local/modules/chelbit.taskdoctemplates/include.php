<?php

\Bitrix\Main\Loader::includeModule('chelbit.base');
require(__DIR__.'/vendor/autoload.php');

if(class_exists('\PhpOffice\PhpWord\Settings')) {
//    \PhpOffice\PhpWord\Settings::setPdfRendererName('DomPDF');
//    \PhpOffice\PhpWord\Settings::setPdfRendererPath(__DIR__.'/vendor/dompdf/dompdf');
//    \PhpOffice\PhpWord\Settings::setPdfRendererName('TCPDF');
//    \PhpOffice\PhpWord\Settings::setPdfRendererPath(__DIR__.'/vendor/tecnickcom/tcpdf');
//    \PhpOffice\PhpWord\Settings::setPdfRendererName('MPDF');
//    \PhpOffice\PhpWord\Settings::setPdfRendererPath(__DIR__.'/vendor/mpdf/mpdf');
}


