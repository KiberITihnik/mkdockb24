<?php
require($_SERVER["DOCUMENT_ROOT"] . '/bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Bitrix\Main\UI\Extension;
use Local\Service\CrmContactService;
use Bitrix\Main\Page\Asset;

Loader::includeModule('ui');
Loader::includeModule('tasks');
Extension::load('ui.bootstrap4');
Extension::load("ui.forms");
Extension::load("ui.buttons");
Extension::load("ui.buttons.icons");
Extension::load('ui.entity-selector');
Extension::load("ui.notification");
Extension::load("ui.alerts");
CJSCore::Init(['ui', 'jquery3']);

/** @global CMain $APPLICATION */
$APPLICATION->ShowHead();
$APPLICATION->SetTitle('Расширенная карточка звонка');
Asset::getInstance()->addString('<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/js/bootstrap.bundle.min.js" integrity="sha384-gtEjrD/SeCtmISkJkNUaaKMoLD0//ElJ19smozuHV6z3Iehds+3Ulb9Bn9Plx0x4" crossorigin="anonymous"></script>');
Asset::getInstance()->addString('<script src="https://cdn.jsdelivr.net/npm/suggestions-jquery@20.3.0/dist/js/jquery.suggestions.min.js"></script>');
Asset::getInstance()->addString('<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.1/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-+0n0xVW2eSR5OomGNYDnhzAbDsOXxcvSN1TPprVMTNDbiYZCxYbOOl7+AMvyTG2x" crossorigin="anonymous">');
Asset::getInstance()->addString('<link href="https://cdn.jsdelivr.net/npm/suggestions-jquery@20.3.0/dist/css/suggestions.min.css" rel="stylesheet" />');
Asset::getInstance()->addCss('/local/application/app_ext_call_card/style.css');
//Asset::getInstance()->addJs('/local/application/app_ext_call_card/script.js');
Asset::getInstance()->addJs('/local/application/app_ext_call_card/call_card.js');
//Asset::getInstance()->addJs('/local/application/app_ext_call_card/new_phone.js');
//Asset::getInstance()->addJs('/local/application/app_ext_call_card/contact_without_company.js');
//var_dump($_REQUEST);
?>

<?php
$callData = $_REQUEST;
//$callData = '';
if (!$callData) {
    $callData = [
        "AUTH_ID"           => "f6dd16690079e5000074c87e00000dbe00000784a1503eb1aefe5f1517818e05fb4645",
        "AUTH_EXPIRES"      => "3600",
        "REFRESH_ID"        => "e65c3e690079e5000074c87e00000dbe000007dad91ea28438118bb5acc7eb133a50e6",
        "member_id"         => "33a7f45c04c60848f2c8f218c97ab7d2",
        "status"            => "L",
        "PLACEMENT"         => "CALL_CARD",
        "PLACEMENT_OPTIONS" => '{"CALL_ID":"externalCall.f019595290d1f8b19de05f1225225b09.1624558342","PHONE_NUMBER":"79826908191", "LINE_NUMBER":"","LINE_NAME":"","CRM_ENTITY_TYPE":"CONTACT","CRM_ENTITY_ID":"4133676","CRM_ACTIVITY_ID":"undefined","CALL_DIRECTION":"outgoing","CALL_STATE":"connected","CALL_LIST_MODE":"false"}'
    ];
}
//var_dump($callData);
//if($callData["PLACEMENT_OPTIONS"]) {
    //$callData["PLACEMENT"] = "CALL_CARD";
   // $callData["PLACEMENT_OPTIONS"] = json_decode('{"CALL_ID":"externalCall.f019595290d1f8b19de05f1225225b09.1624558342","PHONE_NUMBER":"79262186695", "LINE_NUMBER":"","LINE_NAME":"","CRM_ENTITY_TYPE":"CONTACT","CRM_ENTITY_ID":"/*607486*/","CRM_ACTIVITY_ID":"undefined","CALL_DIRECTION":"outgoing","CALL_STATE":"connected","CALL_LIST_MODE":"false"}');
//
//79262186695
//79998886677
$callData["PLACEMENT_OPTIONS"] = json_decode($callData["PLACEMENT_OPTIONS"]);
//$callData["PLACEMENT_OPTIONS"] = $callData["PLACEMENT_OPTIONS"];
//var_dump( $callData );
//$contactInfo = new ContactInfoExt;
//$contactInfo->installPlacement();
//$arResult = $contactInfo->GetContact($callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER);

if (!$callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER) {
    die('Телефон не определен');
}

$arResult = (new CrmContactService)->getItems($callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER);

if ($callData['PLACEMENT_OPTIONS']->CRM_ENTITY_TYPE === 'CONTACT' && !empty($arResult['CARD_INFO'])) {
    foreach ($arResult['CARD_INFO'] as $companyId => $company) {
        foreach ($company as $contactId => $contact) {
            if ($contact['CONTACT_ID'] == $callData['PLACEMENT_OPTIONS']->CRM_ENTITY_ID) {
                $arResult['ACTIVE_COMPANY'][$companyId] = true;
                $arResult['CARD_INFO'][$companyId][$contactId]['ACTIVE'] = true;
                break;
            }
        }
    }
}

// TODO Разработать компонент

/*$APPLICATION->IncludeComponent(
    'artw:crm.call.card',
    '',
    array(
            'PHONE_NUMBER' => $callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER
    )
);*/
?>
<section>
    <div class="row">
        <div class="col  my-2">
            <button class="ui-btn ui-btn-success" id="transfer" type="button">
                Перевести на другого оператора
            </button>
        </div>
    </div>
</section>
    <section class="container-fluid">
        <input type="hidden" name="phone" value="<?=$callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER?>">
        <script>document.addEventListener("DOMContentLoaded", function() {localStorage.setItem("call_id", "<?=$callData["PLACEMENT_OPTIONS"]->CALL_ID?>");});</script>
        <?php  if ($arResult['CARD_INFO']) {
            foreach ($arResult['CARD_INFO'] as $companyId => $company) {?>
                <div class="row">
                    <div class="col  my-2">
                        <div class="company_info<?=!empty($arResult['ACTIVE_COMPANY'][$companyId]) ? ' tel-contact-item-spoler-active--color-alt' : ''?>" data-companyid="<?=$companyId?>">
                            <h2 class="accordion-header"  id="head_companyid_<?=$companyId?>">
                                <button class="ui-btn ui-btn-icon-list level_1" type="button" data-bs-toggle="collapse" data-bs-target="#company_id_<?=$companyId?>" aria-expanded="false" aria-controls="company_id_<?=$companyId?>">
                                    <?=$arResult['COMPANY_INFO'][$companyId]['TITLE']?>
                                </button>
                            </h2>
                            <div id="company_id_<?=$companyId?>" class="collapse"  data-bs-parent="#head_companyid_<?=$companyId?>">
                                <div class="accordion-body">

                                        <? foreach($company as $contact ){?>
                                    <section class="container-fluid">
                                            <div class="row my-1">
                                                <div class="col">
                                                    <div class="contact_info<?=!empty($contact['ACTIVE']) ? ' tel-contact-item-spoler-active--color-alt' : ''?>" data-contactid="<?=$contact['CONTACT_ID']?>" data-companyid="<?=$companyId?>">
                                                        <h2 class="accordion-header" id="head_contactid_<?=$contact['CONTACT_ID']?>_<?=$companyId?>">
                                                            <button class="ui-btn ui-btn-icon-list level_2" type="button" data-bs-toggle="collapse" data-bs-target="#deal_contact_<?=$contact['CONTACT_ID']?>_<?=$companyId?>">
                                                                <?=$arResult['CONTACT_INFO'][$contact['CONTACT_ID']]["LAST_NAME"] . ' ' . $arResult['CONTACT_INFO'][$contact['CONTACT_ID']]["NAME"] . ' ' . $arResult['CONTACT_INFO'][$contact['CONTACT_ID']]["SECOND_NAME"] ?>
                                                            </button>
                                                        </h2>
                                                        <div id="deal_contact_<?=$contact['CONTACT_ID']?>_<?=$companyId?>" class="collapse"  data-bs-parent="#head_contactid_<?=$contact['CONTACT_ID']?>_<?=$companyId?>">

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                    </section>
                                        <?}?>
                                        <section>
                                        <div class="row my-1">
                                            <div class="col">
                                                <div class="contact_info_other">
                                                    <h2 class="accordion-header" id="head_other_contact_<?=$companyId?>">
                                                        <button class="ui-btn ui-btn-icon-list collapsed level_2" type="button" data-bs-target="#other_contact_company_<?=$companyId?>"  data-bs-toggle="collapse" aria-expanded="false" aria-controls="other_contact_company_<?=$companyId?>">
                                                            Связать с другим контактом
                                                        </button>
                                                    </h2>
                                                    <div id="other_contact_company_<?=$companyId?>" class=" collapse"  data-bs-parent="#head_other_contact_<?=$companyId?>">
                                                        <div class="accordion-body">
                                                            <section class="container-fluid">
                                                                <?php foreach($arResult["OTHER_COMPANY_CONTACTS"][$companyId] as $companyContact ){?>
                                                                    <div class="row my-1">
                                                                        <div class="col">
                                                                            <div class="contact_info" data-contactid="<?=$companyContact['CONTACT_ID']?>" data-companyid="<?=$companyId?>">

                                                                                <h2 class="accordion-header" id="head_contactid_<?=$companyContact['CONTACT_ID']?>_<?=$companyId?>">
                                                                                    <button class="crm-button level_3 ui-btn ui-btn-icon-list" type="button" data-bs-toggle="collapse" data-bs-target="#deal_contact_<?=$companyContact['CONTACT_ID']?>_<?=$companyId?>" aria-expanded="true" aria-controls="deal_contact_<?=$companyContact['CONTACT_ID']?>_<?=$companyId?>">
                                                                                        <?=$arResult['CONTACT_INFO'][$companyContact['CONTACT_ID']]["LAST_NAME"] . ' '
                                                                                        . $arResult['CONTACT_INFO'][$companyContact['CONTACT_ID']]["NAME"] . ' '
                                                                                        . $arResult['CONTACT_INFO'][$companyContact['CONTACT_ID']]["SECOND_NAME"]?>
                                                                                    </button>
                                                                                </h2>
                                                                                <div id="deal_contact_<?=$companyContact['CONTACT_ID']?>_<?=$companyId?>" class="collapse"  data-bs-parent="#head_contactid_<?=$companyContact['CONTACT_ID']?>_<?=$companyId?>">

                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?}?>
                                                            </section>
                                                            <section>
                                                                <div class="row my-1">
                                                                    <div class="col">
                                                                        <div class="user_info" data-userid="0">
                                                                            <h2 class="accordion-header" id="head_user_id_0">
                                                                                <button class="ui-btn ui-btn-icon-list add-contact-for-company" type="button" data-bs-toggle="collapse" data-bs-target="#user_id_0" aria-expanded="true" aria-controls="user_id_0">
                                                                                    Добавить контакт для номера <?=$callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER?>
                                                                                </button>
                                                                            </h2>
                                                                            <div id="user_id_0" class=" collapse" aria-labelledby="head_user_id_0" data-bs-parent="#head_user_id_0">
                                                                                <div class="accordion-body">
                                                                                    <section class="container-fluid">
                                                                                        <div id="createContact" class="create-contact" action="">
                                                                                            <input name="user_phone" type="hidden" value="<?=$callData["PLACEMENT_OPTIONS"]->PHONE_NUMBER?>" >
                                                                                            <input name="contact_id" type="hidden">
                                                                                            <input name="company_id" type="hidden" value="<?=$companyId?>">
                                                                                            <div class="row">
                                                                                                <div class="col">
                                                                                                    <label>Фамилия:</label>
                                                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                                                        <input name="name_last"  class="ui-ctl-element" autocomplete="off">
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                            <div class="row">
                                                                                                <div class="col">
                                                                                                    <label>Имя:</label>
                                                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                                                        <input name="name_first"  class="ui-ctl-element" autocomplete="off">
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                            <div class="row">
                                                                                                <div class="col">
                                                                                                    <label>Отчество:</label>
                                                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                                                        <input name="name_second"  class="ui-ctl-element" autocomplete="off">
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>

                                                                                        </div>
                                                                                        <div class="ui-ctl">
                                                                                            <button class="ui-btn ui-btn-success my-3 save_contact create_contact">Сохранить</button>
                                                                                        </div>
                                                                                        <div class="ui-ctl">
                                                                                            <button class="ui-btn ui-btn-disable my-3 create_deal" id="createdealbutton_company_<?=$companyId?>" data-createinfo="true">Создать обращение</button>
                                                                                        </div>
                                                                                    </section>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </section>

                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php }
        } ?>
    </section>

    <?php if ($arResult['CONTACT_WITHOUT_COMPANY']) { ?>
    <section class="container-fluid">
        <div class="row  my-2">
            <div class="col ">
                <div class="contact_without_company tel-contact-item-spoiler-active">
                    <h2 class="accordion-header" id="head_contactwithout">
                        <button class="crm-button  ui-btn ui-btn-icon-list collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contact_id_without" aria-expanded="false" aria-controls="contact_id_without">
                            Контакты без компании
                        </button>
                    </h2>
                    <div id="contact_id_without" class=" collapse"  data-bs-parent="#head_contactwithout">
                        <div class="accordion-body">
                            <section  class="container-fluid">
                                <? foreach ($arResult['CONTACT_WITHOUT_COMPANY'] as $item ) {?>
                                    <div class="row  my-1">
                                        <div class="col ">
                                            <div class="contact_info_without_company tel-contact-item-spoiler-active" data-itemid="<?=$item['ID']?>">

                                                <h2 class="accordion-header" id="head_contactid_<?=$item['ID']?>">

                                                    <button class="ui-btn ui-btn-icon-list" type="button" data-bs-toggle="collapse" data-bs-target="#contact_id_find_<?=$item['ID']?>" aria-expanded="false" aria-controls="collapse_<?=$item['ID']?>">
                                                        <?=$item["LAST_NAME"] . ' ' . $item["NAME"] . ' ' . $item["SECOND_NAME"]?>
                                                    </button>
                                                </h2>
                                                <div id="contact_id_find_<?=$item['ID']?>" class=" collapse"  data-bs-parent="#head_contactid_<?=$item['ID']?>">
                                                    <div class="accordion-body">
                                                        <section class="container-fluid">
                                                            <div class="row my-1">
                                                                <div class="col">
                                                                    <div class="contact_info_find" data-findcontactid="<?=$item['ID']?>">

                                                                        <h2 class="accordion-header" id="head_contactfind_<?=$item['ID']?>">
                                                                            <button class="crm-button bind-company ui-btn ui-btn-icon-list collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contact_id_<?=$item['ID']?>" aria-expanded="false" aria-controls="collapse_<?=$item['ID']?>">
                                                                                Привязать компанию по ИНН
                                                                            </button>
                                                                        </h2>
                                                                        <div id="contact_id_<?=$item['ID']?>" class=" collapse" aria-labelledby="head_contact_id_0" data-bs-parent="#head_contactfind_<?=$item['ID']?>">
                                                                            <div class="accordion-body">
                                                                                <section class="container-fluid">
                                                                                    <div class="row">
                                                                                        <div id="searchCompany_<?=$item['ID']?>">
                                                                                            <div class="row">
                                                                                                <div class="col">
                                                                                                    <label>ИНН:<span style="color: rgb(255,0,0);">*</span></label>
                                                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                                                        <input name="inn" class="ui-ctl-element" autocomplete="disabled">
                                                                                                        <input type="hidden" name="company_id">
                                                                                                    </div>
                                                                                                </div>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                    <div class="row">
                                                                                        <div class="col">
                                                                                            <span></span>
                                                                                            <div class="ui-ctl">
                                                                                                <button class="ui-btn ui-btn-disabled my-3 bind-contact-company">Привязать контакт к компании</button>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="col">
                                                                                            <span></span>
                                                                                            <div class="ui-ctl">
                                                                                                <span class="ui-btn ui-btn-disabled my-3 create_company">Создать компанию</span>
                                                                                            </div>
                                                                                        </div>
                                                                                        <div class="col">
                                                                                            <span></span>
                                                                                            <div class="ui-ctl">
                                                                                                <span class="ui-btn ui-btn-disabled my-3" data-bindcompany="true" id="createdealbutton_<?=$item['ID']?>">Создать обращение</span>
                                                                                            </div>
                                                                                        </div>
                                                                                    </div>
                                                                                </section>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </section>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?}?>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php } ?>

    <section class="container-fluid">
        <div class="row">
            <div class="col  my-2">
                <div class="new_phone">
                    <h2 class="accordion-header" id="new_phone">
                        <button class="ui-btn ui-btn-icon-list collapsed" type="button" data-new-phone="new_phone" data-bs-toggle="collapse" data-bs-target="#search_company" aria-expanded="" aria-controls="collapse">Новый телефон</button>
                    </h2>
                    <div id="search_company" class="collapse"  data-bs-parent="#new_phone">
                        <div class="accordion-body">
                            <section class="container-fluid">
                                <div class="row my-1">
                                    <div class="col">
                                        <h2 class="accordion-header" id="head_search_company">
                                            <button class="crm-button  ui-btn ui-btn-icon-list collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#company_id_0" aria-expanded="" aria-controls="collapse">
                                                Найти компанию по ИНН
                                            </button>
                                        </h2>
                                        <div id="company_id_0" class=" collapse" aria-labelledby="head_search_company" data-bs-parent="#head_search_company">
                                            <div class="accordion-body">
                                                <section class="container-fluid">
                                                    <div class="row">
                                                        <div id="searchCompany">
                                                            <div class="row">
                                                                <div class="col">
                                                                    <label>ИНН:</label>
                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                        <input name="inn" class="ui-ctl-element" autocomplete="off">
                                                                        <input type="hidden" name="company_id" data-newphone="Y">
                                                                    </div>
                                                                </div>
                                                                <div class="col">
                                                                    <span></span>
                                                                    <div class="ui-ctl create-element">
                                                                        <span class="ui-btn ui-btn-disabled my-3 create_company">Создать компанию</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="row">
                                                                <div class="col">
                                                                    <label>Контакт:</label>
                                                                    <div class="ui-ctl ui-ctl-textbox">
                                                                        <input name="contact" class="ui-ctl-element" autocomplete="off">
                                                                        <input type="hidden" name="contact_id">
                                                                    </div>
                                                                </div>
                                                                <div class="col">
                                                                    <div class="ui-ctl create-element">
                                                                        <span class="ui-btn ui-btn-disabled my-3 create_contact">Создать контакт</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </section>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

<?php require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_after.php");