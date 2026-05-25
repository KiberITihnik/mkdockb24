/**
 * zni ЗНИ 3520025
 **
 **
 * 1.0.0
 *
 */

$(document).ready(function () {
    var urlDetail = document.location.href.split('/crm/deal/details/');
    let IdDeal =  parseInt(urlDetail[1]);
    if(IdDeal){

        (function(){
            localStorage.removeItem('phoneSend')
            localStorage.removeItem('idDeal')
            setTimeout( function () {

                    UiMessenger(IdDeal)
            } , 3000);

        })(jQuery);

    }

});

function SenderMessenger(param) {

    $.post('/local/lib/services/masengers/requester.php', param, function(data) {

        // Очищаем наши данные, так как отправка прошла успешно
        localStorage.removeItem('idDeal');
        localStorage.removeItem('phoneSend');

        // Закрываем окно (через эмуляцию клика по кнопке "Закрыть")
        const cancelBtn = document.querySelector('.webform-button-link-cancel');
        if (cancelBtn) cancelBtn.click();
        // Перезагружаем страницу
        window.location.reload(true);
    }).fail(function(xhr) {
        console.error("Ошибка при отправке СМС:", xhr.statusText);
        alert("Ошибка при отправке. Проверьте консоль.");
    });
}

function UiMessenger(IdDeal) {


    let btnContextMessenger = '<div class="main-buttons-item" id="crm_scope_timeline_c_deal__messengers" data-disabled="false" data-class="" data-id="messengers" data-item="" data-top-menu-id="crm_scope_timeline_c_deal_messenger" title="Месенджеры" draggable="true" tabindex="-1" data-link="">' +
        '<span class="main-buttons-item-link"><span class="main-buttons-item-icon"></span>' +
        '<span class="main-buttons-item-text"><span class="main-buttons-item-drag-button" data-slider-ignore-autobinding="true"></span>' +
        '<span class="main-buttons-item-text-title"><span class="main-buttons-item-text-box">Месенджеры<span class="main-buttons-item-menu-arrow"></span>' +
        '</span></span>' +
        '<span class="main-buttons-item-edit-button" data-slider-ignore-autobinding="true"></span>' +
        '<span class="main-buttons-item-text-marker"></span></span>' +
        '<span class="main-buttons-item-counter"></span></span>' +
        '</div>';
    let modal = '<div id="modal_masenger_'+IdDeal+'_window" class="modal_masenger_window"> </div>';
    $('#crm_scope_timeline_c_deal__email').after(btnContextMessenger)




    var addAnswer = new BX.PopupWindow("modal_masenger_window", null, {
        content: BX("modal_masenger_window"),
        closeIcon: {right: "20px", top: "10px"},
        titleBar: {content: BX.create("span", {html: '<b>Отправить письмо через Мессенджер </b>', 'props': {'className': 'access-title-bar'}})},
        zIndex: 0,
        offsetLeft: 0,
        offsetTop: 0,
        draggable: {restrict: false},
        buttons: [
            new BX.PopupWindowButton({
                text: "Отправить",
                className: "popup-window-button-accept",
                events: {
                    click: function() {
                        // 1. Находим форму
                        const form = document.getElementById('sender_massangers');
                        if (form) {
                            const formData = new FormData(form);
                            console.log("Находим форму ", form);
                            // ДОБАВЛЯЕМ СЕССИЮ (Без неё PHP не пропустит запрос)
                            formData.append('sessid', BX.bitrix_sessid());

                            // Превращаем в строку для $.post
                            const param = new URLSearchParams(formData).toString();

                            console.log("Отправляем с sessid:", param); // Проверьте в консоли, появится ли sessid=...
                            SenderMessenger(param);
                        } else {
                            console.error("Форма sender_massangers не найдена!");
                        }
                    }
                }
            }),
            new BX.PopupWindowButton({
                text: "Закрыть",
                className: "webform-button-link-cancel",
                events: {
                    click: function () {
                        this.popupWindow.close();
                    }
                }
            })
        ]
    });

        //$('#deal_'+IdDeal+'_details_timeline_editor').append()
    $('#crm_scope_timeline_c_deal__messengers').on('click', function (e) {
        console.log('click') //document.location.search
        localStorage.removeItem('phoneSend')
        BX.ajax.insertToNode('/local/lib/services/masengers/sender.php', BX("popup-window-content-modal_masenger_window")); // функция ajax-загрузки контента из урла в #div
        addAnswer.show(); // появление окна

        localStorage.setItem('idDeal', IdDeal);

        const text = $('div[data-cid="COMMENTS"] p').text();
        $('.popup-window-button-accept').hide();
        console.log(text);


    })

}

function replaceBrToNewLine(text) {
    // Регулярное выражение для поиска <br>, <br/>, <BR> с любым регистром и возможными пробелами
    if (typeof text !== 'string') return text;
    const brRegex = /<br\s*\/?>/gi;
    return text.replace(brRegex, '\n');
}

/**
 * phone searh
 * @returns {any[]}
 */
