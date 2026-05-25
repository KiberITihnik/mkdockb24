<?php
namespace SendMassengers;
define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
use SendMassengers\Massengers;

?>

<form id="sender_massangers" name="sender_massangers" action="#" method="post">
    <input type="hidden" name="number" value="<?=base64_encode(date('d.m.Y'))?>">
    <input type="hidden" name="phone" value="">
    <input type="hidden" name="idDeal" value="">
    <div class="form-group">
        <label>Выберите способ отправки:</label>

        <div class="radio_block_massanger">
            <input type="radio" id="sms" name="send_method" value="sms" checked>
            <label for="sms" style="display: inline; font-weight: normal;">SMS</label>
        </div>
        <div class="radio_block_massanger">
            <input type="radio" disabled id="vk" name="send_method" value="vk">
            <label for="vk" style="display: inline; font-weight: normal;">VK</label>
        </div>
        <div class="radio_block_massanger">

            <input type="radio" disabled id="telegram" name="send_method" value="telegram">
            <label for="telegram" style="display: inline; font-weight: normal;">Telegram</label>
        </div>
    </div>

    <div class="form-group">
        <p class="phoneSend"></p>
        <label for="theme_massangers">Тема:</label>
        <select id="theme_massangers" name="theme_massangers" style="width: 400px; padding: 8px; border-radius: 4px; border: 1px solid rgb(204, 204, 204); margin-bottom: 10px;" class="fields string ">
            <option value="" disabled selected> Выбрать тему </option>
            <?

            foreach (\SendMassengers\Massengers::ThemeList() as $rtheme){?>
                <option data-restext="<?=$rtheme['PREVIEW_TEXT']?>" value="<?=$rtheme['ID']?>"><?=$rtheme['NAME']?></option>

            <?}?>

        </select>
    </div>

    <div class="form-group">
        <label for="message">Текст сообщения:</label>
        <textarea id="message_massangers" name="message" class="fields string " placeholder="Введите ваш текст здесь..."></textarea>
    </div>

    <button type="submit" id="send_tomassenger" class="send_tomassenger" style="display: none">Отправить</button>
</form>

<script src="/local/js/GetMessengersModal.js"></script>
