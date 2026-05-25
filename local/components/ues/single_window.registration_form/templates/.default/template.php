<?php

use Bitrix\Main\UI\Extension;
use Bitrix\Main\UI\FileInput;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @global CMain $APPLICATION */
$APPLICATION->ShowHead();
/** @var array $arParams */
/** @var array $arResult */

Extension::load(
    [
        'ui.bootstrap4',
        'ui.notification',
        'cusertypeadditionalthemeslist',
        'ui.dialogs.messagebox',
        'jquery',
        'ajax'
    ]
);
?>

<div class="container py-5">
    <form class="needs-validation" novalidate action="" method="post" name="registration-form"
          enctype="multipart/form-data" id="registration-form">
        <div class="row">
            <div class="col-md-4 order-md-1">
                <div class="mb-3">
                    <label for="theme-group-select">Группа тем</label>
                </div>
            </div>
            <div class="col-md-8 order-md-2">
                <div class="mb-3">
                    <select class="form-select d-block w-100 js-resettable-field js-simple-required" id="theme-group-select" name="theme-group">
                        <option value="">Выбрать...</option>
                    </select>
                    <div class="invalid-feedback">
                        Необходимо выбрать группу тем обращения.
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 order-md-1">
                <div class="mb-3">
                    <label for="theme-select">Тема обращения</label>
                </div>
            </div>
            <div class="col-md-8 order-md-2">
                <div class="mb-3">
                    <select class="form-select d-block w-100 js-resettable-field js-simple-required" id="theme-select" name="theme">
                        <option value="">Выбрать...</option>
                    </select>
                    <div class="invalid-feedback">
                        Необходимо выбрать тему обращения.
                    </div>
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 order-md-1">
                <div class="mb-3">
                    <label for="additional-themes-input">Дополнительные темы обращения</label>
                </div>
            </div>
            <div class="col-md-8 order-md-2">
                <div class="mb-3">
                    <input id="additional-themes-input" name="additional-themes" class="form-control js-resettable-field" type="text" value="">
                </div>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 order-md-1">
                <div class="mb-3">
                    <label>Выбор услуг</label>
                </div>
            </div>
            <div class="col-md-8 order-md-2">
                <div id="principal-checkboxes-div" class="mb-3">
                    <!--<div class="form-check form-check-inline">
                        <input name="principals[]" class="form-check-input" type="checkbox" id="ee-fl" value="1">
                        <label class="form-check-label" for="ee-fl">ЭЭ ФЛ</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input name="principals[]" class="form-check-input" type="checkbox" id="te-fl" value="2">
                        <label class="form-check-label" for="te-fl">ТЭ ФЛ</label>
                    </div>-->
                </div>
                <div class="invalid-feedback js-principals-feedback">
                    Необходимо выбрать хотя бы один код услуги.
                </div>
            </div>
        </div>
        <div id="additional-fields-div"></div>
        <?php
        $fileInputParams = [
            'name' => 'FILES[n#IND#]',
            'description' => true,
            'upload' => true,
            'medialib' => true,
            'fileDialog' => true,
            'cloud' => true,
            'delete' => true,
            'edit' => true,
        ];
        ?>

        <div class="row my-md-4 mb-2">
            <div class="col-12">
                <div class="d-flex flex-wrap">
                    <button
                            id="refresh-avelana-documents-button"
                            class="btn btn-outline-primary btn-sm mr-2 mb-2"
                            type="button"
                    >
                        Обновить документы
                    </button>

                    <button
                            id="clear-documents-button"
                            class="btn btn-outline-danger btn-sm mb-2"
                            type="button"
                    >
                        Удалить документы
                    </button>
                </div>
            </div>
        </div>

        <div class="row my-md-4 mb-3">
            <div id="file-input-container">
                <?= FileInput::createInstance($fileInputParams)->show($arResult['PRELOADED_FILES'] ?? []); ?>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 order-md-1 mb-3">
                <label for="response-method-select">Способ ответа</label>
            </div>
            <div class="col-md-8 order-md-2 mb-3">
                <select class="form-select d-block w-100 js-resettable-field" id="response-method-select" name="response-method">
                    <option value="">Выбрать...</option>
                    <?php foreach ($arResult['RESPONSE_METHODS'] as $responseMethodId => $responseMethodName) {
                        echo "<option value='$responseMethodId'>$responseMethodName</option>";
                    }?>
                </select>
            </div>
        </div>
        <div class="row" id="applied-after-auto-informing-div">
            <div class="col-md-4 order-md-1">
                <div class="mb-3">
                    <label for="applied-after-auto-informing-input">Обратился после автоинформирования</label>
                </div>
            </div>
            <div class="col-md-8 order-md-2 mb-3">
                <div class="form-check form-check-inline">
                    <input name="applied-after-auto-informing" class="form-check-input js-resettable-field" type="checkbox" id="applied-after-auto-informing-input">
                </div>
            </div>
        </div>
        <!--suppress HtmlFormInputWithoutLabel -->
        <input name="avelana-request-id" type="text" id="avelana-request-id-input" value="" hidden>
        <!--suppress HtmlFormInputWithoutLabel -->
        <input name="avelana-channel-id" type="text" id="avelana-channel-id-input" value="" hidden>
        <div id="contact-persons-data-div"></div>
        <button id="submit-button" class="btn btn-primary btn-lg btn-block" type="submit">Создать обращение</button>
    </form>
</div>
<script>
    BX.ready(function () {
        BX.SingleWindow.RegistrationForm.create(
            <?=\Bitrix\Main\Web\Json::encode($arResult['INIT_POPUP_MESSAGES'])?>
        );
    });
</script>