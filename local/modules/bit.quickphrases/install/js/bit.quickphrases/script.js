(function() {
    // Эта функция запустится сразу, как только файл подгрузится в слайдер
    const initInsideSlider = () => {
        // Проверяем, в слайдере мы или нет
        const currentDoc = document;

        console.log('Скрипт модуля загружен внутри документа');

        // Запускаем наш MutationObserver, который мы писали ранее
        const observer = new MutationObserver(() => {
            // Переиспользуем вашу логику поиска элементов и вставки кнопки
            injectQuickPhrases(currentDoc);
        });

        observer.observe(currentDoc.body, {
            childList: true,
            subtree: true
        });

        // Пробуем вставить сразу, если DOM уже готов
        injectQuickPhrases(currentDoc);
    };

    // Запуск
    if (document.readyState === 'complete') {
        initInsideSlider();
    } else {
        window.addEventListener('load', initInsideSlider);
    }
})();
const injectQuickPhrases = (targetDocument) => {

    const commentActionBlock  = targetDocument.querySelector('.bx-im-textarea__bottom');
    const quickPhrasesBlock = targetDocument.querySelector('#bit-quick-phrases-btn');
    if (commentActionBlock && !quickPhrasesBlock) {
        const existingIconDiv = commentActionBlock.querySelector('.ui-icon-set.--o-window-flag');

        const button = document.querySelector('.ui-btn .ui-btn-xs .ui-btn-light-border .bit');
        const dialog = new BX.UI.EntitySelector.Dialog({
            id: 'quickphrases',
            targetNode: button,
            context: 'QUICKPHRASES_CONTEXT',
            width: 400,
            dropdownMode: true,
            showAvatars: false,
            compactView: true,
            multiple: false,
            enableSearch: true,
            events: {
                'Item:onSelect': (event) => {
                    const commentArea = document.querySelector(".bx-im-content-chat__textarea_container");

                    if (commentArea) {
                        const newCommentText = event.getData().item.customData.get('text');
                        const insertTextToBitrix = (text) => {
                            const textarea = document.querySelector('.bx-im-textarea__element');
                            if (textarea) {
                                textarea.value = text;
                                textarea.dispatchEvent(new Event('input', { bubbles: true }));
                                textarea.focus();
                                // Коррекция высоты для Bitrix
                                textarea.style.height = 'auto';
                                textarea.style.height = `${textarea.scrollHeight}px`;
                            } else {
                                console.warn('Не найден textarea для вставки текста');
                            }
                        };
                        insertTextToBitrix(newCommentText);
                    } else {
                        console.error('Не найдена область комментария (.bx-im-content-chat__textarea_container)');
                    }

                    // Гарантированное закрытие диалога ПОСЛЕ обработки выбора
                    dialog.deselectAll(); // Снимаем выделение (опционально, но рекомендуется)
                    dialog.hide();     // Критически важный вызов для скрытия
                },
                'onFirstShow': (event) => { console.log('onFirstShow');
                    BX.ajax.runAction('bit:quickphrases.quickphrasescontroller.loadDialogData', {
                    }).then((response) => {
                        console.log(response);
                        response.data.tabs.forEach((tab) => {
                            dialog.addTab(tab);
                        });

                        let tabsAmount = dialog.getTabs().length;
                        (tabsAmount < 6) ? dialog.setHeight(300) : dialog.setHeight(40 * tabsAmount);

                        dialog.selectFirstTab();

                        response.data.items.forEach((item) => {
                            dialog.addItem(item);
                        });

                    }, (badResponse) => {
                        console.error(badResponse);
                    });
                }
            },
        });

        let quickPhrasesButton = targetDocument.createElement('div');
        quickPhrasesButton.classList.add('ui-btn', 'ui-btn-xs', '--bit');
        quickPhrasesButton.id = 'bit-quick-phrases-btn';
        quickPhrasesButton.innerText = 'Добавить быстрый ответ';
        quickPhrasesButton.addEventListener('click', () => {
            dialog.show();
        });

        dialog.setTargetNode(quickPhrasesButton);
        const commentSmileBlock = commentActionBlock.querySelector('.bx-im-textarea__icon-container');
        commentSmileBlock.before(quickPhrasesButton);
        // Если нужно остановить слежку после нахождения:
        // obs.disconnect();

        /*if (!existingIconDiv) {
            const iconDiv = targetDocument.createElement('div');
            iconDiv.className = 'ui-icon-set --o-window-flag';
            iconDiv.style.cssText = ''; // можно задать стили, если нужно

            commentActionBlock.appendChild(iconDiv);
        } else {
            console.log('Элемент .ui-icon-set --o-window-flag уже существует');
        }*/

        if (!existingIconDiv) {
            addIconResultTask(targetDocument, commentActionBlock);
        } else {
            console.log('Элемент .ui-icon-set --o-window-flag уже существует');
        }
    }

};

function addIconResultTask (targetDocument, commentActionBlock) {
    const taskId = getTaskIdFromUrl();
    console.log('ID задачи:', taskId);

    const iconDiv = targetDocument.createElement('div');
    iconDiv.className = 'ui-icon-set --o-window-flag';

    commentActionBlock.appendChild(iconDiv);

    iconDiv.addEventListener('click', function() {
        console.log("iconDiv клик сделан")
        const sendButton = iconDiv.querySelector('.bx-im-elements-send-button.--tasksTask:not(.--disabled)') ||
            document.querySelector('.bx-im-elements-send-button.--tasksTask:not(.--disabled)') ||
            document.querySelector('[class*="bx-im-elements-send-button"][class*="--tasksTask"]:not([class*="--disabled"])');

        if (!sendButton) {
            console.log("Кнопка отправки недоступна или отключена");
            return
        }
        console.log("sendButton", sendButton);
        sendButton.click();

        setTimeout(() => {
            BX.ajax.runAction('bit:quickphrases.quickphrasescontroller.resultMessageTaskData', {
                data: {
                    taskId: taskId,
                }
            }).then((response) => {
                console.log('resultMessageTaskData response:', response);
            }, (badResponse) => {
                console.error('Ошибка при вызове resultMessageTaskData:', badResponse);
            });
        }, 1500);

        console.log("sendButton клик сделан");
    });
}

// Функция для запуска обсервера внутри конкретного документа
const startObserving = (targetDoc) => {
    const observer = new MutationObserver(() => injectQuickPhrases(targetDoc));
    observer.observe(targetDoc.body, { childList: true, subtree: true });
    injectQuickPhrases(targetDoc);
};

// 1. Слушаем открытие слайдера
BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
    const slider = event.getSlider();
    // Проверяем, что это карточка задачи
    if (slider.getUrl().includes('tasks.task.view')) {
        const iframeDoc = slider.getFrameDocument(); // Достаем документ внутри слайдера
        if (iframeDoc) {
            startObserving(iframeDoc);
        }
    }
});

function getTaskIdFromUrl(url = window.location.href) {
    const match = url.match(/\/tasks\/task\/view\/(\d+)/);
    return match ? parseInt(match[1], 10) : null;
}

// 2. На случай, если страница загрузилась сразу с открытой задачей (не слайдер)
BX.ready(function() {
    if (!window.location.pathname.includes('slider')) {
        startObserving(document);
    }
});
