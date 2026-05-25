<?
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle('Отчет по внедрению ЗНИ');
?>
<div class="container">
    <?
    $APPLICATION->IncludeComponent(
        "artwell:zni.report",
        ".new",
        // ".default",
        array(
            'NO_FILTER'=>'Y',
        ),
        false
    );
    ?>
</div>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>