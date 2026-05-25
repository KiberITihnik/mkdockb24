$(document).ready(function () {

    let handlerAttached = false;

    function attachHandler() {
        if (handlerAttached) return;

        $('.tasks-field-deadline').off('click').on('click', function () {
            let OLDdeadline = $(this).find('.tasks-field-deadline-text').text().trim();
            let IDtask = $(this).data('task-id');
            console.log('IDtask', IDtask);

            let DealID = $('.tasks-field-crm').data('task-crm-item-ids');
            console.log('DealID', DealID);

            BX.ajax.get(
                '/local/lib/services/task_kray_srok/sender.php?OLDdeadline=' + OLDdeadline + '&IDtask=' + IDtask + '&dealID=' + DealID,
                function (data) {
                    console.log('data', data);
                }
            );
        });

        handlerAttached = true;
        console.log('✅ Обработчик успешно привязан к .tasks-field-deadline');
    }

    // Функция для рекурсивной проверки с задержкой
    function waitForElement(selector, callback, timeout = 30000, interval = 300) {
        const startTime = Date.now();

        function check() {
            if ($(selector).length) {
                callback();
                return;
            }

            if (Date.now() - startTime >= timeout) {
                console.log(`⏰ Таймаут: элемент ${selector} не найден за ${timeout}мс`);
                return;
            }

            setTimeout(check, interval);
        }

        check();
    }

    // Используем ожидание элемента
    waitForElement('.tasks-field-deadline', attachHandler);

    // Дополнительно следим за динамическими изменениями
    const observer = new MutationObserver(function(mutations) {
        if (!handlerAttached) {
            mutations.forEach(function(mutation) {
                if (mutation.addedNodes.length) {
                    // Проверяем, появился ли нужный элемент
                    if ($('.tasks-field-deadline').length) {
                        attachHandler();
                    }
                }
            });
        }
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});