<?php
use \Bitrix\Main\Engine\Response;

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'] . "/bitrix/modules/main/include/prolog_before.php");
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$arc_json = file_get_contents("php://input");
$arc_data = json_decode($arc_json, true);

$archive = new Response\Zip\Archive($arc_data['ArcTitle']);

foreach ($arc_data['AppealDocsID'] as $fileId){
    $archive->addEntry(Response\Zip\ArchiveEntry::createFromFileId($fileId));
}

$archive->send();
