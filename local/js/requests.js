BX.ready(function () {
    const urlPartsCrm = document.location.href.split('/crm/deal/details/');
    const dealId = parseInt(urlPartsCrm[1]);

    if (!dealId) {
        console.log('ID сделки не найден');
        return;
    }

    const divCategory = document.querySelector('#crm-details-category-changer-container');
    setTimeout(function () {
        if (divCategory) {
            const titleContainer = divCategory.querySelector('.crm-details-pagetitle-legend-container');

            if (titleContainer) {
                const link = titleContainer.querySelector('a');

                if (link) {
                    categoryName = link.textContent.trim();
                } else {
                    console.log('Ссылка внутри .crm-details-pagetitle-legend-container не найдена');
                    return;
                }
            } else {
                console.log('Блок .crm-details-pagetitle-legend-container не найден');
                return;
            }
        } else {
            console.log('Контейнер #crm-details-category-changer-container не найден');
            return;
        }

        if (categoryName !== 'ЗНИ') {
            console.log('Категория не соответствует "ЗНИ", текущая категория:', categoryName);
            return;
        }

        let DEAL_BUTTONS = BX.namespace("DEAL_BUTTONS");

        if (urlPartsCrm[1] && dealId && categoryName?.trim() === 'ЗНИ') {
            BX.ajax.post(
                '/local/tools/zni/getBizprocActions.php',
                'dealId=' + dealId,
                function (data) {
                    if (data) {
                        DEAL_BUTTONS.bizproc = JSON.parse(data);
                        DEAL_BUTTONS.initZni();
                    } else {
                        console.log('Данные бизнес-процессов не получены');
                    }
                }
            );
        } else {
            console.log('Условия для выполнения запроса не выполнены');
            return;
        }

        DEAL_BUTTONS.initZni = function () {
            // BP = Bussiness Process
            const customBP = [
                {id: '398', taskMessage: 'Вам нужно согласовать заявку ЗНИ'},   // Автоматизация ЗНИ (бэкап)
                {id: '501', taskMessage: 'Вам нужно согласовать заявку ЗНИ'},   // Автоматизация ЗНИ (новый бэкап)
                //{ id:   '504', taskMessage: 'Выберете на какую стадию перенести ЗНИ' },   // Смена стадии ЗНИ
                {id: '584', taskMessage: 'Вам нужно согласовать заявку ЗНИ'},   // Автоматизация ЗНИ (совсем новое, под БИТов)
                //{ id:   '485', taskMessage: 'Вам нужно заполнить вкладку Трудозатраты' },

            ];
            let timeLine = document.querySelector('.crm-entity-stream-container-list');

            if (timeLine) {
                if (!timeLine.children.length) {
                    console.log('Дочерние элементы в timeline не найдены');
                    return;
                }
            } else {
                console.log('Элемент .crm-entity-stream-container-list не найден');
                return;
            }

            let text_task = '';
            let foundElementsCount = 0;
            let notFoundElementsCount = 0;

            if (DEAL_BUTTONS.bizproc && Array.isArray(DEAL_BUTTONS.bizproc)) {
                DEAL_BUTTONS.bizproc.forEach((el, index) => {

                    if (el.TASKS && el.TASKS.length !== 0) {
                        customBP.forEach((item) => {
                            if (item.id === el.TEMPLATE_ID) {
                                text_task = item.taskMessage;
                            }
                        });

                        if (timeLine && timeLine.children[0]) {
                            let buttonsContainer = BX.create('div', {
                                props: {
                                    className: 'crm-entity-stream-section'
                                },
                                children: [
                                    BX.create({
                                        tag: 'div',
                                        props: {
                                            className: 'crm-entity-stream-section-content buttons-submit-process-container'
                                        },
                                        children: [
                                            BX.create({
                                                tag: 'div',
                                                props: {
                                                    className: 'zni-title'
                                                },
                                                text: text_task
                                            }),
                                            BX.create('br', {}),
                                            BX.create({
                                                tag: 'button',
                                                props: {
                                                    className: 'ui-btn ui-btn-success zni-button bizproc-link'
                                                },
                                                dataset: {
                                                    task: el.TASKS[0].ID
                                                },
                                                text: 'Перейти'
                                            }),
                                        ]
                                    })
                                ],
                            });

                            try {
                                timeLine.children[0].insertAdjacentHTML('afterEnd', buttonsContainer.outerHTML);
                                foundElementsCount++;

                                const addedElement = timeLine.children[0].nextSibling;
                                if (addedElement) {
                                    addedElement.querySelector('.bizproc-link');
                                }
                            } catch (error) {
                                console.error('Ошибка при добавлении кнопки:', error);
                                notFoundElementsCount++;
                            }
                        } else {
                            console.log('Родительский элемент для вставки кнопки не найден');
                            notFoundElementsCount++;
                        }
                    } else {
                        console.log(`Нет задач для шаблона ${el.TEMPLATE_ID}`);
                        notFoundElementsCount++;
                    }
                });
            } else {
                console.log('Массив бизнес-процессов пуст или не определен');
                return;
            }

            // Кнопка будет доступна только если был хотя бы один процесс с задачами и были добавлены кнопки
            if (foundElementsCount > 0) {
                const bizprocLinkButton = document.querySelector('.bizproc-link');
                if (bizprocLinkButton) {
                    BX.bind(bizprocLinkButton, 'click', function () {
                        BX.Bizproc.showTaskPopup(this.dataset.task);
                    });
                } else {
                    console.log('Кнопка .bizproc-link не найдена');
                }
            } else {
                console.log('Не было найдено подходящих элементов для отображения кнопки');
            }
        }

        BX.namespace('BX.Bizproc');
        BX.Bizproc.showTaskPopup = function (taskId, callback, userId, scope, useIframe) {
            if (scope) {
                if (scope.__waiting)
                    return false;
                scope.__waiting = true;
                if (BX.hasClass(scope, 'bp-button'))
                    BX.addClass(scope, 'bp-button-wait');
            }
            BX.Bizproc.taskPopupInstance = null;
            BX.Bizproc.taskPopupCallback = null;
            BX.ajax({
                method: 'GET',
                dataType: 'html',
                url: '/bitrix/components/bitrix/bizproc.task/popup.php?site_id=' + BX.message('SITE_ID') + '&TASK_ID='
                    + taskId + (userId ? '&USER_ID=' + userId : '')
                    + (useIframe ? '&IFRAME=Y' : ''),
                onsuccess: function (HTML) {
                    if (scope) {
                        scope.__waiting = false;
                        BX.removeClass(scope, 'bp-button-wait');
                    }
                    var wrapper = BX.create('div', {
                        style: {width: '800px'}
                    });
                    wrapper.innerHTML = HTML;

                    var title = '', titleNode = BX.findChild(wrapper, {className: 'bp-popup-title'}, true);
                    if (titleNode) {
                        title = titleNode.textContent;
                        BX.remove(titleNode);
                    }

                    BX.Bizproc.taskPopupInstance = new BX.PopupWindow("bp-task-popup-" + taskId + Math.round(Math.random() * 100000), null, {
                        content: wrapper,
                        closeIcon: true,
                        titleBar: title,
                        contentColor: 'white',
                        contentNoPaddings: true,
                        zIndex: -100,
                        offsetLeft: 0,
                        offsetTop: 0,
                        closeByEsc: true,
                        draggable: {restrict: false},
                        overlay: {backgroundColor: 'black', opacity: 30},
                        events: {
                            onPopupClose: function (popup) {
                                popup.destroy();
                                if (BX.Bizproc.delegationPopup)
                                    BX.Bizproc.delegationPopup.destroy();
                                BX.Bizproc.delegationPopup = null;
                            }
                        }
                    });

                    BX.Bizproc.taskPopupCallback = callback;

                    BX.load(['/bitrix/components/bitrix/bizproc.task/templates/.default/style.css'], function () {
                        BX.Bizproc.taskPopupInstance.show();

                        // Добавляем логирование для элементов внутри попапа
                        const acceptButton = document.querySelector('.bp-button-accept');
                        if (acceptButton) {
                            console.log('Найдена кнопка .bp-button-accept в попапе:', acceptButton);
                            acceptButton.addEventListener('click', () => {
                                window.location.reload();
                            });
                        } else {
                            console.log('Кнопка .bp-button-accept не найдена в попапе');
                        }

                        const declineButton = document.querySelector('.bp-button-decline');
                        if (declineButton) {
                            declineButton.addEventListener('click', () => {
                                window.location.reload();
                            });
                        } else {
                            console.log('Кнопка .bp-button-decline не найдена в попапе');
                        }

                        const stopRequestSelect = document.querySelector('#id_bprioact_STOP_REQUEST');
                        if (stopRequestSelect) {
                            stopRequestSelect.addEventListener('change', (e) => {
                                if (e.target.value === 'Y') {
                                    var answer = confirm('Вы уверены что хотите полностью отклонить заявку ЗНИ?');
                                    if (answer === false) {
                                        e.target.value = 'N';
                                    } else {
                                        console.log('Пользователь подтвердил полное отклонение заявки');
                                    }
                                }
                            });
                        } else {
                            console.log('Поле #id_bprioact_STOP_REQUEST не найдено в попапе');
                        }
                    });
                }
            });
            return false;
        };

    }, 200);
});
