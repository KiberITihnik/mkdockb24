BX.ready(function() {
    const observer = new MutationObserver(function(mutations) {
        let taskToolbar = document.querySelector('.tasks-full-card-chips');
        if(taskToolbar) {
            // Проверяем, что кнопка еще не добавлена
            if(!document.querySelector('[data-task-chip-id="document"]')) {
                addTaskDocumentButton(taskToolbar);
                observer.disconnect(); // Отключаем наблюдение после добавления кнопки
            }
        }
    });

    
    // Начинаем наблюдение за изменениями в DOM
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
});

async function addTaskDocumentButton(toolbar) {
    // Создаем элемент кнопки в стиле чипа
    let toolbarChipElement = BX.create('div', {
        attrs: {
            'id': 'toolbar_task_details_document',
            'className': 'ui-chip --shadow-no-accent --l --compact',
            'tabindex': '0',
            'data-task-chip-id': 'document'
        },
        children: [
            BX.create('div', {
                attrs: {
                    'className': 'ui-chip-icon'
                },
                children: [
                    BX.create('div', {
                        attrs: {
                            'className': 'ui-icon-set --o-attach'
                        }
                    })
                ]
            }),
            BX.create('div', {
                attrs: {
                    'className': 'ui-chip-text'
                },
                text: 'Документ'
            })
        ]
    });

    let rawTemplates = await getTaskDocTemplates();

    if(!rawTemplates)
        return;

    let templates = [];

    rawTemplates.forEach((element) => {
        templates.push({
            id: element.ID,
            text: element.NAME,
            onclick: `generateDocument(${element.ID})`,
        })
    });

    BX.bind(toolbarChipElement, 'click', BX.proxy(function(e) {
        // Проверяем, что клик не на самом чипе, а на его внутренних элементах
        if (e.target !== toolbarChipElement && toolbarChipElement.contains(e.target)) {
            // Останавливаем всплытие, чтобы не вызвать лишний раз обработчик
            e.stopPropagation();
        }
        // Вызываем основную логику открытия меню
        handleOpenMenu.call(this);
    }, this));

    toolbarChipElement.addEventListener('click', function(e) {
        handleOpenMenu();
    });

    function handleOpenMenu() {
        const existingMenu = document.getElementById('toolbar_task_details_document_menu');
        if (existingMenu) {
            existingMenu.remove();
        }

        const menu = document.createElement('div');
        menu.id = 'toolbar_task_details_document_menu';
        menu.className = 'custom-document-toolbar-menu';

        templates.forEach(template => {
            const menuItem = document.createElement('div');
            menuItem.className = 'custom-menu-item';
            menuItem.textContent = template.text;
            menuItem.onclick = (e) => {
                e.stopPropagation();

                eval(template.onclick);

                menu.remove();
                document.removeEventListener('click', closeMenu);
            };

            menu.appendChild(menuItem);
        });

        document.body.appendChild(menu);

        const button = BX('toolbar_task_details_document');
        const buttonRect = button.getBoundingClientRect();
        const menuHeight = menu.offsetHeight;
        const menuWidth = menu.offsetWidth;

        const top = window.scrollY + buttonRect.top - menuHeight - 5;
        const left = window.scrollX + buttonRect.left;

        menu.style.position = 'absolute';
        menu.style.top = top + 'px';
        menu.style.left = left + 'px';
        menu.style.zIndex = '10000';

        const closeMenu = (e) => {
            if (!menu.contains(e.target) && e.target !== button) {
                menu.remove();
                document.removeEventListener('click', closeMenu);
            }
        };
        document.addEventListener('click', closeMenu);
    }

    (function injectCustomMenuStyles() {
        if (document.getElementById('custom-document-toolbar-styles')) return;

        const style = document.createElement('style');
        style.id = 'custom-document-toolbar-styles';
        style.textContent = `
        .custom-document-toolbar-menu {
            background: #fff;
            border: 1px solid #d4d4d4;
            border-radius: 4px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            min-width: 180px;
            max-width: 600px;
            overflow: hidden;
        }
        .custom-menu-item {
            padding: 8px 16px;
            cursor: pointer;
            font-size: 14px;
            color: #333;
            white-space: nowrap;
            text-overflow: ellipsis;
            overflow: hidden;
        }
        .custom-menu-item:hover {
            background-color: #f0f0f0;
        }
    `;
        document.head.appendChild(style);
    })();
    
    toolbar.appendChild(toolbarChipElement);

    let selectUsersButton = document.querySelector(".select-user-button");

    if (selectUsersButton) {
        let dialog = new BX.UI.EntitySelector.Dialog({
            targetNode: selectUsersButton,
            enableSearch: true,
            context: 'MY_MODULE_CONTEXT',
            entities: [
                {
                    id: 'user', // пользователи
                    dynamicLoad: true,
                    dynamicSearch: true
                },
                {
                    id: 'department', // структура компании: выбор только пользователей
                },
            ],
        });

        BX.bind(selectUsersButton, 'click', () => {
            dialog.show();
        })
    }
}

function getTaskDocTemplates() {
    return BX.ajax.runAction('chelbit:taskdoctemplates.templates.get', {

    }).then(function(response) {
        return response.data;
    }, function(badResponse) {
        console.log(badResponse);
    });
}

async function generateDocument(templateId) {
    if(!templateId || typeof templateId !== 'number')
        return;

    let taskId = window.location.pathname.match(/tasks\/task\/view\/(\d+)\//);
    if(taskId && (taskId = parseInt(taskId[1])) && taskId > 0) {
        console.log(taskId);
    }

    let generated = await BX.ajax.runAction('chelbit:taskdoctemplates.documentgenerator.generate', {
        data: {
            templateId: templateId,
            taskId: taskId,
        }
    }).then(function(response) {
        console.log(response);
        let params = response?.data?.ADDITIONAL_PARAMS ?? false;
        if(params?.NEW_TASK_ID && params?.TASK_USER_ID) {
            window.location.href = `/company/personal/user/${params?.TASK_USER_ID}/tasks/task/view/${params.NEW_TASK_ID}/`;
        }
        return response.data;
    }, function(badResponse) {
        console.log(badResponse);
        BX.UI.Notification.Center.notify({
            content: "Не удалось сгенерировать документ",
            position: "top-right",
        });
    });

    if(generated) {
        BX.UI.Notification.Center.notify({
            content: "Документ успешно сгенерирован, создана подзадача на подписание документа",
            position: "top-right",
        });

        // перезагружаем фрейм задачи
        let taskIframe = document.querySelector('iframe:has(#tasks-iframe-popup-scope)');
        if(taskIframe) {
            taskIframe.contentWindow.location.reload();
            taskIframe.focus();
        }
    }
}
