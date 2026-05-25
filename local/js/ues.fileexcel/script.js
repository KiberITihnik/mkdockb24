let entityId = null;
let tableId = null;

// Получаем текущий URL
const currentUrl = window.location.href;

//Работа на странице Компании
if (currentUrl.includes('/crm/company/details/')) {
    console.log('Находимся на странице Компании.');

    const tabDealElement = document.getElementById('crm_scope_detail_custom_company_1_tab_deal');

    const regex = /\/crm\/company\/details\/(\d+)\//;
    const match = currentUrl.match(regex);

    const entityId = match ? match[1] : null;

    if (entityId) {
        console.log('entityId (из currentUrl):', entityId);
    } else {
        console.warn('Не удалось извлечь entityId на странице Компании.');
    }

    //проверка изменений в DOM и добавление или удаление кнопки
    const observer = new MutationObserver(mutations => {
        mutations.forEach(mutation => {
            if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                const targetElement = mutation.target;
                const isActive = targetElement.classList.contains('main-buttons-item-active');
                if (isActive) {
                    console.log('main-buttons-item-active найден');

                    renderButton();
                } else {
                    console.log('main-buttons-item-active не найден');

                    removeButton();
                }
            }
        });
    });

    if (tabDealElement) {
        console.log('Найден tabDealElement для наблюдения.');
        observer.observe(tabDealElement, {
            attributes: true // Наблюдать только за атрибутами
        });
    } else {
        console.warn('Не найден tabDealElement для наблюдения.');
    }

    /*let buttonElement = document.querySelector(
        'button.ui-btn.ui-btn-light-border.ui-btn-themes.ui-btn-icon-setting.crm-entity-actions-button-margin-left.ui-btn-themes'
    );*/
    let buttonElement = document.querySelector(
        '.ui-btn.ui-btn-light-border.ui-icon-set__scope.ui-btn-collapsed.--air.ui-btn-no-caps.--with-left-icon.ui-btn-icon-setting.--style-outline.ui-btn-sm'
    );

    if (buttonElement) {
        console.log(buttonElement);
        console.log('Найдена кнопка для добавления обработчика.');
    } else {
        console.warn('Кнопка для добавления обработчика не найдена.');
    }

    // Функция для добавления кнопки
    function renderButton() {
        if (!buttonElement) {
            return;
        }
        if (!buttonElement.hasAttribute('data-event-listener')) {
            buttonElement.addEventListener('click', handleButtonClick);
            buttonElement.setAttribute('data-event-listener', true);
            console.log('Обработчик клика добавлен к кнопке.');
        } else {
            console.log('Обработчик клика НЕ добавлен к кнопке.');

        }
    }

    // Функция для удаления кнопки
    function removeButton() {
        if (buttonElement && buttonElement.hasAttribute('data-event-listener')) {
            buttonElement.removeEventListener('click', handleButtonClick);
            buttonElement.removeAttribute('data-event-listener');
            console.log('Обработчик клика удален от кнопки.');
        }
    }

    // Обработчик события клика на кнопке меню панели инструментов
    function handleButtonClick() {
        const classEntityID =
            '#popup-window-content-menu-popup-toolbar_company_details_' +
            entityId +
            '_menu';
        let toolBarMenuList = document.querySelector(classEntityID);
        if (toolBarMenuList) {
            toolBarMenuList.style.display = 'block';
            let items = toolBarMenuList.querySelector('.menu-popup-items');

            exportExcelButton = createExportExcelButton('exportbtn');
            items.appendChild(exportExcelButton);

            exportExcelButton.addEventListener('click', function (event) {
                event.preventDefault();
                console.log(3);
                handleExport(entityId, 2);
            });
        } else {
            console.warn('Не найдено меню инструментов для компании:', classEntityID);
        }
    }

    // Функция для создания кнопки "Экспорт Excel"
    function createExportExcelButton() {
        let exportExcelButton = document.createElement('a');
        exportExcelButton.classList.add('menu-popup-item', 'menu-popup-item-none');
        exportExcelButton.setAttribute('href', '#');

        let exportExcelButtonIcon = document.createElement('span');
        exportExcelButtonIcon.classList.add('menu-popup-item-icon');
        exportExcelButton.appendChild(exportExcelButtonIcon);

        let exportExcelButtonText = document.createElement('span');
        exportExcelButtonText.classList.add('menu-popup-item-text');
        exportExcelButtonText.textContent = 'Экспорт Excel';
        exportExcelButton.appendChild(exportExcelButtonText);

        return exportExcelButton;
    }
}

