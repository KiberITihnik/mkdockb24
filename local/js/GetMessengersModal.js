(function() {
    'use strict';

    // 1. Проверка URL: запускаем только в сделках CRM
    if (!window.location.pathname.includes('/crm/deal/details/')) {
        return;
    }

    const initAll = () => {
        initLegacyLogic();
        initCharCounter();
    };

    // --- ЛОГИКА ИЗ ПЕРВОЙ ЧАСТИ (ЗАМЕНА JQUERY) ---
    function initLegacyLogic() {
        // Аналог runPhoneSearch() - вызываем если функция определена
        if (typeof runPhoneSearch === 'function') runPhoneSearch();

        // Селектор темы (change)
        const themeSelect = document.getElementById('theme_massangers');
        if (themeSelect) {
            themeSelect.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                let restext = selectedOption.getAttribute('data-restext') || '';

                // Заменяем <br> на новую строку (аналог вашей функции)
                restext = restext.replace(/<br\s*\/?>/gi, '\n');

                const messageInput = document.getElementById('message_massangers');
                if (messageInput) {
                    messageInput.value = restext;
                    // Триггерим событие input, чтобы счетчик символов обновился
                    messageInput.dispatchEvent(new Event('input'));
                }
            });
        }

        // Работа с localStorage и полями
        const idDealInput = document.querySelector('input[name="idDeal"]');
        if (idDealInput) idDealInput.value = localStorage.getItem('idDeal') || '';

        const phone = localStorage.getItem('phoneSend');
        const phoneInput = document.querySelector('input[name="phone"]');
        const acceptBtn = document.querySelector('.popup-window-button-accept');

        if (phone && phoneInput) {
            phoneInput.value = phone;
        } else if (acceptBtn) {
            acceptBtn.style.display = 'none';
        }

        // Клик по "Отправить" (валидация)
        if (acceptBtn) {
            // Удаляем старые слушатели (аналог .off()) и ставим новый
            acceptBtn.onclick = function() {
                const message = document.getElementById('message_massangers');
                if (message && message.value.length > 10) {
                    const sendBtn = document.querySelector('.send_tomassenger');
                    if (sendBtn) sendBtn.click();
                } else {
                    const content = document.querySelector('.popup-window-content');
                    if (content) {
                        const error = document.createElement('div');
                        error.innerHTML = '<span style="color:red">Не заполнено поле комментария (минимум 10 симв.)</span>';
                        content.appendChild(error);
                    }
                }
            };
        }

        // Отправка формы (AJAX)
        const sendBtn = document.querySelector('.send_tomassenger');
        if (sendBtn) {
            sendBtn.onclick = function(e) {
                e.preventDefault();
                const form = document.getElementById('sender_massangers');
                const messageInput = document.getElementById('message_massangers');

                // Валидация перед отправкой
                if (messageInput && messageInput.value.length >= 10) {
                    if (form && typeof SenderMessenger === 'function') {
                        const formData = new URLSearchParams(new FormData(form)).toString();

                        // Вызываем функцию отправки
                        SenderMessenger(formData);

                        // ОЧИСТКА: Удаляем данные из памяти браузера после запуска отправки
                        localStorage.removeItem('idDeal');
                        localStorage.removeItem('phoneSend');

                        console.log('Данные сделки очищены из localStorage');
                    }
                }
            };
        }
    }

    // --- ЛОГИКА СЧЕТЧИКА СИМВОЛОВ ---
    function initCharCounter() {
        const textarea = document.getElementById('message_massangers');
        if (!textarea) return;

        if (textarea.parentNode.querySelector('.char-counter')) return;

        const counter = document.createElement('div');
        counter.className = 'char-counter';
        counter.style.cssText = 'margin-top:5px;font-size:14px;color:#666;';
        textarea.after(counter);

        const mainButton = document.getElementById('send_tomassenger');
        const popupButton = document.querySelector('.popup-window-button-accept');

        const update = () => {
            const len = textarea.value.length;
            const maxLength = 470;
            counter.textContent = `${len}/${maxLength}`;

            if (len > maxLength) {
                counter.style.color = 'red';
                counter.style.fontWeight = 'bold';
                if (mainButton) { mainButton.disabled = true; mainButton.style.opacity = '0.5'; }
                if (popupButton) popupButton.style.visibility = 'hidden';
            } else {
                counter.style.color = len > 400 ? 'orange' : '#666';
                counter.style.fontWeight = len > 400 ? 'bold' : 'normal';
                if (mainButton) { mainButton.disabled = false; mainButton.style.opacity = '1'; }
                if (popupButton) popupButton.style.visibility = 'visible';

                if (len > 400) {
                    counter.innerHTML += ` <span style="font-size:12px">(осталось ${maxLength - len})</span>`;
                }
            }
        };

        ['input', 'change', 'paste', 'keyup'].forEach(ev => textarea.addEventListener(ev, update));
        update();
    }

    // Запуск (с учетом SidePanel Битрикса)
    if (document.readyState === 'complete') {
        initAll();
    } else {
        window.addEventListener('load', initAll);
    }

    // Если работаете в Битрикс24, добавим слушатель на открытие слайдера
    if (typeof BX !== 'undefined' && BX.addCustomEvent) {
        BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
            if (event.getSlider().getUrl().includes('/crm/deal/details/')) {
                // Ждем отрисовки контента внутри фрейма
                setTimeout(() => initAll(), 500);
            }
        });
    }

})();
