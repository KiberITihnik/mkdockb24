BX.addCustomEvent("onPullEvent-tasks", function(command,params) {
    // 1. Получаем ID задачи, которая открыта именно в ЭТОЙ вкладке
    // В Битрикс24 ID задачи обычно доступен через BX.Tasks.Card.getTaskId()
    // или можно достать из URL
    var currentUrlTaskId = null;
    var pathMatches = window.location.pathname.match(/\/tasks\/task\/view\/(\d+)\//);
    if (pathMatches) {
        currentUrlTaskId = pathMatches[1];
    }

    // 2. ГЛАВНАЯ ПРОВЕРКА: Если событие пришло для ДРУГОЙ задачи — игнорируем
    if (params.task && currentUrlTaskId && params.task.toString() !== currentUrlTaskId.toString()) {
        console.log("Событие для задачи " + params.task + " проигнорировано (в этой вкладке открыта " + currentUrlTaskId + ")");
        return;
    }
    // 1. Проверяем, не является ли это событие результатом нашей "Отмены"
    if (sessionStorage.getItem('is_cancelling_deadline') === 'Y') {
        // Если это наш откат, просто очищаем метку и ничего не показываем
       // sessionStorage.removeItem('is_cancelling_deadline');
        // Удаляем флаг с небольшой задержкой, чтобы он пережил "дребезг" событий
        setTimeout(() => {
            sessionStorage.removeItem('is_cancelling_deadline');
        }, 3000);

        return;
    }
    if (
        command === 'editDeadlineTaskModalComment'
        && (
            (
                document.location.pathname.includes('/tasks/task/view/')
                && new URLSearchParams(window.location.search).get('IFRAME') !== 'Y'
            )
            ||
            (
                document.location.pathname.includes('/tasks/task/edit/')
                && new URLSearchParams(window.location.search).get('IFRAME') === 'Y'
                && !!params['ufTaskCrm']
            )
        )
    ) {
        // Чтобы не создавать дубликаты модалок, если окно уже открыто
        if (BX.PopupWindowManager.isPopupExists("task-modal-comment")) {
            return;
        }

        // Проверяем, не открыта ли уже модалка
        var existingModal = BX.PopupWindowManager.getPopupById("task-modal-comment");
        if (existingModal && existingModal.isShown()) {
            return;
        }
        var modal = BX.PopupWindowManager.create("task-modal-comment", null, {
            titleBar: "Внимание",
            closeIcon: false,
            draggable: false,
            overlay: { backgroundColor: "black", opacity: 500 },
            buttons: [
                new BX.PopupWindowButton({
                    text: "Отправить",
                    className: "popup-window-button-accept",
                    events: {
                        click: function () {
                            var commentDom = BX("comment");
                            commentDom.parentElement.classList.remove('ui-ctl-danger');
                            var comment = commentDom.value.trim();
                            if(comment === ''){
                                commentDom.parentElement.classList.add('ui-ctl-danger');
                            }else{
                                BX.ajax.runComponentAction("bit:history.zni", 'addCommentTask', {
                                    mode: 'class',
                                    data: {
                                        taskId: params.task,
                                        deadline: params.deadline,
                                        message: comment,
                                        ufTaskCrm: params.ufTaskCrm
                                    }
                                }).then(function(response) {
                                    window.location.reload();
                                });
                            }
                        }
                    }
                }),
                new BX.PopupWindowButton({
                    text: "Отменить",
                    className: "popup-window-button-cancel",
                    events: {
                        click: function () {
                            // 2. СТАВИМ МЕТКУ ПЕРЕД ОБНОВЛЕНИЕМ
                            sessionStorage.setItem('is_cancelling_deadline', 'Y');

                            BX.ajax.runAction("tasks.task.update", {
                                data: {
                                    taskId: params.task,
                                    fields: { DEADLINE: params.deadlineOld, OLD: 'Y'}
                                }
                            }).then(function(response) {
                                window.location.reload();
                            }).catch(function() {
                                // Если произошла ошибка, лучше снять метку
                                sessionStorage.removeItem('is_cancelling_deadline');
                            });

                        }
                    }
                })
            ],
            content: "<div class=\"ui-ctl ui-ctl-textarea ui-ctl-no-resize\" style='width:500px;'>" +
                        "<div class=\"ui-ctl-tag-primary ui-ctl-tag\">Комментарий</div>" +
                        "<textarea placeholder=\"Для изменения крайнего срока введите комментарий\" id='comment' class=\"ui-ctl-element\" name='comment' rows='4' cols='50'></textarea>" +
                    "</div>"
        });
        modal.show();
    }
    if(command === 'closeTaskModalVarianOtveta' &&
        document.location.pathname.indexOf('/tasks/task/view/') > -1 &&
        new URLSearchParams(window.location.search).get('IFRAME') !== 'Y'
    ){
        var options = "";
        for (var index in params.listSelect) {
            options += "<option value=" + index + ">" + params.listSelect[index] + "</option>";
        }

        var dropdownContent = "<div class=\"ui-ctl ui-ctl-after-icon ui-ctl-dropdown\">" +
            "<div class=\"ui-ctl-after ui-ctl-icon-angle\"></div>" +
            "<select class=\"ui-ctl-element\" id=\"otvetList\">" +
            options +
            "</select>" +
            "</div>";
        var otvetModal = BX.PopupWindowManager.create("task-modal-otvet", null, {
            titleBar: "Внимание! Заполните поле \"Способ ответа\"",
            closeIcon: false,
            draggable: false,
            overlay: { backgroundColor: "black", opacity: 500 },
            buttons: [
                new BX.PopupWindowButton({
                    text: "Сохранить",
                    className: "popup-window-button-accept",
                    events: {
                        click: function () {
                            var value = BX("otvetList").value;
                            BX.ajax({
                                url: '/local/tools/updateTaskOtvet.php',
                                data: {
                                    taskId: params.task,
                                    fields: { 'UF_VARIANT_OTVETA': value}
                                },
                                method: 'POST',
                                cache: false,
                                onsuccess: function(data) {
                                    window.location.reload();
                                }
                            });
                            /*BX.ajax.runAction("tasks.task.update", {
                                data: {
                                    taskId: params.task,
                                    fields: { 'UF_VARIANT_OTVETA': value}
                                }
                            }).then(function() {
                                window.location.reload();
                            });*/
                        }
                    }
                }),
            ],
            content: dropdownContent,
        });
        otvetModal.show();
    }
});