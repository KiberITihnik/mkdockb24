<?php
use Local\Services\Cascana;

require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

if (!isset($_REQUEST["IFRAME"]) || $_REQUEST["IFRAME"] !== 'Y') die();
if (!isset($_POST['idCascana']) || $_POST['idCascana'] === '') die();
if (!isset($_POST['idDeal'])    || $_POST['idDeal'] === '') die();


global $APPLICATION;
$APPLICATION->ShowHead();

Bitrix\Main\UI\Extension::load("ui.buttons");

$cascanaId = (int) trim(htmlspecialchars($_POST['idCascana']));
$dealId    = (int) trim(htmlspecialchars($_POST['idDeal']));

//file_put_contents('/home/bitrix/www/local/log/test23.log', '$cascanaId = ' . print_r($cascanaId, true).PHP_EOL, FILE_APPEND);
$arResultCascana = Cascana\CascanaService::getFilesByDealId($cascanaId);

if (is_array($arResultCascana['data']['messages']['byRequestIds'])) {
    $arrContextOptions=array(
        "ssl"=>array(
            "verify_peer"=>false,
            "verify_peer_name"=>false,
        ),
    );
    $context = stream_context_create($arrContextOptions);?>
    <h2>Файлы из Cascana ID - <?=$cascanaId?></h2>
    <form id="controls" action="/local/lib/services/cascana/updatedeal.php" method="post" style="padding: 20px">
        <input type="hidden" name="idDeal" value="<?=$dealId?>">
        <?
        $hasFiles = false;
        foreach ($arResultCascana['data']['messages']['byRequestIds'] as $cascanaFile)
        {
            if (!isset($cascanaFile['attachments'])) continue;

            foreach ($cascanaFile['attachments'] as $k => $cFile)
            {
                $hasFiles = true;

                if($cascanaFile['direction'] == 'Incoming'){
                    $tipeDocs = 'Входящий';
                }
                if($cascanaFile['direction'] == 'Outcoming'){
                    $tipeDocs = 'Исходящий';
                }?>
                <label>
                    <input class="main-grid-checkbox" style="margin-top: 10px" name="file-<?=$cFile['id']?>" type="checkbox" value="<?=$cFile['name']?><?=$cFile['extension']?>[:]<?=$cFile['url']?>">
                    <b><?=$tipeDocs?></b> > <?=$cFile['name']?>

                </label>
                <?
                $mimeToExtension = [
                    '.jpg'  => 'image/jpeg',
                    '.jpeg'  => 'image/jpeg',
                    '.png' => 'image/png',
                    '.gif' => 'image/gif',
                    '.webp' => 'image/webp',
                    '.svg'  => 'image/svg+xml'
                ];
                $mimeType = $mimeToExtension[$cFile['extension']];
                if ($mimeType) {
                    echo '<img width="300px" src="data:'.$mimeType.';base64,' . base64_encode(file_get_contents($cFile['url'], false, $context)) . '">';
                }?><br/>
                <?
            }
        }

        if (!$hasFiles) {
            echo 'нет файлов';
        } else { ?>
            <button type="submit" id="cascana-button-loadfiles" style="margin-top: 30px" class="ui-btn ui-btn-success" disabled>Загрузить</button>
        <?}?>

    </form>
    <?
} else {
    echo 'нет файлов';
}
?>


<script>
    $(document).ready(function(){
        const submit = $("#cascana-button-loadfiles");
        $('.main-grid-checkbox').on('click', function ()
        {
            if ($('#controls input:checkbox:checked').length > 0){
                submit.removeAttr('disabled');
            } else {
                submit.attr('disabled', 'disabled');
            }
        });
    });
</script>
