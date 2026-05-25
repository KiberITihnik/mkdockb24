<?php
use Bitrix\Crm\Service;

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

if (!isset($_POST['idDeal']) || $_POST['idDeal'] === '') die();
if (!Bitrix\Main\Loader::includeModule('crm')) die();

$UF_DEAL_FILES = 'UF_CRM_1615486334735';
$dealId = (int) trim(htmlspecialchars($_POST['idDeal']));

$dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
$deal = $dealFactory->getItem($dealId);
$dealFiles = $deal->getCompatibleData()[$UF_DEAL_FILES];

$i = 0;
$isFetchAll = true;

function getMimeType($filename): string
{
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $mimeTypes = [
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'txt' => 'text/plain',
    ];

    return $mimeTypes[$extension] ?? 'application/octet-stream';
}

foreach ($_POST as $key => $value)
{
    if ($key === 'idDeal') continue;

    [$fileName, $fileUrl] = explode('[:]', $value);
    $arrContextOptions=array(
        "ssl"=>array(
            "verify_peer"=>false,
            "verify_peer_name"=>false,
        ),
    );
    $context = stream_context_create($arrContextOptions);
    $fileContent = file_get_contents($fileUrl, false, $context);

    if ($fileContent === false) {
        $isFetchAll = false;
        continue;
    }
    $mimeType = getMimeType($fileName);

    $file = [
        'name' => $fileName,
        'content' => $fileContent,
        'type' => $mimeType,
        "MODULE_ID" => 'crm'
    ];

    $fileId  = CFile::SaveFile($file, 'crm');
    if (!$fileId)
    {
        $isFetchAll = false;
        continue;
    }
    $fileOpt = CFile::MakeFileArray($fileId);

    $dealFiles['n'.$i] = $fileOpt;
    $i++;
}
unset($i, $value);

$deal->setFromCompatibleData([$UF_DEAL_FILES => $dealFiles]);
$deal->save();

if ($isFetchAll) {
    echo 'Документы из Cascana в обращение ID - '.$dealId.' Загружены'.PHP_EOL.'Окно браузера будет обновлено';
} else {
    echo 'Ошибка: Загрузка документов из Cascana - в данный момент недоступна...';
}

?>

<script>
    setTimeout(function(){
        parent.location.reload();
    }, 3000);
</script>


