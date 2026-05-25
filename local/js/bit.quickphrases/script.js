const getTaskIdFromUrl = (doc = window) => {
    const match = doc.location.href.match(/\/task\/view\/(\d+)/);
    return match ? match[1] : null;
};

const getTaskIdFromDom = (doc) => {
    const taskCard = doc.querySelector('.tasks-full-card');
    if (taskCard && taskCard.dataset.taskId) return taskCard.dataset.taskId;
    return null;
};

const getCurrentTaskId = (doc) => {
    let id = getTaskIdFromUrl(doc);
    if (!id) id = getTaskIdFromDom(doc);
    return id;
};

const injectQuickPhrases = (targetDocument) => {
    const taskId = getCurrentTaskId(targetDocument);
    if (!taskId) {
        console.warn('Task ID не найден, иконка результата не будет работать');
        return;
    }

    const commentActionBlock = targetDocument.querySelector('.bx-im-textarea__bottom');
    const quickPhrasesBlock = targetDocument.querySelector('#bit-quick-phrases-btn');

    if (commentActionBlock && !quickPhrasesBlock) {
        const existingIconDiv = commentActionBlock.querySelector('.ui-icon-set.--o-window-flag');

        const button = targetDocument.querySelector('.ui-btn .ui-btn-xs .ui-btn-light-border .bit');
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
                    const commentArea = targetDocument.querySelector(".bx-im-content-chat__textarea_container");
                    if (commentArea) {
                        const newCommentText = event.getData().item.customData.get('text');
                        const insertTextToBitrix = (text) => {
                            const textarea = targetDocument.querySelector('.bx-im-textarea__element');
                            if (textarea) {
                                textarea.value = text;
                                textarea.dispatchEvent(new Event('input', {bubbles: true}));
                                textarea.focus();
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
                    dialog.deselectAll();
                    dialog.hide();
                },
                'onFirstShow': (event) => {
                    BX.ajax.runAction('bit:quickphrases.quickphrasescontroller.loadDialogData', {})
                        .then((response) => {
                            response.data.tabs.forEach((tab) => dialog.addTab(tab));
                            let tabsAmount = dialog.getTabs().length;
                            tabsAmount < 6 ? dialog.setHeight(300) : dialog.setHeight(40 * tabsAmount);
                            dialog.selectFirstTab();
                            response.data.items.forEach((item) => dialog.addItem(item));
                        })
                        .catch((error) => console.error(error));
                }
            },
        });

        let quickPhrasesButton = targetDocument.createElement('div');
        quickPhrasesButton.classList.add('ui-btn', 'ui-btn-xs', '--bit');
        quickPhrasesButton.id = 'bit-quick-phrases-btn';
        quickPhrasesButton.innerText = 'Добавить быстрый ответ';
        quickPhrasesButton.addEventListener('click', () => dialog.show());
        dialog.setTargetNode(quickPhrasesButton);

        const commentSmileBlock = commentActionBlock.querySelector('.bx-im-textarea__icon-container');
        if (commentSmileBlock) commentSmileBlock.before(quickPhrasesButton);

        if (!existingIconDiv) {
            addIconResultTask(targetDocument, commentActionBlock);
        } else {
            console.log('Элемент .ui-icon-set --o-window-flag уже существует');
        }
    }
};

function addIconResultTask(targetDocument, commentActionBlock) {
    const taskId = getCurrentTaskId(targetDocument);
    if (!taskId) {
        console.warn('Task ID не найден, иконка результата не будет работать');
        return;
    }

    const iconDiv = targetDocument.createElement('div');
    iconDiv.className = 'ui-icon-set --o-window-flag';
    iconDiv.style.cursor = 'pointer';
    commentActionBlock.appendChild(iconDiv);

    iconDiv.addEventListener('click', function () {
        console.log("iconDiv клик сделан");
        const sendButton = targetDocument.querySelector('.bx-im-elements-send-button.--tasksTask:not(.--disabled)') ||
            targetDocument.querySelector('[class*="bx-im-elements-send-button"][class*="--tasksTask"]:not([class*="--disabled"])');
        if (!sendButton) {
            console.log("Кнопка отправки недоступна или отключена");
            return;
        }
        console.log("sendButton", sendButton);
        sendButton.click();

        setTimeout(() => {
            BX.ajax.runAction('bit:quickphrases.quickphrasescontroller.resultMessageTaskData', {
                data: {taskId: taskId}
            }).then((response) => {
                console.log('resultMessageTaskData response:', response);
            }).catch((error) => {
                console.error('Ошибка при вызове resultMessageTaskData:', error);
            });
        }, 1500);
    });
}

const startObserving = (targetDoc) => {
    const observer = new MutationObserver(() => injectQuickPhrases(targetDoc));
    observer.observe(targetDoc.body, {childList: true, subtree: true});
    injectQuickPhrases(targetDoc);
};

// 1. Слушаем открытие слайдера
BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
    const slider = event.getSlider();
    if (slider.getUrl().includes('tasks.task.view')) {
        const iframeDoc = slider.getFrameDocument();
        if (iframeDoc) startObserving(iframeDoc);
    }
});

BX.ready(function () {
    if (!window.location.pathname.includes('slider')) {
        startObserving(document);
    }
});