BX.addCustomEvent("onPullEvent-crm", function(command,params) {
    if(command === 'closeDealStageWonNo' &&
        document.location.pathname.indexOf('/crm/deal/details/') > -1
    ){
        var errorTwo = 'Пожалуйста, оставьте заполненным одно из двух полей - Ответ оператора/Описание задачи в Бэкофис';
        /*if(new URLSearchParams(window.location.search).get('IFRAME') !== 'Y'){
            var dropdownContent =
                "<div class=\"ui-alert ui-alert-icon-warning\">" +
                "<span class=\"ui-alert-message\"><strong>Внимание!</strong><br> "+params['text']+"</span>" +
                "</div>";
            var requiredModal = BX.PopupWindowManager.create("deal-modal-required", null, {
                closeIcon: false,
                draggable: false,
                overlay: { backgroundColor: "black", opacity: 500 },
                buttons: [
                    new BX.PopupWindowButton({
                        text: "Хорошо",
                        className: "popup-window-button-cancel",
                        events: {
                            click: function () {
                                this.popupWindow.close();
                            }
                        }
                    })
                ],
                content: dropdownContent,
            });
            requiredModal.show();
        }*/
        const operator = 'UF_CRM_1613758972533';
        const BackOffice = 'UF_CRM_1615535331993';
        const locationPu = 'UF_CRM_1742195394';
        const themeObrashcheniya = 'UF_CRM_THEME_OBRASHCHENIYA';
        const verificationCount = 'UF_NUMBER_OF_METERING_DEVICES'; // Количество ПУ для поверки

        const editor = BX.Crm.EntityEditor.getDefault();

        if(!!editor) {
            const control1 = editor.getControlByIdRecursive(operator);
            const control2 = editor.getControlByIdRecursive(BackOffice);
            const control3 = editor.getControlByIdRecursive(locationPu);
            const control4 = editor.getControlByIdRecursive(verificationCount);

            const themeObrashcheniyaNameStr = getSelectedOption(themeObrashcheniya);
            const themeObrashcheniyaArray = ['Замена', 'Поверка', 'Установка'];

            const locationPuNameStr = getSelectedOption(locationPu);

            if (!!control1) {
                if(!!params['task']){
                    control1.showRequiredFieldError(control1);
                } else if(!!params['one']){
                    control1.showRequiredFieldError(control1);
                }else{
                    control1.showError(errorTwo, control1)
                }

                setTimeout(function () {
                    control1._wrapper.querySelector('[name="'+operator+'"]').addEventListener('input', function(event) {
                        var inputValue = event.target.value;
                        let uiToolbar = document.querySelector('.ui-entity-section.ui-entity-section-control .ui-entity-section-control-error-block .ui-entity-section-control-error-text');
                        if(!!uiToolbar){
                            uiToolbar.remove();
                        }
                        let error_wrapper = control2._wrapper.querySelector('.ui-entity-editor-field-error-text');
                        if(!!error_wrapper){
                            control2._wrapper.classList.remove('ui-entity-editor-field-error');
                            error_wrapper.remove();
                        }
                    });
                }, 1000);

            }

            if (!!control2) {
                if(!!!params['task']) {
                    if (!!params['one']) {
                        control2.showRequiredFieldError(control2);
                    } else {
                        control2.showError(errorTwo, control2)
                    }
                }
                setTimeout(function () {
                    control2._wrapper.querySelector('[name="'+BackOffice+'"]').addEventListener('input', function(event) {
                        var inputValue = event.target.value;
                        let uiToolbar = document.querySelector('.ui-entity-section.ui-entity-section-control .ui-entity-section-control-error-block .ui-entity-section-control-error-text');
                        if(!!uiToolbar){
                            uiToolbar.remove();
                        }
                        let error_wrapper = control1._wrapper.querySelector('.ui-entity-editor-field-error-text');
                        if(!!error_wrapper){
                            control1._wrapper.classList.remove('ui-entity-editor-field-error');
                            error_wrapper.remove();
                        }
                    });
                }, 1000);
            }

            if (!!control3 && themeObrashcheniyaArray.includes(themeObrashcheniyaNameStr) && locationPuNameStr === 'не выбрано') {
                if(!!!params['task']) {
                    if (!!params['one']) {
                        control3.showRequiredFieldError(control3);
                    } else {
                        control3.showError(errorTwo, control3)
                    }
                }
            }

            if (!!control4 && themeObrashcheniyaNameStr === 'Поверка ХВС / ГВС') {
                if(!params['task']) {
                    if (!params['meter_verification_count']) {
                        control4.showRequiredFieldError(control4);

                        // Добавляем обработчик ввода
                        setTimeout(() => {
                            control4._wrapper.querySelector(`[name="${verificationCount}"]`).addEventListener('input', function(e) {
                                if (e.target.value.trim() !== '') {
                                    control4._wrapper.classList.remove('ui-entity-editor-field-error');
                                    const errorBlock = control4._wrapper.querySelector('.ui-entity-editor-field-error-text');
                                    if (errorBlock) errorBlock.remove();
                                }
                            });
                        }, 1000);
                    }
                }
            }
        }
    }
    function getSelectedOption(selectName) {
        const selectElement = document.querySelector(`select[name="${selectName}"]`);
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        return selectedOption.text
    }
});
