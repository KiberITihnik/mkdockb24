BX.ready(function(){
    let contactDetailsRequestSent = false;
    BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
        // Получаем текущий URL
        const currentUrl = window.location.href;

        /**
         * Функция отправки AJAX-запроса на сервер.
         *
         * @param {number} entityId - Идентификатор сущности.
         * @param {number} typeId - Тип сущности (4 - Объект, 2 - Обращение, 5 - Задача).
         */
        function sendAjaxRequest(entityId, typeId) {
            BX.ajax({
                url: '/local/lib/ajax/chipController.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    entityId: entityId,
                    typeId: typeId,
                },
                onsuccess: function (data) {
                    try {
                        if (data.success) {
                            console.log(data.message);
                            console.log('ЧИБ, получен Номер лицевого счёта :', data.valueLS);
                        } else {
                            console.error('Ошибка обработки AJAX-запроса');
                        }
                    } catch (error) {
                        console.error('Ошибка при парсинге JSON:', error);
                    }
                },
                onfailure: function (error) {
                    console.error('Ошибка AJAX-запроса:', error);
                }
            });
        }

        /**
         * Извлекает идентификатор сущности из текущего URL.
         *
         * @param {string} currentUrl - Текущий URL страницы.
         * @returns {?number} Идентификатор сущности или null, если не удалось извлечь.
         */
        function extractIdFromUrl(currentUrl) {
            const regex = /\/details\/(\d+)(?:\/|$)/;
            const companyPersonalUserRegex = /\/tasks\/task\/view\/(\d+)(?:\/|$)/;
            // Проверка страницы Объекта, Контакта, Обращения или Задачи
            if (currentUrl.includes('/crm/company/details/') ||
                currentUrl.includes('/crm/deal/details/')) {
                const match = currentUrl.match(regex);
                return match ? parseInt(match[1], 10) : null;
            }
            if (currentUrl.includes('/company/personal/user/')) {
                const match = currentUrl.match(companyPersonalUserRegex);
                return match ? parseInt(match[1], 10) : null;
            }
            return null;
        }

        // Работа на странице Объекта, Обращения или Задачи
        const entityId = extractIdFromUrl(currentUrl);

        if (currentUrl.includes('/crm/company/details/') && currentUrl.includes('IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER') &&  !currentUrl.includes('/crm/company/details/0/') && entityId !== null) {
            const typeId = 4;
            sendAjaxRequest(entityId, typeId);

        } else if (currentUrl.includes('/crm/deal/details/') && !currentUrl.includes('IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER') && !currentUrl.includes('/crm/deal/details/0/?category_id=1') && entityId !== null) {
            const typeId = 2;
            sendAjaxRequest(entityId, typeId);

        } else if (currentUrl.includes('/company/personal/user/') && currentUrl.includes('IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER') && !currentUrl.includes('/company/personal/user/3985/tasks/task/edit/0/?SCOPE=tasks_grid') && entityId !== null) {
            const typeId = 5;
            sendAjaxRequest(entityId, typeId);
        }
    });
});