function extractPhones() {
    const phones = new Set();

    // 1. Поиск в элементах с классом crm-entity-widget-client-contact-phone
    document.querySelectorAll('.crm-entity-widget-client-contact-phone').forEach(el => {
        const text = cleanPhoneNumber(el.textContent);
        if (text) phones.add(text);
    });

    // 2. Поиск в элементах с data-cid="COMMENTS"
    document.querySelectorAll('[data-cid="COMMENTS"]').forEach(el => {
        // Ищем любые последовательности, похожие на телефоны
        const phoneMatches = el.textContent.match(/[+\d][\d\s().-]{6,}\d/g) || [];
        phoneMatches.forEach(match => {
            const cleaned = cleanPhoneNumber(match);
            if (cleaned) phones.add(cleaned);
        });
    });

    // 3. Поиск в элементах с data-cid="UF_CRM_1616509023760"
    document.querySelectorAll('[data-cid="UF_CRM_1616509023760"]').forEach(el => {
        const text = cleanPhoneNumber(el.textContent);
        if (text) phones.add(text);
    });
    //UF_CRM_1615535331993
    document.querySelectorAll('[data-cid="UF_CRM_1615535331993"]').forEach(el => {
        const phoneMatch = el.textContent.match(/(?:\+7|8)[\s\-]?[0-9]{3}[\s\-]?[0-9]{3}[\s\-]?[0-9]{2}[\s\-]?[0-9]{2}/);
        if (phoneMatch) {
            const cleanPhone = cleanPhoneNumber(phoneMatch[0]);
            console.log(cleanPhone);
            if (cleanPhone) phones.add(cleanPhone);
        }
    });

    return Array.from(phones).filter(phone => phone);
}

function cleanPhoneNumber(phone) {
    if (!phone) return '';

    // Удаляем все слова (кириллица и латиница)
    let cleaned = phone.replace(/[а-яА-Яa-zA-Z]+/g, '')
        // Удаляем все символы, кроме цифр и плюса
        .replace(/[^\d+]/g, '')
        // Удаляем все плюсы, кроме первого
        .replace(/^\+/, '00')
        .replace(/\+/g, '')
        .replace(/^00/, '+');

    // Заменяем первую 8 на +7 (для российских номеров)
    if (/^8\d{10}$/.test(cleaned)) {
        cleaned = '+7' + cleaned.substring(1);
    }
    // Добавляем +7 для 10-значных номеров
    else if (/^\d{10}$/.test(cleaned)) {
        cleaned = '+7' + cleaned;
    }
    // Добавляем + для номеров, начинающихся с 7
    else if (/^7\d{10}$/.test(cleaned)) {
        cleaned = '+' + cleaned;
    }
    // Заменяем +8 на +7
    else if (/^\+8/.test(cleaned)) {
        cleaned = '+7' + cleaned.substring(2);
    }

    // Проверяем валидность номера (минимум 11 цифр с кодом страны)
    if (!/^\+\d{10,}$/.test(cleaned)) {
        return '';
    }

    return cleaned;
}

function createPhoneDropdown(phones) {
    if (phones.length === 0) {
        console.log('Телефоны не найдены');

        $('.phoneSend').html('<b style="color: #FF0000">Телефоны не найдены</b>')
        $('.popup-window-button-accept').remove()
        return;
    }

    const phoneSendContainer = document.querySelector('.phoneSend');
    if (!phoneSendContainer) {
        console.error('Элемент с классом phoneSend не найден');
        return;
    }

    phoneSendContainer.innerHTML = '';

    const select = document.createElement('select');
    select.style.width = '100%';
    select.style.padding = '8px';
    select.style.borderRadius = '4px';
    select.style.border = '1px solid #ccc';
    select.style.marginBottom = '10px';

    // Добавляем пустую опцию по умолчанию
    const defaultOption = document.createElement('option');
    defaultOption.value = '';
    defaultOption.textContent = 'Выберите телефон';
    defaultOption.selected = true;
    defaultOption.disabled = true;
    select.appendChild(defaultOption);

    // Сортируем телефоны для удобства
    const sortedPhones = phones.sort();

    // Добавляем телефоны в список
    sortedPhones.forEach(phone => {
        const option = document.createElement('option');
        option.value = phone;
        option.textContent = formatPhoneForDisplay(phone);
        select.appendChild(option);
    });

    // Обработчик выбора телефона
    select.addEventListener('change', function() {
        const phoneInput = document.querySelector('input[name="phone"]');
        const themeSelected = $('#theme_massangers option:selected').data('restext');

        console.log(this.value)
        console.log(themeSelected)
        phoneInput.value = this.value;
        localStorage.setItem('phoneSend', this.value);
        if (this.value) {
            if (phoneInput && themeSelected !== undefined) {

                $('.popup-window-button-accept').show();
                //$('.phoneSend').append("<div><br/>Номер телефона для отправки СМС:"+ this.value+"</div>");
                // Триггерим события для обработчиков
                phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
                phoneInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }else {
            phoneInput.value = '';
            $('.popup-window-button-accept').hide();
        }
    });

    $('#theme_massangers').on('change', function () {
        const phoneInput2 = document.querySelector('input[name="phone"]');
        const themeSelected2 = $('#theme_massangers option:selected').data('restext');
        console.log(phoneInput2.value.length)
        localStorage.setItem('phoneSend', phoneInput2.value);
        if (phoneInput2.value.length >0 && themeSelected2 !== undefined) {

            console.log(phoneInput2.value)
            $('.popup-window-button-accept').show();
        }else {
            phoneInput2.value = '';
            $('.popup-window-button-accept').hide();
        }
    })

    phoneSendContainer.appendChild(select);
}

// Красивое форматирование для отображения
function formatPhoneForDisplay(phone) {
    if (!phone) return '';

    // Форматируем российские номера: +79123456789 → +7 (912) 345-67-89
    if (/^\+7\d{10}$/.test(phone)) {
        return phone.replace(/^(\+7)(\d{3})(\d{3})(\d{2})(\d{2})$/, '$1 ($2) $3-$4-$5');
    }

    return phone;
}

// Запуск скрипта
function runPhoneSearch() {
    const phones = extractPhones();
    createPhoneDropdown(phones);
}