//Работа на странице ЕЛС
if (currentUrl.includes('/crm/type/136/details/')) {
    console.log('Находимся на странице ЕЛС.');

    const regex = /\/crm\/type\/136\/details\/(\d+)/;
    const match = currentUrl.match(regex);
    const entityId = match ? match[1] : null;

    if (entityId) {
        console.log('entityId (из URL ЕЛС):', entityId);
    } else {
        console.warn('Не удалось извлечь entityId из URL на странице ЕЛС.');
    }

    const buttonElement = document.querySelector('.ui-btn.ui-btn-light-border.ui-icon-set__scope.ui-btn-collapsed.--air.ui-btn-no-caps.--with-left-icon.ui-btn-icon-setting.--style-outline.ui-btn-sm');
    if (buttonElement) {
        console.log('Найдена кнопка на странице ЕЛС.');
    } else {
        console.warn('Кнопка на странице ЕЛС не найдена.');
    }

    let isButtonAdded = false;

    function handleTabClick(tab) {
        const targetTab = document.getElementById('crm_scope_detail_c_dynamic_136_3__tab_relation_deal');
        if (tab === targetTab) {
            if (!isButtonAdded) {
                checkAndHideMenuItems();
                renderButton();
                isButtonAdded = true;
            }
        } else {
            removeButton();
            isButtonAdded = false;
        }
    }

    function renderButton() {
        buttonElement?.addEventListener('click', handleButtonClick);
        console.log('Обработчик клика добавлен к кнопке ЕЛС.');
    }

    function removeButton() {
        buttonElement?.removeEventListener('click', handleButtonClick);
        console.log('Обработчик клика удален от кнопки ЕЛС.');
    }

    function handleButtonClick(event) {
        event.preventDefault();

        const classPopupWindow = 'popup-window';
        const classMenuPopup = 'menu-popup';
        const popupWindow = document.querySelector(`.${classPopupWindow}`);

        if (popupWindow) {
            const menuPopup = popupWindow.querySelector(`.${classMenuPopup}`);

            if (menuPopup && !menuPopup.querySelector('#exportbtn')) {
                popupWindow.style.display = 'block';

                const exportExcelButton = createExportExcelButton('exportbtn');
                menuPopup.appendChild(exportExcelButton);

                exportExcelButton.addEventListener('click', function (event) {
                    event.preventDefault();
                    handleExport(entityId, 136);
                });
            } else if (!menuPopup) {
                console.warn('Меню_popup не найдено внутри popup-window.');
            }
        } else {
            console.warn('Popup окно не найдено при клике на кнопку ЕЛС.');
        }
    }

    function createExportExcelButton(buttonId) {
        const exportExcelButton = document.createElement('a');
        exportExcelButton.id = buttonId;
        exportExcelButton.classList.add('menu-popup-item', 'menu-popup-no-icon');
        exportExcelButton.setAttribute('href', '#');

        const exportExcelButtonIcon = document.createElement('span');
        exportExcelButtonIcon.classList.add('menu-popup-item-icon');
        exportExcelButton.appendChild(exportExcelButtonIcon);

        const exportExcelButtonText = document.createElement('span');
        exportExcelButtonText.classList.add('menu-popup-item-text');
        exportExcelButtonText.textContent = 'Экспорт Excel';
        exportExcelButton.appendChild(exportExcelButtonText);

        return exportExcelButton;
    }

    const tabRelationDeal = document.getElementById('crm_scope_detail_c_dynamic_136_3__tab_relation_deal');
    if (tabRelationDeal) {
        console.log('Найдена вкладка "relation_deal" для ЕЛС.');
        tabRelationDeal.addEventListener('click', () => handleTabClick(tabRelationDeal));
    } else {
        console.warn('Вкладка "relation_deal" для ЕЛС не найдена.');
    }

    // Автоматический клик на элемент после загрузки страницы
    window.addEventListener('DOMContentLoaded', () => {
        if (tabRelationDeal) {
            tabRelationDeal.click();
        }
    });
}

function checkAndHideMenuItems() {
    const menuItems = document.querySelectorAll('.menu-popup-items .menu-popup-item-text');

    if (menuItems.length > 0) {
        console.log('Найдены следующие пункты меню:', Array.from(menuItems).map(item => item.textContent));
    } else {
        console.warn('Пункты меню не найдены для проверки.');
    }

    let hasCopy = false;
    let hasDelete = false;

    menuItems.forEach(item => {
        if (item.textContent === 'Копировать') {
            hasCopy = true;
        }
        if (item.textContent === 'Удалить элемент') {
            hasDelete = true;
        }
    });

    if (!hasCopy && hasDelete) {
        // Нет "Копировать", но есть "Удалить", скрываем "Удалить"
        const deleteItem = document.querySelector('.menu-popup-items .menu-popup-item-text');
        if (deleteItem && deleteItem.parentNode) {
            deleteItem.parentNode.style.display = 'none';
            console.log('Пункт "Удалить элемент" был скрыт.');
        }
    }
}

// Функция для обработки процесса экспорта
function handleExport(entityId, tableId) {
    console.log('Запуск экспорта для entityId:', entityId, 'и tableId:', tableId);
    BX.ajax.runAction('ues:fileexcel.Controller.FilesExcelController.filesExcel', {
        data: {
            entityId: entityId,
            tableId: tableId
        }
    }).then((response) => {
        console.log("ПЕРФЕКТ", response.data);
        downloadExcel(response.data.src, response.data.filename);
    }, (badResponse) => {
        console.log("ОШИБКА", badResponse);
    });
}

// Функция для загрузки сгенерированного файла excel
const downloadExcel = async (url, filename) => {
    console.log('Начинаем загрузку файла:', filename, 'по ссылке:', url);
    try {
        const data = await fetch(url);
        if (!data.ok) {
            throw new Error(`Ошибка загрузки: ${data.status}`);
        }
        const blob = await data.blob();
        const objectUrl = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.setAttribute('href', objectUrl);
        link.setAttribute('download', filename);
        link.style.display = 'none';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        URL.revokeObjectURL(objectUrl);
        console.log('Файл успешно скачан:', filename);
    } catch (error) {
        console.error('Ошибка при скачивании файла:', error);
    }
};