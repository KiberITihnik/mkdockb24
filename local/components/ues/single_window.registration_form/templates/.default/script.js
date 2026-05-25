(function (window, BX, $) {
    'use strict';

    if (!BX) {
        throw new Error('Bitrix BX is required');
    }

    const singleWindow = BX.namespace('SingleWindow');
    const COMPONENT_NAME = 'ues:single_window.registration_form';
    const SESSION_ID = () => BX.bitrix_sessid();
    const RESETTABLE_FIELD_CLASS = 'js-resettable-field';
    const SIMPLE_REQUIRED_FIELD_CLASS = 'js-simple-required';
    const INVALID_CHECKBOX_GROUP_CLASS = 'validation-group-invalid';

    function noop() {}

    function isNonEmptyString(value) {
        return typeof value === 'string' && value.trim() !== '';
    }

    function ensureArray(value) {
        return Array.isArray(value) ? value : [];
    }

    function escapeHtml(value) {
        return BX.util ? BX.util.htmlspecialchars(String(value ?? '')) : String(value ?? '');
    }

    function showAlert(options, legacyTitle) {
        if (typeof options === 'string') {
            options = {
                message: options,
                title: legacyTitle
            };
        }

        BX.UI.Dialogs.MessageBox.show({
            title: options.title || 'Сообщение',
            message: options.message || '',
            buttons: BX.UI.Dialogs.MessageBoxButtons.OK
        });
    }

    function showNotification(message, stack) {
        if (BX.UI && BX.UI.Notification && BX.UI.Notification.Balloon) {
            const notify = new BX.UI.Notification.Balloon({
                content: message,
                stack: stack || null,
            });
            notify.show();
            return;
        }

        console.error(message);
    }

    function extractAjaxErrorPayload(error) {
        return {
            message: error && error.message ? error.message : '',
            errors: error && error.errors ? error.errors : [],
            status: error && error.status ? error.status : null,
            contextData: error && error.data ? error.data : null
        };
    }

    function logAjaxError(context, error) {
        console.error('[RegistrationForm] ' + context, error);

        logClientIssue('error', '[RegistrationForm] ' + context, {
            action: context,
            error: extractAjaxErrorPayload(error)
        });
    }

    function runComponentAction(action, data) {
        return BX.ajax.runComponentAction(COMPONENT_NAME, action, {
            mode: 'ajax',
            data: Object.assign({}, data, { sessid: SESSION_ID() }),
        });
    }

    function logClientIssue(level, message, payload) {
        try {
            const normalizedLevel = String(level || 'error').toLowerCase();
            const normalizedMessage = String(message || '').trim();

            if (!normalizedMessage) {
                return Promise.resolve();
            }

            return runComponentAction('logClientIssue', {
                level: normalizedLevel,
                message: normalizedMessage,
                context: {
                    page: {
                        url: window.location.href,
                        referrer: document.referrer || ''
                    },
                    browser: {
                        userAgent: navigator.userAgent || '',
                        language: navigator.language || '',
                        platform: navigator.platform || ''
                    },
                    payload: payload && typeof payload === 'object' ? payload : {}
                }
            }).catch(function () {
                return null;
            });
        } catch (e) {
            return Promise.resolve();
        }
    }

    function createOptionFragment(items, placeholder) {
        const fragment = document.createDocumentFragment();
        const normalizedItems = ensureArray(items).slice();

        if (typeof placeholder !== 'undefined') {
            normalizedItems.unshift({ id: '', name: placeholder });
        }

        normalizedItems.forEach(function (item) {
            const option = document.createElement('option');
            option.value = item && typeof item.id !== 'undefined' ? item.id : '';
            option.textContent = item && typeof item.name !== 'undefined' ? item.name : '';
            fragment.appendChild(option);
        });

        return fragment;
    }

    function bindSafe(target, eventName, handler, context) {
        if (!target || !eventName || typeof handler !== 'function') {
            return;
        }

        BX.bind(target, eventName, context ? BX.delegate(handler, context) : handler);
    }

    function getSelectedValue(selectNode) {
        if (!selectNode) {
            return '';
        }

        return selectNode.value || '';
    }

    function setSelectOptions(selectNode, items, placeholder) {
        if (!selectNode) {
            return;
        }

        selectNode.innerHTML = '';
        selectNode.appendChild(createOptionFragment(items, placeholder));
    }

    function clearNode(node) {
        if (!node) {
            return;
        }

        BX.cleanNode(node);
    }

    function getJQueryElement(selector) {
        if (!$ || typeof $.fn === 'undefined') {
            return null;
        }

        const element = $(selector);
        return element.length ? element : null;
    }

    function replaceNodeHtml(targetNode, html) {
        if (!targetNode) {
            return;
        }

        const normalizedHtml = String(html || '');
        const processed = BX.processHTML(normalizedHtml);

        BX.cleanNode(targetNode);
        targetNode.innerHTML = processed.HTML;

        if (processed.SCRIPT) {
            BX.ajax.processScripts(processed.SCRIPT);
        }
    }

    function getFileInputItemWrapper(itemId, uploaderFile) {
        if (!$) {
            return null;
        }

        if (uploaderFile && uploaderFile.thumbNode) {
            const $thumbNode = $(uploaderFile.thumbNode);

            if ($thumbNode.length) {
                if ($thumbNode.is('[bx-bxu-item-id]')) {
                    return $thumbNode;
                }

                const $closestWrapper = $thumbNode.closest('[bx-bxu-item-id]');
                if ($closestWrapper.length) {
                    return $closestWrapper;
                }

                if ($thumbNode.hasClass('adm-fileinput-item-wrapper')) {
                    return $thumbNode;
                }
            }
        }

        const normalizedItemId = String(itemId || '').trim();
        if (!normalizedItemId) {
            return null;
        }

        const blockNode = document.getElementById(normalizedItemId + 'Block');
        if (blockNode) {
            const $blockNode = $(blockNode);

            if ($blockNode.is('[bx-bxu-item-id]')) {
                return $blockNode;
            }

            const $closestWrapper = $blockNode.closest('[bx-bxu-item-id]');
            if ($closestWrapper.length) {
                return $closestWrapper;
            }

            if ($blockNode.hasClass('adm-fileinput-item-wrapper')) {
                return $blockNode;
            }
        }

        const $byItemUid = $('[bx-bxu-item-id="' + normalizedItemId + '"]').first();
        if ($byItemUid.length) {
            return $byItemUid;
        }

        return null;
    }

    function triggerChange(node) {
        if (!node) {
            return;
        }

        if (typeof BX.fireEvent === 'function') {
            BX.fireEvent(node, 'change');
            return;
        }

        if (typeof Event === 'function') {
            node.dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }

        const event = document.createEvent('Event');
        event.initEvent('change', true, true);
        node.dispatchEvent(event);
    }

    function getNonEmptySelectOptions(selectNode) {
        if (!selectNode || !selectNode.options) {
            return [];
        }

        return Array.prototype.filter.call(selectNode.options, function (option) {
            return String(option.value || '').trim() !== '';
        });
    }

    function autoSelectSingleOption(selectNode) {
        const availableOptions = getNonEmptySelectOptions(selectNode);

        if (availableOptions.length !== 1) {
            return false;
        }

        const singleOptionValue = String(availableOptions[0].value || '');

        if (String(selectNode.value || '') === singleOptionValue) {
            return false;
        }

        selectNode.value = singleOptionValue;
        triggerChange(selectNode);

        return true;
    }

    function autoCheckSingleAvailableServiceCode(container) {
        if (!container || typeof container.querySelectorAll !== 'function') {
            return false;
        }

        const enabledCheckboxes = Array.prototype.filter.call(
            container.querySelectorAll('input[name="principals[]"]'),
            function (checkbox) {
                return !checkbox.disabled;
            }
        );

        if (enabledCheckboxes.length !== 1) {
            return false;
        }

        if (enabledCheckboxes[0].checked) {
            return false;
        }

        enabledCheckboxes[0].checked = true;
        triggerChange(enabledCheckboxes[0]);

        return true;
    }

    if (typeof singleWindow.RegistrationForm === 'undefined') {
        singleWindow.RegistrationForm = function () {
            this._registrationForm = BX('registration-form');
            this._submitButton = BX('submit-button');
            this._themeSelect = BX('theme-select');
            this._themeGroupSelect = BX('theme-group-select');
            this._additionalThemesInput = BX('additional-themes-input');
            this._additionalFieldsDiv = BX('additional-fields-div');
            this._principalCheckboxesDiv = BX('principal-checkboxes-div');

            this._refreshDocumentsButton = BX('refresh-avelana-documents-button');
            this._clearDocumentsButton = BX('clear-documents-button');
            this._isDocumentsActionInProgress = false;

            this._isSubmitting = false;
            this._waitIndicator = null;
            this._defaultSubmitButtonText = this._submitButton ? this._submitButton.textContent : '';
            this._defaultRefreshDocumentsButtonText = this._refreshDocumentsButton
                ? this._refreshDocumentsButton.textContent
                : 'Обновить документы';
            this._defaultClearDocumentsButtonText = this._clearDocumentsButton
                ? this._clearDocumentsButton.textContent
                : 'Удалить документы';
        };

        singleWindow.RegistrationForm.prototype = {
            initialize: function (messages) {
                this.bindGlobalErrorHandlers();
                this.showInitPopup(messages);

                if (this._submitButton && this._submitButton.disabled) {
                    this._submitButton.disabled = false;
                }

                bindSafe(this._registrationForm, 'submit', this.handleSubmit, this);
                bindSafe(this._themeGroupSelect, 'change', this.getThemes, this);
                bindSafe(this._themeSelect, 'change', this.onThemeChange, this);
                bindSafe(this._registrationForm, 'input', this.handleFieldInteraction, this);
                bindSafe(this._registrationForm, 'change', this.handleFieldInteraction, this);

                bindSafe(this._refreshDocumentsButton, 'click', this.handleRefreshDocumentsClick, this);
                bindSafe(this._clearDocumentsButton, 'click', this.handleClearDocumentsClick, this);

                this.initializeExclusiveTextFields();
            },

            bindGlobalErrorHandlers: function () {
                if (window.__singleWindowClientLoggingBound) {
                    return;
                }

                window.__singleWindowClientLoggingBound = true;

                window.addEventListener('error', function (event) {
                    logClientIssue('error', 'Unhandled window error', {
                        message: event && event.message ? event.message : '',
                        filename: event && event.filename ? event.filename : '',
                        lineno: event && event.lineno ? event.lineno : null,
                        colno: event && event.colno ? event.colno : null,
                        stack: event && event.error && event.error.stack ? event.error.stack : ''
                    });
                });

                window.addEventListener('unhandledrejection', function (event) {
                    const reason = event ? event.reason : null;

                    logClientIssue('error', 'Unhandled promise rejection', {
                        reason: reason && reason.message ? reason.message : String(reason || ''),
                        stack: reason && reason.stack ? reason.stack : ''
                    });
                });
            },

            /**
             * При изменении темы обращения
             * @param event
             */
            onThemeChange: function (event) {
                this.getAdditionalFields(event);
                this.getAvailableServiceCodes(event);

                if (BX.EnergouchetService) {
                    BX.EnergouchetService.themeId = getSelectedValue(event.currentTarget);
                } else {
                    logClientIssue('warning', 'BX.EnergouchetService is not available in onThemeChange', {});
                }
            },

            /**
             * Отобразить стартовый popup
             * @param messages
             */
            showInitPopup: function (messages) {
                if (!messages) {
                    return;
                }

                const normalizedMessages = ensureArray(messages).filter(isNonEmptyString);
                if (!normalizedMessages.length) {
                    return;
                }

                showAlert(normalizedMessages.join('<br>'), 'Информация');
            },

            showCreateDealProgress: function () {
                if (this._submitButton) {
                    this._submitButton.disabled = true;
                    this._submitButton.textContent = 'Создание обращения...';
                }

                if (typeof BX.showWait === 'function') {
                    const targetNode = this._registrationForm || document.body;
                    this._waitIndicator = BX.showWait(targetNode, 'Создание обращения...');
                } else {
                    showNotification('Создание обращения...');
                }
            },

            hideCreateDealProgress: function () {
                if (this._submitButton) {
                    this._submitButton.disabled = false;
                    this._submitButton.textContent = this._defaultSubmitButtonText || 'Создать обращение';
                }

                if (this._waitIndicator && typeof BX.closeWait === 'function') {
                    const targetNode = this._registrationForm || document.body;
                    BX.closeWait(targetNode, this._waitIndicator);
                    this._waitIndicator = null;
                }
            },

            setDocumentsButtonsLoading: function (isLoading, action) {
                if (this._refreshDocumentsButton) {
                    this._refreshDocumentsButton.disabled = !!isLoading;
                    this._refreshDocumentsButton.textContent = isLoading && action === 'refresh'
                        ? 'Обновление документов...'
                        : this._defaultRefreshDocumentsButtonText;
                }

                if (this._clearDocumentsButton) {
                    this._clearDocumentsButton.disabled = !!isLoading;
                    this._clearDocumentsButton.textContent = isLoading && action === 'clear'
                        ? 'Удаление документов...'
                        : this._defaultClearDocumentsButtonText;
                }
            },

            finishDocumentsAction: function () {
                this._isDocumentsActionInProgress = false;
                this.setDocumentsButtonsLoading(false);
            },

            handleRefreshDocumentsClick: function (event) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                if (this._isDocumentsActionInProgress) {
                    return;
                }

                this._isDocumentsActionInProgress = true;
                this.setDocumentsButtonsLoading(true, 'refresh');

                this.avelana.refreshDocuments()
                    .then(BX.delegate(function () {
                        if (this.renamingFiles && typeof this.renamingFiles.reset === 'function') {
                            try {
                                this.renamingFiles.reset();
                            } catch (resetError) {
                                logAjaxError('refreshDocuments.resetRenamingFiles', resetError);
                            }
                        }
                    }, this))
                    .catch(BX.delegate(function (error) {
                        logAjaxError('refreshDocuments', error);

                        const message = error && error.message
                            ? error.message
                            : 'Не удалось обновить документы из Avelana.';

                        showAlert(message, 'Ошибка');
                    }, this))
                    .then(BX.delegate(function () {
                        this.finishDocumentsAction();
                    }, this));
            },

            handleClearDocumentsClick: function (event) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                if (this._isDocumentsActionInProgress) {
                    return;
                }

                this._isDocumentsActionInProgress = true;
                this.setDocumentsButtonsLoading(true, 'clear');

                this.avelana.clearDocuments().then(
                    BX.delegate(function () {
                        if (this.renamingFiles && typeof this.renamingFiles.reset === 'function') {
                            try {
                                this.renamingFiles.reset();
                            } catch (resetError) {
                                logAjaxError('clearDocuments.resetRenamingFiles', resetError);
                            }
                        }

                        this.finishDocumentsAction();
                    }, this),
                    BX.delegate(function (error) {
                        logAjaxError('clearDocuments', error);

                        const message = error && error.message
                            ? error.message
                            : 'Не удалось удалить документы с формы.';

                        showAlert(message, 'Ошибка');
                        this.finishDocumentsAction();
                    }, this)
                );
            },

            resetMarkedFields: function (rootNode) {
                const container = rootNode || this._registrationForm;
                if (!container || typeof container.querySelectorAll !== 'function') {
                    return;
                }

                const fields = container.querySelectorAll('.' + RESETTABLE_FIELD_CLASS);

                Array.prototype.forEach.call(fields, function (field) {
                    const tagName = String(field.tagName || '').toLowerCase();
                    const type = String(field.type || '').toLowerCase();

                    if (type === 'checkbox' || type === 'radio') {
                        field.checked = false;
                    } else if (tagName === 'select') {
                        if (field.multiple) {
                            Array.prototype.forEach.call(field.options, function (option) {
                                option.selected = false;
                            });
                        } else if (field.querySelector('option[value=""]')) {
                            field.value = '';
                        } else {
                            field.selectedIndex = 0;
                        }
                    } else {
                        field.value = '';
                    }

                    field.disabled = false;
                });
            },

            resetValidationState: function () {
                if (!this._registrationForm) {
                    return;
                }

                this._registrationForm.classList.remove('was-validated');

                const validatedFields = this._registrationForm.querySelectorAll('.is-valid, .is-invalid');
                Array.prototype.forEach.call(validatedFields, function (field) {
                    field.classList.remove('is-valid');
                    field.classList.remove('is-invalid');
                });

                if (this._principalCheckboxesDiv) {
                    this._principalCheckboxesDiv.classList.remove(INVALID_CHECKBOX_GROUP_CLASS);
                }
            },

            resetDynamicFieldState: function () {
                if (this._additionalFieldsDiv) {
                    clearNode(this._additionalFieldsDiv);
                }

                if (this._themeSelect) {
                    setSelectOptions(this._themeSelect, [], 'Выбрать...');
                }

                this.disableAllServiceCodeCheckboxes();
            },

            resetFileInput: function () {
                if (!this.avelana || typeof this.avelana.renderPreloadedFiles !== 'function') {
                    return Promise.resolve();
                }

                return this.avelana.renderPreloadedFiles([]);
            },

            finishSubmit: function () {
                this._isSubmitting = false;
                this.hideCreateDealProgress();
            },

            /**
             * Инициализация логики двух взаимоисключающих текстовых полей
             */
            initializeExclusiveTextFields: function () {
                const taskDescriptionField = BX('task-description-textarea');
                const operatorResponseField = BX('operator-response-textarea');

                if (!taskDescriptionField || !operatorResponseField) {
                    return;
                }

                if (!taskDescriptionField.__exclusiveBound) {
                    bindSafe(taskDescriptionField, 'input', this.updateExclusiveTextFieldsState, this);
                    taskDescriptionField.__exclusiveBound = true;
                }

                if (!operatorResponseField.__exclusiveBound) {
                    bindSafe(operatorResponseField, 'input', this.updateExclusiveTextFieldsState, this);
                    operatorResponseField.__exclusiveBound = true;
                }

                this.updateExclusiveTextFieldsState();
            },

            /**
             * Обновляет состояние двух взаимоисключающих текстовых полей
             */
            updateExclusiveTextFieldsState: function () {
                const taskDescriptionField = BX('task-description-textarea');
                const operatorResponseField = BX('operator-response-textarea');

                if (!taskDescriptionField || !operatorResponseField) {
                    return;
                }

                const taskDescription = taskDescriptionField.value.trim();
                const operatorResponse = operatorResponseField.value.trim();

                if (taskDescription && !operatorResponse) {
                    operatorResponseField.disabled = true;
                    taskDescriptionField.disabled = false;
                    return;
                }

                if (operatorResponse && !taskDescription) {
                    taskDescriptionField.disabled = true;
                    operatorResponseField.disabled = false;
                    return;
                }

                taskDescriptionField.disabled = false;
                operatorResponseField.disabled = false;
            },


            handleSubmit: function (event) {
                if (event) {
                    event.preventDefault();
                    event.stopPropagation();
                }

                if (!this.isFormValid()) {
                    return;
                }

                if (this._isSubmitting) {
                    return;
                }

                this._isSubmitting = true;
                this.showCreateDealProgress();

                const preparedForm = BX.ajax.prepareForm(this._registrationForm);

                runComponentAction('createDeal', preparedForm.data)
                    .then(BX.delegate(function (response) {
                        const responseData = response && response.data ? response.data : {};
                        const messages = ensureArray(responseData.messages);
                        const messageText = messages.length ? messages.join('<br>') : 'Обращение успешно создано.';
                        const isFullySuccessful = responseData.isFullySuccessful === true;

                        if (!isFullySuccessful) {
                            showAlert(messageText, 'Информация');
                            this.finishSubmit();
                            return;
                        }

                        try {
                            this.resetMarkedFields(this._registrationForm);
                            this.resetDynamicFieldState();
                            this.resetValidationState();

                            if (this.renamingFiles && typeof this.renamingFiles.reset === 'function') {
                                this.renamingFiles.reset();
                            }

                            this.initializeExclusiveTextFields();

                            const fileResetResult = this.resetFileInput();

                            if (fileResetResult && typeof fileResetResult.then === 'function') {
                                fileResetResult.then(
                                    null,
                                    function (resetError) {
                                        logAjaxError('resetFileInput', resetError);
                                    }
                                );
                            }
                        } catch (resetError) {
                            logAjaxError('resetFormAfterSuccess', resetError);
                        }

                        showAlert(messageText, 'Информация');
                        this.finishSubmit();
                    }, this))
                    .catch(BX.delegate(function (error) {
                        logAjaxError('createDeal', error);

                        const message = error && error.errors && error.errors[0]
                            ? error.errors[0].message
                            : 'Не удалось создать обращение.';

                        showAlert(message, 'Ошибка');
                        this.finishSubmit();
                    }, this));
            },

            handleFieldInteraction: function (event) {
                const target = event && event.target ? event.target : null;
                if (!target) {
                    return;
                }

                if (target.classList && target.classList.contains(SIMPLE_REQUIRED_FIELD_CLASS)) {
                    this.validateSimpleRequiredField(target);
                }

                if (target.name === 'principals[]') {
                    this.validatePrincipalCheckboxes(false);
                }

                if (target.id === 'task-description-textarea' || target.id === 'operator-response-textarea') {
                    this.validateExclusiveTextFields(false);
                }
            },

            isFieldFilled: function (field) {
                if (!field || field.disabled) {
                    return true;
                }

                const tagName = String(field.tagName || '').toLowerCase();
                const type = String(field.type || '').toLowerCase();

                if (type === 'checkbox' || type === 'radio') {
                    return field.checked;
                }

                if (tagName === 'select') {
                    if (field.multiple) {
                        return Array.prototype.some.call(field.options, function (option) {
                            return option.selected && String(option.value || '').trim() !== '';
                        });
                    }

                    return String(field.value || '').trim() !== '';
                }

                return String(field.value || '').trim() !== '';
            },

            setFieldInvalidState: function (field, isInvalid) {
                if (!field || !field.classList) {
                    return;
                }

                field.classList.remove('is-valid');
                field.classList.toggle('is-invalid', !!isInvalid);
            },

            validateSimpleRequiredField: function (field) {
                if (!field || !field.classList || !field.classList.contains(SIMPLE_REQUIRED_FIELD_CLASS)) {
                    return true;
                }

                const isValid = this.isFieldFilled(field);
                this.setFieldInvalidState(field, !isValid);

                return isValid;
            },

            validateSimpleRequiredFields: function () {
                if (!this._registrationForm) {
                    return true;
                }

                let isValid = true;
                const fields = this._registrationForm.querySelectorAll('.' + SIMPLE_REQUIRED_FIELD_CLASS);

                Array.prototype.forEach.call(fields, BX.delegate(function (field) {
                    if (!this.validateSimpleRequiredField(field)) {
                        isValid = false;
                    }
                }, this));

                return isValid;
            },

            setPrincipalCheckboxesInvalidState: function (isInvalid) {
                const checkboxGroup = this._principalCheckboxesDiv
                    ? this._principalCheckboxesDiv.querySelectorAll('input[name="principals[]"]')
                    : [];

                if (this._principalCheckboxesDiv) {
                    this._principalCheckboxesDiv.classList.toggle(INVALID_CHECKBOX_GROUP_CLASS, !!isInvalid);
                }

                Array.prototype.forEach.call(checkboxGroup, BX.delegate(function (checkbox) {
                    this.setFieldInvalidState(checkbox, !!isInvalid);
                }, this));
            },

            validatePrincipalCheckboxes: function (showErrorPopup) {
                const checkboxGroup = this._principalCheckboxesDiv
                    ? this._principalCheckboxesDiv.querySelectorAll('input[name="principals[]"]')
                    : [];

                if (!checkboxGroup.length) {
                    this.setPrincipalCheckboxesInvalidState(true);

                    if (showErrorPopup) {
                        showAlert('Необходимо выбрать ЕЛС или номер договора.', 'Ошибка');
                    }

                    return false;
                }

                const hasCheckedServiceCode = Array.prototype.some.call(checkboxGroup, function (checkbox) {
                    return checkbox.checked;
                });

                this.setPrincipalCheckboxesInvalidState(!hasCheckedServiceCode);

                if (!hasCheckedServiceCode && showErrorPopup) {
                    showAlert('Необходимо выбрать хотя бы один код услуги.', 'Ошибка');
                }

                return hasCheckedServiceCode;
            },

            validateExclusiveTextFields: function (showErrorPopup) {
                const taskDescriptionField = BX('task-description-textarea');
                const operatorResponseField = BX('operator-response-textarea');

                const hasTaskDescriptionField = !!taskDescriptionField;
                const hasOperatorResponseField = !!operatorResponseField;

                // Если на форме нет ни одного из этих полей, то проверять нечего
                if (!hasTaskDescriptionField && !hasOperatorResponseField) {
                    return true;
                }

                const taskDescription = hasTaskDescriptionField
                    ? String(taskDescriptionField.value || '').trim()
                    : '';

                const operatorResponse = hasOperatorResponseField
                    ? String(operatorResponseField.value || '').trim()
                    : '';

                let isValid = true;
                let errorMessage = '';

                // Сценарий 1: оба поля есть на форме
                if (hasTaskDescriptionField && hasOperatorResponseField) {
                    isValid = (!!taskDescription && !operatorResponse) || (!!operatorResponse && !taskDescription);
                    errorMessage = 'Необходимо заполнить ровно одно из полей: "Ответ оператора" или "Описание задачи для бэк-офиса".';

                    this.setFieldInvalidState(taskDescriptionField, !isValid);
                    this.setFieldInvalidState(operatorResponseField, !isValid);
                }
                // Сценарий 2: есть только "Описание задачи для бэк-офиса"
                else if (hasTaskDescriptionField) {
                    isValid = !!taskDescription;
                    errorMessage = 'Необходимо заполнить поле "Описание задачи для бэк-офиса".';

                    this.setFieldInvalidState(taskDescriptionField, !isValid);
                }
                // Сценарий 3: есть только "Ответ оператора"
                else if (hasOperatorResponseField) {
                    isValid = !!operatorResponse;
                    errorMessage = 'Необходимо заполнить поле "Ответ оператора".';

                    this.setFieldInvalidState(operatorResponseField, !isValid);
                }

                if (!isValid && showErrorPopup) {
                    showAlert(errorMessage, 'Ошибка');
                }

                return isValid;
            },

            isFormValid: function () {
                if (!this._registrationForm) {
                    showAlert('Форма не найдена на странице.', 'Ошибка');
                    return false;
                }

                this.resetValidationState();

                const isSimpleFieldsValid = this.validateSimpleRequiredFields();

                const checkboxGroup = this._principalCheckboxesDiv
                    ? this._principalCheckboxesDiv.querySelectorAll('input[name="principals[]"]')
                    : [];

                const hasServiceCodeCheckboxes = checkboxGroup.length > 0;
                const isPrincipalCheckboxesValid = this.validatePrincipalCheckboxes(false);
                const isExclusiveTextFieldsValid = this.validateExclusiveTextFields(false);

                if (!isSimpleFieldsValid) {
                    showAlert('Необходимо заполнить обязательные поля формы.', 'Ошибка');
                    return false;
                }

                if (!hasServiceCodeCheckboxes) {
                    showAlert('Необходимо выбрать ЕЛС или номер договора.', 'Ошибка');
                    return false;
                }

                if (!isPrincipalCheckboxesValid) {
                    showAlert('Необходимо выбрать хотя бы один код услуги.', 'Ошибка');
                    return false;
                }

                if (!isExclusiveTextFieldsValid) {
                    this.validateExclusiveTextFields(true);
                    return false;
                }

                return true;
            },

            /**
             * Получение тем обращений
             * @param event
             */
            getThemes: function (event) {
                const selectedGroupId = getSelectedValue(event.currentTarget);
                this._requestedThemeGroupId = selectedGroupId;

                setSelectOptions(this._themeSelect, [], 'Выбрать...');
                clearNode(this._additionalFieldsDiv);
                this.disableAllServiceCodeCheckboxes();

                if (!selectedGroupId) {
                    return;
                }

                runComponentAction('getThemesByGroupId', { groupId: selectedGroupId })
                    .then(BX.delegate(function (response) {
                        if (this._requestedThemeGroupId !== selectedGroupId) {
                            return;
                        }

                        setSelectOptions(this._themeSelect, response.data, 'Выбрать...');
                        autoSelectSingleOption(this._themeSelect);
                    }, this))
                    .catch(function (error) {
                        logAjaxError('getThemesByGroupId', error);
                        showAlert('Не удалось получить список тем.', 'Ошибка');
                    });
            },

            /**
             * Получение дополнительных полей формы
             * @param event
             */
            getAdditionalFields: function (event) {
                const selectedThemeId = getSelectedValue(event.currentTarget);
                this._requestedAdditionalFieldsThemeId = selectedThemeId;
                clearNode(this._additionalFieldsDiv);

                if (!selectedThemeId) {
                    return;
                }

                runComponentAction('getAdditionalFields', { themeId: selectedThemeId })
                    .then(BX.delegate(function (response) {
                        if (this._requestedAdditionalFieldsThemeId !== selectedThemeId) {
                            return;
                        }

                        const fragment = document.createDocumentFragment();

                        ensureArray(response.data).forEach(function (fieldHtml) {
                            const wrapper = BX.create('div', {
                                props: { className: 'row' },
                                html: fieldHtml,
                            });
                            fragment.appendChild(wrapper);
                        });

                        if (this._additionalFieldsDiv) {
                            this._additionalFieldsDiv.appendChild(fragment);
                        }

                        this.initializeAddressSearch();
                        this.initializeExclusiveTextFields();
                    }, this))
                    .catch(function (error) {
                        logAjaxError('getAdditionalFields', error);
                        showAlert('Не удалось получить дополнительные поля.', 'Ошибка');
                    });
            },

            /**
             * Инициализация функционала поиска адреса
             */
            initializeAddressSearch: function () {
                if (!BX.searchAddress || !BX.searchAddress.main || typeof BX.searchAddress.main.create !== 'function') {
                    return;
                }

                const addressInput = getJQueryElement('#address-input');
                const meteringDevicesInput = getJQueryElement('#metering-devices-number-for-verification-input');
                const verifierInput = getJQueryElement('#verifier-input');

                if (!addressInput || !meteringDevicesInput || !verifierInput) {
                    return;
                }

                if (addressInput[0].__searchAddressBound) {
                    return;
                }

                BX.searchAddress.main.create(
                    addressInput,
                    meteringDevicesInput,
                    verifierInput,
                    {
                        verifierFieldName: 'verifier',
                        addressFieldName: 'address',
                        meteringDevicesNumberFieldName: 'metering-devices-number-for-verification',
                    }
                );

                addressInput[0].__searchAddressBound = true;
            },

            /**
             * Отключаем и снимаем отметку со всех кодов услуг
             */
            disableAllServiceCodeCheckboxes: function () {
                if (!this._principalCheckboxesDiv) {
                    return;
                }

                const checkboxGroup = this._principalCheckboxesDiv.querySelectorAll('input[name="principals[]"]');
                checkboxGroup.forEach(function (checkbox) {
                    checkbox.checked = false;
                    checkbox.disabled = true;
                    checkbox.classList.remove('is-invalid');
                    checkbox.classList.remove('is-valid');
                });

                this._principalCheckboxesDiv.classList.remove(INVALID_CHECKBOX_GROUP_CLASS);
            },

            /**
             * Получаем список доступных кодов услуг
             * @param event
             */
            getAvailableServiceCodes: function (event) {
                const selectedThemeId = getSelectedValue(event.currentTarget);
                this._requestedServiceCodesThemeId = selectedThemeId;
                this.disableAllServiceCodeCheckboxes();

                if (!selectedThemeId || !this._principalCheckboxesDiv) {
                    return;
                }

                runComponentAction('getAvailableServiceCodes', { themeId: selectedThemeId })
                    .then(BX.delegate(function (response) {
                        if (this._requestedServiceCodesThemeId !== selectedThemeId) {
                            return;
                        }

                        ensureArray(response.data).forEach(function (serviceCodeId) {
                            const checkbox = BX('principal_' + serviceCodeId);
                            if (checkbox) {
                                checkbox.disabled = false;
                            }
                        });

                        autoCheckSingleAvailableServiceCode(this._principalCheckboxesDiv);
                    }, this))
                    .catch(function (error) {
                        logAjaxError('getAvailableServiceCodes', error);
                        showAlert('Не удалось получить доступные коды услуг.', 'Ошибка');
                    });
            },

            filePreview: {
                _popupId: 'imageFilePreviewPopup',
                _popup: null,
                _bound: false,
                _hoverTimer: null,

                initialize: function () {
                    if (!this._popup) {
                        this.createPopup();
                    }

                    if (!this._bound) {
                        BX.addCustomEvent('onAjaxSuccess', BX.delegate(function () {
                            this.bindPreviewHoverHandlers();
                        }, this));

                        BX.addCustomEvent('onFilesPropsAreModified', BX.delegate(function (itemId, uploaderFile) {
                            this.schedulePreviewRebind(itemId, uploaderFile, 30);
                        }, this));

                        BX.addCustomEvent('onFileIsFramed', BX.delegate(function (itemId, uploaderFile) {
                            this.schedulePreviewRebind(itemId, uploaderFile, 80);
                        }, this));

                        BX.addCustomEvent('onFileIsUploaded', BX.delegate(function (itemId, uploaderFile) {
                            this.schedulePreviewRebind(itemId, uploaderFile, 150);
                        }, this));

                        this._pendingRebindTimers = {};
                        this._bound = true;
                    }

                    this.bindPreviewHoverHandlers();
                },

                bindPreviewHoverHandlers: function ($scope) {
                    if (!$) {
                        return;
                    }

                    const $targets = $scope && $scope.length
                        ? $scope.find('div.adm-fileinput-item-preview')
                        : $('div.adm-fileinput-item-preview');

                    $targets.each(BX.delegate(function (_, element) {
                        const $element = $(element);
                        if ($element.data('previewHoverBound')) {
                            return;
                        }

                        $element.data('previewHoverBound', true);
                        $element.on('mouseenter', BX.delegate(this.onHoverStart, this));
                        $element.on('mouseleave', BX.delegate(this.onHoverEnd, this));
                    }, this));
                },

                schedulePreviewRebind: function (itemId, uploaderFile, delay) {
                    const key = String(itemId || '').trim() || 'default';

                    if (!this._pendingRebindTimers) {
                        this._pendingRebindTimers = {};
                    }

                    if (this._pendingRebindTimers[key]) {
                        clearTimeout(this._pendingRebindTimers[key]);
                    }

                    this._pendingRebindTimers[key] = setTimeout(BX.delegate(function () {
                        delete this._pendingRebindTimers[key];

                        const $itemWrapper = getFileInputItemWrapper(itemId, uploaderFile);
                        if ($itemWrapper && $itemWrapper.length) {
                            this.bindPreviewHoverHandlers($itemWrapper);
                            return;
                        }

                        this.bindPreviewHoverHandlers();
                    }, this), delay || 0);
                },

                onHoverStart: function (event) {
                    if (this._hoverTimer) {
                        clearTimeout(this._hoverTimer);
                    }

                    const currentTarget = event.currentTarget;

                    this._hoverTimer = setTimeout(BX.delegate(function () {
                        this.showPreviewByTarget(currentTarget);
                    }, this), 1000);
                },

                onHoverEnd: function () {
                    if (this._hoverTimer) {
                        clearTimeout(this._hoverTimer);
                        this._hoverTimer = null;
                    }
                },

                showPreviewByTarget: function (target) {
                    if (!this._popup || !$) {
                        return;
                    }

                    const $itemWrapper = $(target).closest('[bx-bxu-item-id]');
                    if (!$itemWrapper.length) {
                        return;
                    }

                    const $hiddenInputs = $itemWrapper.find('input[type="hidden"]');

                    const $tmpNameInput = $hiddenInputs.filter(function () {
                        return /^FILES\[[^\]]+\]\[tmp_name\]$/i.test(this.name);
                    }).first();

                    if ($tmpNameInput.length && $tmpNameInput.val()) {
                        if (!this._popup.isShown()) {
                            this.showByPath(String($tmpNameInput.val()));
                        }
                        return;
                    }

                    const $fileIdInput = $hiddenInputs.filter(function () {
                        return /^FILES\[[^\]]+\]$/i.test(this.name)
                            && /^\d+$/.test(String(this.value || '').trim());
                    }).first();

                    if ($fileIdInput.length && !this._popup.isShown()) {
                        this.showById(String($fileIdInput.val()).trim());
                    }
                },

                createPopup: function () {
                    this._popup = new BX.PopupWindow(this._popupId, null, {
                        closeIcon: { top: 0, right: 0 },
                        autoHide: true,
                        hideByEsc: true,
                        offsetLeft: 0,
                        offsetTop: 0,
                        draggable: { restrict: false },
                        minHeight: 200,
                        minWidth: 200,
                        maxHeight: 600,
                        maxWidth: 600,
                        overlay: { backgroundColor: 'black' },
                    });

                    if (BX.UI && BX.UI.Notification) {
                        this._popup.notificationStack = new BX.UI.Notification.Stack({
                            id: 'imagePopupNotifyStack',
                            position: 'bottom-center',
                        });
                    }
                },

                renderImage: function (response) {
                    if (!response || !response.data || !response.data.image || !response.data.size) {
                        showNotification('Не удалось загрузить превью изображения', this._popup ? this._popup.notificationStack : null);
                        return;
                    }

                    this._popup.close();
                    this._popup.setContent(
                        '<div class="image-view-container">' +
                        '<img src="data:image/png;base64,' + response.data.image + '" alt="Изображение содержимого файла">' +
                        '</div>'
                    );
                    this._popup.setWidth(response.data.size.width);
                    this._popup.setHeight(response.data.size.height);
                    this._popup.show();
                },

                showById: function (fileId) {
                    const normalizedFileId = String(fileId || '').trim();

                    if (!/^\d+$/.test(normalizedFileId)) {
                        logClientIssue('warning', 'filePreview.showById called with non-numeric value', {
                            fileId: normalizedFileId
                        });
                        return;
                    }

                    BX.ajax.runAction('bit:userfieldextensions.Controller.FilePreviewController.getFilePreview', {
                        data: { fileId: normalizedFileId },
                    })
                        .then(BX.delegate(function (response) {
                            this.renderImage(response);
                        }, this))
                        .catch(BX.delegate(function (badResponse) {
                            logAjaxError('getFilePreview', badResponse);
                            const message = badResponse && badResponse.errors && badResponse.errors[0]
                                ? badResponse.errors[0].message
                                : 'Не удалось загрузить превью изображения';
                            showNotification(message, this._popup ? this._popup.notificationStack : null);
                        }, this));
                },

                showByPath: function (path) {
                    runComponentAction('getFileImageByPath', { pathToFile: path })
                        .then(BX.delegate(function (response) {
                            this.renderImage(response);
                        }, this))
                        .catch(BX.delegate(function (error) {
                            logAjaxError('getFileImageByPath', error);
                            showNotification('Не удалось загрузить превью изображения', this._popup ? this._popup.notificationStack : null);
                        }, this));
                },
            },

            renamingFiles: {
                _bound: false,
                _renamedFiles: [],
                _activeTooltipItemUid: '',

                reset: function () {
                    this._renamedFiles = [];
                    this._activeTooltipItemUid = '';
                    this.clearPendingItemSyncs();
                },

                initialize: function () {
                    if (!this._bound) {
                        BX.addCustomEvent('onAjaxSuccess', BX.delegate(function () {
                            this.addRenameButton();
                            this.syncRenamedItemsState();
                        }, this));

                        BX.addCustomEvent('onFilesPropsAreModified', BX.delegate(function (itemId, uploaderFile) {
                            this.scheduleItemSync(itemId, uploaderFile, 30);
                        }, this));

                        BX.addCustomEvent('onFileIsFramed', BX.delegate(function (itemId, uploaderFile) {
                            this.scheduleItemSync(itemId, uploaderFile, 80);
                        }, this));

                        BX.addCustomEvent('onFileIsUploaded', BX.delegate(function (itemId, uploaderFile) {
                            this.scheduleItemSync(itemId, uploaderFile, 150);
                        }, this));

                        this.bindTooltipHoverFix();
                        this.bindDeleteCleanup();
                        this._pendingItemSyncs = {};
                        this._bound = true;
                    }

                    this.addRenameButton();
                    this.syncRenamedItemsState();
                },

                clearPendingItemSyncs: function () {
                    if (!this._pendingItemSyncs) {
                        this._pendingItemSyncs = {};
                        return;
                    }

                    Object.keys(this._pendingItemSyncs).forEach(BX.delegate(function (key) {
                        clearTimeout(this._pendingItemSyncs[key]);
                        delete this._pendingItemSyncs[key];
                    }, this));
                },

                scheduleItemSync: function (itemId, uploaderFile, delay) {
                    const key = String(itemId || '').trim() || 'default';

                    if (!this._pendingItemSyncs) {
                        this._pendingItemSyncs = {};
                    }

                    if (this._pendingItemSyncs[key]) {
                        clearTimeout(this._pendingItemSyncs[key]);
                    }

                    this._pendingItemSyncs[key] = setTimeout(BX.delegate(function () {
                        delete this._pendingItemSyncs[key];

                        const $itemWrapper = getFileInputItemWrapper(itemId, uploaderFile);
                        if (!$itemWrapper || !$itemWrapper.length) {
                            return;
                        }

                        this.addRenameButton($itemWrapper);
                        this.syncRenamedItemState($itemWrapper);
                    }, this), delay || 0);
                },

                bindTooltipHoverFix: function () {
                    if (!$ || this._tooltipHoverBound) {
                        return;
                    }

                    this._tooltipHoverBound = true;

                    $(document)
                        .on('mouseenter', '.adm-fileinput-item-preview', BX.delegate(function (event) {
                            const $itemWrapper = $(event.currentTarget).closest('[bx-bxu-item-id]');
                            const itemUid = String($itemWrapper.attr('bx-bxu-item-id') || '').trim();

                            this._activeTooltipItemUid = itemUid;

                            setTimeout(BX.delegate(function () {
                                if (this._activeTooltipItemUid !== itemUid) {
                                    return;
                                }

                                this.syncTooltipForItem($itemWrapper, { requireHoveredItem: true });
                            }, this), 50);
                        }, this))
                        .on('mouseleave', '.adm-fileinput-item-preview', BX.delegate(function (event) {
                            const $itemWrapper = $(event.currentTarget).closest('[bx-bxu-item-id]');
                            const itemUid = String($itemWrapper.attr('bx-bxu-item-id') || '').trim();

                            if (this._activeTooltipItemUid === itemUid) {
                                this._activeTooltipItemUid = '';
                            }
                        }, this));
                },

                bindDeleteCleanup: function () {
                    if (!$ || this._deleteCleanupBound) {
                        return;
                    }

                    this._deleteCleanupBound = true;

                    $(document).on('click', '.adm-fileinput-item-del, .adm-fileinput-item-delete', BX.delegate(function (event) {
                        const $itemWrapper = $(event.currentTarget).closest('[bx-bxu-item-id]');
                        if (!$itemWrapper.length) {
                            return;
                        }

                        const fileData = this.getFileData($itemWrapper);
                        if (!fileData) {
                            return;
                        }

                        this.removeRenameInfoByFileData(fileData);

                        const currentItemUid = String($itemWrapper.attr('bx-bxu-item-id') || '').trim();
                        if (currentItemUid && this._activeTooltipItemUid === currentItemUid) {
                            this._activeTooltipItemUid = '';
                        }
                    }, this));
                },

                removeRenameInfoByFileData: function (fileData) {
                    if (!fileData || !Array.isArray(this._renamedFiles)) {
                        return;
                    }

                    this._renamedFiles = this._renamedFiles.filter(function (item) {
                        if (fileData.type === 'temp') {
                            return !(
                                (fileData.itemUid && String(item.itemUid || '').trim() === String(fileData.itemUid || '').trim()) ||
                                (fileData.tempPath && String(item.tempPath || '').trim() === String(fileData.tempPath || '').trim())
                            );
                        }

                        if (fileData.type === 'uploaded') {
                            return !(
                                (fileData.fileId && String(item.fileId || '').trim() === String(fileData.fileId || '').trim()) ||
                                (fileData.itemUid && String(item.itemUid || '').trim() === String(fileData.itemUid || '').trim())
                            );
                        }

                        return true;
                    });
                },

                syncTooltipForItem: function ($itemWrapper, options) {
                    options = options || {};

                    if (!$itemWrapper || !$itemWrapper.length || !$) {
                        return;
                    }

                    const currentItemUid = String($itemWrapper.attr('bx-bxu-item-id') || '').trim();
                    if (
                        options.requireHoveredItem &&
                        currentItemUid &&
                        this._activeTooltipItemUid &&
                        this._activeTooltipItemUid !== currentItemUid
                    ) {
                        return;
                    }

                    this.syncRenamedItemState($itemWrapper);

                    const fileData = this.getFileData($itemWrapper);
                    if (!fileData) {
                        return;
                    }

                    const currentFileName = this.getDisplayedFileName($itemWrapper) || fileData.fileName || '';
                    if (!currentFileName) {
                        return;
                    }

                    const $panelTooltip = $('.bx-panel-tooltip:visible');
                    const $tooltip = $panelTooltip.last().length
                        ? $panelTooltip.last()
                        : $('.bx-panel-tooltip').last();

                    if (!$tooltip.length) {
                        return;
                    }

                    const $title = $tooltip.find('.adm-fileinput-drag-area-popup-title').first();
                    if ($title.length) {
                        $title.text(currentFileName);
                    }

                    if (fileData.type !== 'uploaded' || !fileData.fileId) {
                        return;
                    }

                    const renameInfo = this.getRenameInfoForFileData(fileData);
                    if (!renameInfo || !renameInfo.newPath) {
                        return;
                    }

                    $tooltip.find('a[href]').each(BX.delegate(function (_, link) {
                        const $link = $(link);
                        const href = String($link.attr('href') || '').trim();
                        const text = String($link.text() || '').trim();

                        const normalizedHref = this.normalizePath(href);
                        const normalizedOldPath = this.normalizePath(renameInfo.oldPath || '');

                        if (
                            (normalizedOldPath && normalizedHref === normalizedOldPath) ||
                            (renameInfo.oldFileName && href.indexOf(renameInfo.oldFileName) !== -1) ||
                            (renameInfo.oldFileName && text.indexOf(renameInfo.oldFileName) !== -1)
                        ) {
                            $link.attr('href', renameInfo.newPath);

                            if (
                                text === href ||
                                text === renameInfo.oldPath ||
                                (renameInfo.oldFileName && text.indexOf(renameInfo.oldFileName) !== -1)
                            ) {
                                $link.text(renameInfo.newPath);
                            }
                        }
                    }, this));
                },

                getUploadedRenameInfo: function (fileId) {
                    const normalizedFileId = String(fileId || '').trim();
                    if (!normalizedFileId || !Array.isArray(this._renamedFiles)) {
                        return null;
                    }

                    const found = this._renamedFiles.find(function (item) {
                        return item.type === 'uploaded' && item.fileId === normalizedFileId;
                    });

                    return found || null;
                },

                getTempRenameInfo: function (itemUid, tempPath) {
                    const normalizedItemUid = String(itemUid || '').trim();
                    const normalizedTempPath = String(tempPath || '').trim();

                    if ((!normalizedItemUid && !normalizedTempPath) || !Array.isArray(this._renamedFiles)) {
                        return null;
                    }

                    const found = this._renamedFiles.find(function (item) {
                        if (item.type !== 'temp') {
                            return false;
                        }

                        return (
                            (normalizedItemUid && String(item.itemUid || '').trim() === normalizedItemUid) ||
                            (normalizedTempPath && String(item.tempPath || '').trim() === normalizedTempPath)
                        );
                    });

                    return found || null;
                },

                getRenameInfoByItemUid: function (itemUid, preferredType) {
                    const normalizedItemUid = String(itemUid || '').trim();
                    if (!normalizedItemUid || !Array.isArray(this._renamedFiles)) {
                        return null;
                    }

                    for (let index = this._renamedFiles.length - 1; index >= 0; index--) {
                        const item = this._renamedFiles[index];

                        if (String(item.itemUid || '').trim() !== normalizedItemUid) {
                            continue;
                        }

                        if (preferredType && String(item.type || '').trim() !== preferredType) {
                            continue;
                        }

                        return item;
                    }

                    return null;
                },

                getRenameInfoForFileData: function (fileData) {
                    if (!fileData) {
                        return null;
                    }

                    if (fileData.type === 'uploaded' && fileData.fileId) {
                        const uploadedRenameInfo = this.getUploadedRenameInfo(fileData.fileId);
                        if (uploadedRenameInfo) {
                            return uploadedRenameInfo;
                        }
                    }

                    if (fileData.type === 'temp') {
                        const tempRenameInfo = this.getTempRenameInfo(fileData.itemUid, fileData.tempPath);
                        if (tempRenameInfo) {
                            return tempRenameInfo;
                        }

                        const tempRenameInfoByItemUid = this.getRenameInfoByItemUid(fileData.itemUid, 'temp');
                        if (tempRenameInfoByItemUid) {
                            return tempRenameInfoByItemUid;
                        }
                    }

                    if (fileData.itemUid) {
                        return this.getRenameInfoByItemUid(fileData.itemUid);
                    }

                    return null;
                },

                syncRenamedItemState: function ($itemWrapper) {
                    if (!$itemWrapper || !$itemWrapper.length) {
                        return;
                    }

                    const fileData = this.getFileData($itemWrapper);
                    if (!fileData) {
                        return;
                    }

                    const renameInfo = this.getRenameInfoForFileData(fileData);
                    if (!renameInfo || !renameInfo.newFileName) {
                        return;
                    }

                    if (fileData.type === 'temp' && fileData.$nameInput && fileData.$nameInput.length) {
                        const currentHiddenName = String(fileData.$nameInput.val() || '').trim();

                        if (currentHiddenName !== renameInfo.newFileName) {
                            fileData.$nameInput.val(renameInfo.newFileName);
                            fileData.$nameInput.attr('value', renameInfo.newFileName);
                        }
                    }

                    const currentDisplayedName = this.getDisplayedFileName($itemWrapper);
                    if (currentDisplayedName !== renameInfo.newFileName) {
                        this.updateDisplayedFileName($itemWrapper, renameInfo.newFileName);
                    }
                },

                syncRenamedItemsState: function () {
                    if (!$) {
                        return;
                    }

                    $('.adm-fileinput-item-wrapper[bx-bxu-item-id]').each(BX.delegate(function (_, element) {
                        this.syncRenamedItemState($(element));
                    }, this));
                },

                addRenameButton: function ($scope) {
                    if (!$) {
                        return;
                    }

                    const $panels = $scope && $scope.length
                        ? $scope.find('.adm-fileinput-item-panel')
                        : $('.adm-fileinput-item-panel');

                    $panels.each(BX.delegate(function (_, element) {
                        const $panel = $(element);
                        let $button = $panel.find('.ui-uf-file-edit-icon');

                        if (!$button.length) {
                            $button = $('<span class="ui-uf-file-edit-icon"></span>');
                            $panel.append($button);
                        }

                        if ($button.data('renameBound')) {
                            return;
                        }

                        $button.data('renameBound', true);
                        $button.on('click', BX.delegate(this.onRenameClick, this));
                    }, this));
                },

                onRenameClick: function (event) {
                    event.preventDefault();
                    event.stopPropagation();
                    event.stopImmediatePropagation();

                    const $itemWrapper = $(event.currentTarget).closest('[bx-bxu-item-id]');
                    const itemId = $itemWrapper.attr('bx-bxu-item-id');

                    if (!$itemWrapper.length || !itemId || !BX.UI || !BX.UI.EntitySelector || !BX.UI.EntitySelector.Dialog) {
                        return;
                    }

                    const dialog = new BX.UI.EntitySelector.Dialog({
                        context: 'userfield-context-' + itemId,
                        targetNode: event.currentTarget,
                        width: 400,
                        dropdownMode: true,
                        showAvatars: false,
                        hideByEsc: true,
                        compactView: true,
                        multiple: false,
                        enableSearch: true,
                        preload: true,
                        events: {
                            'Item:onSelect': BX.delegate(function (selectEvent) {
                                const selectedTitle = selectEvent.getData().item.title.text;
                                this.processRename($itemWrapper, selectedTitle);
                            }, this),

                            onFirstShow: function () {
                                BX.ajax.runAction('bit:userfieldextensions.Controller.UserFieldNamesController.loadDialogItems', {})
                                    .then(function (response) {
                                        ensureArray(response.data.tabs).forEach(function (tab) {
                                            dialog.addTab(tab);
                                        });

                                        const tabsAmount = dialog.getTabs().length;
                                        dialog.setHeight(tabsAmount < 6 ? 300 : 40 * tabsAmount);
                                        dialog.selectFirstTab();

                                        ensureArray(response.data.items).forEach(function (item) {
                                            dialog.addItem(item);
                                        });
                                    })
                                    .catch(function (error) {
                                        logAjaxError('loadDialogItems', error);
                                    });
                            },
                        },
                    });

                    dialog.show();
                },

                processRename: function ($itemWrapper, newBaseName) {
                    const fileData = this.getFileData($itemWrapper);

                    if (!fileData) {
                        logClientIssue('warning', 'Failed to determine file data for rename', {});
                        showAlert('Не удалось определить файл для переименования.', 'Ошибка');
                        return;
                    }

                    const newFileName = this.renameFile(fileData.fileName, newBaseName);
                    if (!newFileName || newFileName === fileData.fileName) {
                        return;
                    }

                    if (fileData.type === 'temp') {
                        this.renameTempFile(fileData, newFileName);
                        return;
                    }

                    if (fileData.type === 'uploaded') {
                        this.renameUploadedFile(fileData, newFileName);
                    }
                },

                getFileData: function ($itemWrapper) {
                    if (!$itemWrapper || !$itemWrapper.length) {
                        return null;
                    }

                    const itemUid = String($itemWrapper.attr('bx-bxu-item-id') || '');
                    const $hiddenInputs = $itemWrapper.find('input[type="hidden"]');

                    const $arrayNameInput = $hiddenInputs.filter(function () {
                        return /^FILES\[[^\]]+\]\[name\]$/i.test(this.name);
                    }).first();

                    if ($arrayNameInput.length) {
                        const $arrayTmpNameInput = $hiddenInputs.filter(function () {
                            return /^FILES\[[^\]]+\]\[tmp_name\]$/i.test(this.name);
                        }).first();

                        return {
                            type: 'temp',
                            $itemWrapper: $itemWrapper,
                            $nameInput: $arrayNameInput,
                            $tmpNameInput: $arrayTmpNameInput,
                            itemUid: itemUid,
                            tempPath: String($arrayTmpNameInput.val() || ''),
                            fileName: String($arrayNameInput.val() || this.getDisplayedFileName($itemWrapper) || ''),
                            fileId: null,
                        };
                    }

                    const $uploadedFileInput = $hiddenInputs.filter(function () {
                        return /^FILES\[[^\]]+\]$/i.test(this.name)
                            && /^\d+$/.test(String(this.value || '').trim());
                    }).first();

                    if ($uploadedFileInput.length) {
                        return {
                            type: 'uploaded',
                            $itemWrapper: $itemWrapper,
                            $idInput: $uploadedFileInput,
                            itemUid: itemUid,
                            fileId: String($uploadedFileInput.val() || '').trim(),
                            fileName: this.getDisplayedFileName($itemWrapper),
                        };
                    }

                    return null;
                },

                getDisplayedFileName: function ($itemWrapper) {
                    const $thumbName = $itemWrapper.find('.bx-bxu-thumb-name').first();
                    if ($thumbName.length) {
                        return $.trim($thumbName.text());
                    }

                    const $title = $itemWrapper.find('.container-doc-title').first();
                    if ($title.length) {
                        return $.trim($title.text());
                    }

                    return '';
                },

                updateDisplayedFileName: function ($itemWrapper, newFileName) {
                    const $thumbName = $itemWrapper.find('.bx-bxu-thumb-name').first();
                    if ($thumbName.length) {
                        $thumbName.text(newFileName);
                        return;
                    }

                    const $title = $itemWrapper.find('.container-doc-title').first();
                    if ($title.length) {
                        $title.text(newFileName);
                    }
                },

                renameTempFile: function (fileData, newFileName) {
                    if (!fileData.$nameInput || !fileData.$nameInput.length) {
                        logClientIssue('warning', 'Temporary file name input not found during rename', {
                            fileName: fileData && fileData.fileName ? fileData.fileName : ''
                        });
                        showAlert('Не найдено поле имени временного файла.', 'Ошибка');
                        return;
                    }

                    const oldFileName = String(fileData.fileName || '').trim();

                    fileData.$nameInput.val(newFileName);
                    fileData.$nameInput.attr('value', newFileName);

                    this.registerTooltipRename({
                        type: 'temp',
                        itemUid: fileData.itemUid,
                        tempPath: fileData.tempPath,
                        oldFileName: oldFileName,
                        newFileName: newFileName,
                        oldPath: '',
                        newPath: ''
                    });

                    this.syncRenamedItemState(fileData.$itemWrapper);
                    this.syncTooltipForItem(fileData.$itemWrapper, { requireHoveredItem: true });
                },

                renameUploadedFile: function (fileData, newFileName) {
                    if (!fileData.fileId) {
                        showAlert('Не найден ID загруженного файла.', 'Ошибка');
                        return;
                    }

                    runComponentAction('renameUploadedFile', {
                        fileId: fileData.fileId,
                        newFileName: newFileName,
                    })
                        .then(BX.delegate(function (response) {
                            const finalName = response && response.data && response.data.fileName
                                ? response.data.fileName
                                : newFileName;

                            const oldPath = response && response.data ? response.data.oldPath : '';
                            const newPath = response && response.data ? response.data.newPath : '';

                            this.updateDisplayedFileName(fileData.$itemWrapper, finalName);

                            this.registerTooltipRename({
                                type: 'uploaded',
                                fileId: fileData.fileId,
                                itemUid: fileData.itemUid,
                                oldFileName: fileData.fileName,
                                newFileName: finalName,
                                oldPath: oldPath,
                                newPath: newPath
                            });

                            this.syncRenamedItemState(fileData.$itemWrapper);
                            this.syncTooltipForItem(fileData.$itemWrapper);
                        }, this))
                        .catch(BX.delegate(function (error) {
                            logAjaxError('renameUploadedFile', error);

                            const message = error && error.errors && error.errors[0]
                                ? error.errors[0].message
                                : 'Не удалось переименовать загруженный файл.';

                            showAlert(message, 'Ошибка');
                        }, this));
                },

                renameFile: function (oldFileName, newBaseName) {
                    const normalizedOldFileName = String(oldFileName || '').trim();
                    const normalizedNewBaseName = String(newBaseName || '').trim();

                    if (!normalizedNewBaseName) {
                        return normalizedOldFileName;
                    }

                    const dotIndex = normalizedOldFileName.lastIndexOf('.');
                    if (dotIndex === -1) {
                        return normalizedNewBaseName;
                    }

                    return normalizedNewBaseName + normalizedOldFileName.slice(dotIndex);
                },

                normalizePath: function (path) {
                    const normalizedPath = String(path || '').trim();
                    if (!normalizedPath) {
                        return '';
                    }

                    try {
                        const url = new URL(normalizedPath, window.location.origin);
                        return decodeURIComponent(url.pathname);
                    } catch (error) {
                        try {
                            return decodeURIComponent(normalizedPath);
                        } catch (e) {
                            return normalizedPath;
                        }
                    }
                },

                registerTooltipRename: function (options) {
                    if (!options) {
                        return;
                    }

                    const renameInfo = {
                        type: String(options.type || '').trim(),
                        fileId: String(options.fileId || '').trim(),
                        itemUid: String(options.itemUid || '').trim(),
                        tempPath: String(options.tempPath || '').trim(),
                        oldFileName: String(options.oldFileName || '').trim(),
                        newFileName: String(options.newFileName || '').trim(),
                        oldPath: String(options.oldPath || '').trim(),
                        newPath: String(options.newPath || '').trim()
                    };

                    const isUploaded = renameInfo.type === 'uploaded';
                    const isTemp = renameInfo.type === 'temp';

                    if (!isUploaded && !isTemp) {
                        return;
                    }

                    if (!renameInfo.newFileName) {
                        return;
                    }

                    if (isUploaded && !renameInfo.fileId && !renameInfo.itemUid) {
                        return;
                    }

                    if (isTemp && !renameInfo.itemUid && !renameInfo.tempPath) {
                        return;
                    }

                    if (renameInfo.itemUid) {
                        this._renamedFiles = this._renamedFiles.filter(function (item) {
                            const sameItemUid = String(item.itemUid || '').trim() === renameInfo.itemUid;
                            if (!sameItemUid) {
                                return true;
                            }

                            return String(item.type || '').trim() === renameInfo.type;
                        });
                    }

                    const duplicateIndex = this._renamedFiles.findIndex(function (item) {
                        if (item.type !== renameInfo.type) {
                            return false;
                        }

                        if (isUploaded) {
                            return (
                                (renameInfo.fileId && item.fileId === renameInfo.fileId) ||
                                (renameInfo.itemUid && item.itemUid === renameInfo.itemUid)
                            );
                        }

                        return (
                            (renameInfo.itemUid && item.itemUid === renameInfo.itemUid) ||
                            (renameInfo.tempPath && item.tempPath === renameInfo.tempPath)
                        );
                    });

                    if (duplicateIndex !== -1) {
                        this._renamedFiles[duplicateIndex] = renameInfo;
                        return;
                    }

                    this._renamedFiles.push(renameInfo);
                },
            },

            avelana: {
                _avelanaDomain: 'omni-web-intlb.ad.uralsbyt.ru',
                _bxDomain: 'intranet.uralsbyt.ru',
                _requestId: null,
                _themeGroupSelect: null,
                _filesRequested: false,

                initialize: function (themeGroupSelect) {
                    this._themeGroupSelect = themeGroupSelect || BX('theme-group-select');

                    if (window.parent === window.self) {
                        return;
                    }

                    const referrer = document.referrer || '';
                    if (!referrer.includes(this._avelanaDomain) && !referrer.includes(this._bxDomain)) {
                        return;
                    }

                    bindSafe(window, 'message', this.parsePostMessage, this);
                    this.productChildReady();
                },

                productChildReady: function () {
                    window.parent.postMessage(
                        JSON.stringify({ action: 'ProductChildReady', payload: null }),
                        'https://' + this._avelanaDomain
                    );
                },

                parsePostMessage: function (event) {
                    const allowedOrigins = [
                        'https://' + this._avelanaDomain
                    ];

                    if (!event || typeof event.origin !== 'string' || !allowedOrigins.includes(event.origin)) {
                        return;
                    }

                    let messageData;
                    try {
                        messageData = typeof event.data === 'string' ? JSON.parse(event.data) : event.data;
                    } catch (error) {
                        logAjaxError('parsePostMessage: invalid JSON', error);
                        return;
                    }

                    const payload = messageData && messageData.payload;
                    if (!payload) {
                        console.error('Получен пустой postMessage.');
                        return;
                    }

                    if (payload.contactPersonsData) {
                        this.parseContactPersonData(payload.contactPersonsData);
                    }

                    const requestData = payload.requestData;
                    if (!requestData) {
                        logClientIssue('warning', 'Не удалось получить requestData из postMessage Avelana', {});
                        return;
                    }

                    const newRequestId = requestData.id || null;

                    if (this._requestId !== newRequestId) {
                        this._filesRequested = false;
                    }

                    this._requestId = newRequestId;
                    const requestIdInput = BX('avelana-request-id-input');
                    if (this._requestId && requestIdInput) {
                        requestIdInput.value = this._requestId;
                    }

                    const channelType = requestData.channelType;
                    const channelInput = BX('avelana-channel-id-input');
                    if (channelType && channelInput) {
                        channelInput.value = channelType;
                    }

                    const objectInfo = this.extractObjectInfo(payload);
                    if (!objectInfo.objectNumber || !objectInfo.objectType) {
                        logClientIssue('warning', 'Не удалось извлечь objectNumber/objectType из Avelana', {});
                        return;
                    }

                    this.getServiceCodeCheckboxes(objectInfo.objectNumber, objectInfo.objectType);
                    this.getAvailableThemeGroups(objectInfo.objectNumber, objectInfo.objectType);
                    this.getRegistrationField(objectInfo.objectNumber, objectInfo.objectType);
                    this.getObjectId(objectInfo.objectNumber, objectInfo.objectType);
                    this.tryDownloadFiles();
                },

                getSupportedObjectTypes: function () {
                    return ['ЕЛС', 'ЛС', 'ID', 'Номер договора'];
                },

                normalizeObjectType: function (rawType) {
                    const normalizedType = String(rawType || '').trim();

                    if (!normalizedType) {
                        return '';
                    }

                    return this.getSupportedObjectTypes().includes(normalizedType)
                        ? normalizedType
                        : '';
                },

                extractObjectNumberValue: function (rawValue) {
                    if (rawValue === null || typeof rawValue === 'undefined') {
                        return '';
                    }

                    if (typeof rawValue === 'string' || typeof rawValue === 'number') {
                        return String(rawValue).trim();
                    }

                    if (typeof rawValue !== 'object') {
                        return '';
                    }

                    const nestedCandidates = [
                        rawValue.value,
                        rawValue.displayValue,
                        rawValue.text,
                        rawValue.number,
                    ];

                    for (let i = 0; i < nestedCandidates.length; i++) {
                        const extractedValue = this.extractObjectNumberValue(nestedCandidates[i]);

                        if (extractedValue) {
                            return extractedValue;
                        }
                    }

                    return '';
                },

                findObjectInfoInFields: function (fields) {
                    if (!Array.isArray(fields)) {
                        return { objectNumber: '', objectType: '' };
                    }

                    for (let i = 0; i < fields.length; i++) {
                        const objectField = fields[i];
                        const objectType = this.normalizeObjectType(objectField && objectField.fieldName);

                        if (!objectType) {
                            continue;
                        }

                        const objectNumber = this.extractObjectNumberValue(objectField && objectField.value);

                        // Если тип нашли, но номер пустой — продолжаем искать дальше
                        if (!objectNumber) {
                            continue;
                        }

                        return {
                            objectNumber: objectNumber,
                            objectType: objectType,
                        };
                    }

                    return { objectNumber: '', objectType: '' };
                },

                findObjectInfoInPayload: function (node) {
                    if (!node) {
                        return { objectNumber: '', objectType: '' };
                    }

                    if (Array.isArray(node)) {
                        for (let i = 0; i < node.length; i++) {
                            const foundInArray = this.findObjectInfoInPayload(node[i]);

                            if (foundInArray.objectNumber && foundInArray.objectType) {
                                return foundInArray;
                            }
                        }

                        return { objectNumber: '', objectType: '' };
                    }

                    if (typeof node !== 'object') {
                        return { objectNumber: '', objectType: '' };
                    }

                    const directType = this.normalizeObjectType(node.fieldName);
                    if (directType) {
                        const directNumber = this.extractObjectNumberValue(node.value);

                        if (directNumber) {
                            return {
                                objectNumber: directNumber,
                                objectType: directType,
                            };
                        }
                    }

                    const keys = Object.keys(node);

                    for (let i = 0; i < keys.length; i++) {
                        const foundInChild = this.findObjectInfoInPayload(node[keys[i]]);

                        if (foundInChild.objectNumber && foundInChild.objectType) {
                            return foundInChild;
                        }
                    }

                    return { objectNumber: '', objectType: '' };
                },

                extractObjectInfo: function (payload) {
                    const objectFields = payload && payload.serviceSessionData && payload.serviceSessionData.serviceObject
                        ? payload.serviceSessionData.serviceObject.fields
                        : null;

                    // 1. Сначала пытаемся найти объект там, где он приходил раньше
                    const objectInfoFromFields = this.findObjectInfoInFields(objectFields);

                    if (objectInfoFromFields.objectNumber && objectInfoFromFields.objectType) {
                        return objectInfoFromFields;
                    }

                    // 2. Если там не нашли, то рекурсивно обходим payload
                    const objectInfoFromPayload = this.findObjectInfoInPayload(payload);

                    if (objectInfoFromPayload.objectNumber && objectInfoFromPayload.objectType) {
                        return objectInfoFromPayload;
                    }

                    return {
                        objectNumber: '',
                        objectType: '',
                    };
                },

                getCurrentRequestId: function () {
                    const requestIdInput = BX('avelana-request-id-input');
                    const rawRequestId = this._requestId || (requestIdInput ? requestIdInput.value : '');
                    const requestId = parseInt(rawRequestId, 10);

                    return requestId > 0 ? requestId : 0;
                },

                refreshDocuments: function () {
                    const requestId = this.getCurrentRequestId();

                    if (!requestId) {
                        return Promise.reject(new Error('Не найден ID обращения Avelana. Сначала форма должна получить данные из Avelana.'));
                    }

                    return this.getAvelanaAccessToken()
                        .then(BX.delegate(function (accessToken) {
                            if (!accessToken) {
                                throw new Error('Не удалось получить access token Avelana.');
                            }

                            return runComponentAction('downloadAvelanaFiles', {
                                requestId: requestId,
                                accessToken: accessToken,
                            });
                        }, this))
                        .then(BX.delegate(function (response) {
                            const fileIds = ensureArray(response.data);
                            return this.renderPreloadedFiles(fileIds);
                        }, this));
                },

                clearDocuments: function () {
                    return this.renderPreloadedFiles([]);
                },

                tryDownloadFiles: function () {
                    if (this._filesRequested || !this._requestId) {
                        return;
                    }

                    this._filesRequested = true;

                    this.getAvelanaAccessToken()
                        .then(BX.delegate(function (accessToken) {
                            if (!accessToken) {
                                return;
                            }

                            this.getAvelanaFiles(this._requestId, accessToken);
                        }, this))
                        .catch(BX.delegate(function (error) {
                            this._filesRequested = false;
                            logAjaxError('getAvelanaAccessToken', error);
                        }, this));
                },

                parseContactPersonData: function (contactPersonsData) {
                    if (!Array.isArray(contactPersonsData)) {
                        return;
                    }

                    const container = BX('contact-persons-data-div');
                    if (!container) {
                        return;
                    }

                    clearNode(container);
                    const fragment = document.createDocumentFragment();

                    contactPersonsData.forEach(function (contactPersonData) {
                        const externalId = contactPersonData && contactPersonData.externalId;
                        if (!externalId) {
                            return;
                        }

                        const input = BX.create('input', {
                            props: {
                                name: 'contact-person-ids[]',
                                type: 'hidden',
                                id: 'contact-person-id-' + externalId,
                                value: externalId,
                            },
                        });

                        fragment.appendChild(input);
                    });

                    BX.append(fragment, container);
                    BX.onCustomEvent('onAjaxSuccess');
                },

                getServiceCodeCheckboxes: function (objectNumber, objectType) {
                    if (!objectNumber || !objectType) {
                        logClientIssue('warning', 'getServiceCodeCheckboxes called without required params', {
                            objectNumber: objectNumber,
                            objectType: objectType
                        });
                        return;
                    }

                    const principalCheckboxesDiv = BX('principal-checkboxes-div');
                    if (!principalCheckboxesDiv) {
                        return;
                    }

                    clearNode(principalCheckboxesDiv);
                    principalCheckboxesDiv.classList.remove(INVALID_CHECKBOX_GROUP_CLASS);

                    runComponentAction('getServiceCodes', {
                        objectNumber: objectNumber,
                        objectType: objectType,
                    })
                        .then(function (response) {
                            if (!Array.isArray(response.data) || !response.data.length) {
                                showAlert('Не удалось найти коды услуг по выбранному объекту обслуживания.', 'Ошибка');
                                return;
                            }

                            const fragment = document.createDocumentFragment();

                            response.data.forEach(function (serviceCode) {
                                const checkboxId = 'principal_' + serviceCode.id;
                                const wrapper = BX.create('div', {
                                    props: { className: 'form-check form-check-inline' },
                                    html:
                                        '<input name="principals[]" class="form-check-input ' + RESETTABLE_FIELD_CLASS + '" type="checkbox" id="' + escapeHtml(checkboxId) + '" value="' + escapeHtml(serviceCode.company) + '" disabled>' +
                                        '<label class="form-check-label" for="' + escapeHtml(checkboxId) + '">' + escapeHtml(serviceCode.name) + '</label>',
                                });
                                fragment.appendChild(wrapper);
                            });

                            BX.append(fragment, principalCheckboxesDiv);
                            BX.onCustomEvent('onAjaxSuccess');

                            bindSafe(BX('principal_120'), 'change', function (event) {
                                if (event.target.checked && BX.EnergouchetService) {
                                    BX.EnergouchetService.main();
                                }
                            }, this);
                        })
                        .catch(function (error) {
                            logAjaxError('getServiceCodes', error);
                            showAlert('Не удалось получить коды услуг.', 'Ошибка');
                        });
                },

                getAvelanaAccessToken: function () {
                    const url = 'https://' + this._avelanaDomain + '/webclient/Tokens/GetCurrentAccessToken';

                    return fetch(url, { credentials: 'include' })
                        .then(function (response) {
                            if (!response.ok) {
                                throw new Error('Сетевой ответ не успешный');
                            }

                            return response.text();
                        });
                },

                getAvelanaFiles: function (requestId, accessToken) {
                    if (!requestId || !accessToken) {
                        return;
                    }

                    runComponentAction('downloadAvelanaFiles', {
                        requestId: requestId,
                        accessToken: accessToken,
                    })
                        .then(BX.delegate(function (response) {
                            const fileIds = ensureArray(response.data);

                            if (!fileIds.length) {
                                return;
                            }

                            return this.renderPreloadedFiles(fileIds);
                        }, this))
                        .catch(BX.delegate(function (error) {
                            this._filesRequested = false;

                            logAjaxError('downloadAvelanaFiles/renderPreloadedFiles', error);

                            const message = error && error.errors && error.errors[0]
                                ? error.errors[0].message
                                : (error && error.message ? error.message : 'Не удалось подгрузить файлы на форму.');

                            showAlert(message, 'Ошибка');
                        }, this));
                },

                getAvailableThemeGroups: function (objectNumber, objectType) {
                    runComponentAction('getAvailableThemeGroups', {
                        objectNumber: objectNumber,
                        objectType: objectType,
                    })
                        .then(BX.delegate(function (response) {
                            setSelectOptions(this._themeGroupSelect, response.data, 'Выбрать...');
                            autoSelectSingleOption(this._themeGroupSelect);
                        }, this))
                        .catch(function (error) {
                            logAjaxError('getAvailableThemeGroups', error);
                        });
                },

                getRegistrationField: function (objectNumber, objectType) {
                    runComponentAction('getRegistrationField', {
                        objectNumber: objectNumber,
                        objectType: objectType,
                    })
                        .then(function (response) {
                            if (!response.data) {
                                return;
                            }

                            const existing = BX('registration-field-row');
                            if (existing && existing.parentNode) {
                                existing.parentNode.removeChild(existing);
                            }

                            const isDenialField = Number(response.data) === 124;
                            const wrapper = BX.create('div', {
                                props: {
                                    className: 'row',
                                    id: 'registration-field-row',
                                },
                                html:
                                    '<div class="col-md-4 order-md-1">' +
                                    '<div class="mb-3">' +
                                    '<label for="' + (isDenialField ? 'denial-of-registration-in-the-pa' : 'registration-in-a-new-pa') + '-input">' +
                                    (isDenialField ? 'Отказ от регистрации в ЛК' : 'Регистрация в новом ЛК') +
                                    '</label>' +
                                    '</div>' +
                                    '</div>' +
                                    '<div class="col-md-8 order-md-2 mb-3">' +
                                    '<div class="form-check form-check-inline">' +
                                    '<input name="' + (isDenialField ? 'denial-of-registration-in-the-pa' : 'registration-in-a-new-pa') + '" class="form-check-input ' + RESETTABLE_FIELD_CLASS + '" type="checkbox" id="' + (isDenialField ? 'denial-of-registration-in-the-pa' : 'registration-in-a-new-pa') + '-input">' +
                                    '</div>' +
                                    '</div>',
                            });

                            const anchor = BX('applied-after-auto-informing-div');
                            if (anchor && anchor.parentNode) {
                                anchor.parentNode.insertBefore(wrapper, anchor.nextSibling);
                            }
                        })
                        .catch(function (error) {
                            logAjaxError('getRegistrationField', error);
                        });
                },

                getObjectId: function (objectNumber, objectType) {
                    runComponentAction('getObjectId', {
                        objectNumber: objectNumber,
                        objectType: objectType,
                    })
                        .then(function (response) {
                            if (!response.data || !BX.EnergouchetService) {
                                return;
                            }

                            BX.EnergouchetService.companyId = response.data;
                            BX.EnergouchetService.main();
                        })
                        .catch(function (error) {
                            logAjaxError('getObjectId', error);
                        });
                },

                renderPreloadedFiles: function (fileIds) {
                    const normalizedFileIds = ensureArray(fileIds)
                        .map(function (fileId) {
                            return parseInt(fileId, 10);
                        })
                        .filter(function (fileId) {
                            return fileId > 0;
                        });

                    const container = BX('file-input-container');

                    return new Promise(function (resolve, reject) {
                        if (!container) {
                            reject(new Error('Не найден контейнер блока загрузки файлов.'));
                            return;
                        }

                        runComponentAction('renderFileInput', {
                            fileIds: normalizedFileIds,
                        }).then(function (response) {
                            try {
                                const html = response && response.data ? response.data.html : '';

                                if (!html) {
                                    reject(new Error('Сервер не вернул HTML блока файлов.'));
                                    return;
                                }

                                replaceNodeHtml(container, html);

                                try {
                                    BX.onCustomEvent('onAjaxSuccess');
                                    BX.onCustomEvent('onQueueIsChanged');
                                } catch (eventError) {
                                    logAjaxError('renderPreloadedFiles.postRenderEvents', eventError);
                                }

                                resolve(response);
                            } catch (e) {
                                reject(e);
                            }
                        }, function (error) {
                            reject(error);
                        });
                    });
                },
            },
        };

        singleWindow.RegistrationForm.create = function (messages) {
            const self = new singleWindow.RegistrationForm();

            self.initialize(messages);
            self.filePreview.initialize();
            self.renamingFiles.initialize();
            self.avelana.initialize(self._themeGroupSelect);

            if (BX.AdditionalThemesList && self._additionalThemesInput) {
                BX.AdditionalThemesList.targetInput = self._additionalThemesInput;
                self._additionalThemesInput.onclick = BX.AdditionalThemesList.onInputClick || noop;
            }

            return self;
        };
    }

    if (BX.AdditionalThemesList) {
        BX.AdditionalThemesList.writeResultToInput = function () {
            const themesTree = $('#themesTree');
            if (!$ || !themesTree.length) {
                return;
            }

            const selectedThemes = themesTree.jstree('get_checked', true);
            const selectedValues = selectedThemes.map(function (theme) {
                return theme.text;
            }).reverse();

            const targetInput = BX.AdditionalThemesList && BX.AdditionalThemesList.targetInput
                ? BX.AdditionalThemesList.targetInput
                : null;

            if (targetInput) {
                targetInput.value = selectedValues.join(BX.AdditionalThemesList.themesSeparator || ', ');
            }

            if (BX.AdditionalThemesList.popupSelect) {
                BX.AdditionalThemesList.popupSelect.close();
                BX.AdditionalThemesList.popupSelect.destroy();
            }
        };
    }

    if (BX.EnergouchetService) {
        BX.EnergouchetService.companyId = null;
        BX.EnergouchetService.themeId = null;
        BX.EnergouchetService.main = function () {
            if (BX.EnergouchetService.companyId === null || BX.EnergouchetService.themeId === null) {
                return;
            }

            BX.EnergouchetService.getFreeDate(BX.EnergouchetService.themeId, BX.EnergouchetService.companyId)
                .then(function (freeDate) {
                    if (!freeDate || freeDate.error || freeDate.errorDates) {
                        return;
                    }

                    const dates = Array.isArray(freeDate.dates) ? freeDate.dates : [];
                    if (!dates.length) {
                        return;
                    }

                    BX.EnergouchetService.showCalendar(freeDate);
                })
                .catch(function (error) {
                    logAjaxError('EnergouchetService.getFreeDate', error);
                });
        };

        BX.EnergouchetService.getFreeDate = async function (themeId, companyId) {
            const response = await fetch('/local/lib/ajax/EnergouchetAjax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json;charset=utf-8',
                },
                body: JSON.stringify({
                    theme: themeId,
                    companyID: companyId,
                }),
            });

            if (!response.ok) {
                throw new Error('Не удалось получить свободные даты.');
            }

            return response.json();
        };

        BX.EnergouchetService.save = function () {
            const workDate = document.querySelector('#input-opt');
            if (!workDate) {
                return;
            }

            if (workDate.value !== '' && !isNaN(Number(workDate.value))) {
                if (typeof this.checkField === 'function') {
                    this.checkField();
                }
                return;
            }

            let puNum = '';
            let puPosition = '';
            const puRow = document.querySelector('.pu-row');

            if (puRow && !puRow.classList.contains('disable-popup-el')) {
                const elPu = document.querySelector('.pu-num');
                if (elPu && elPu.value) {
                    puNum = elPu.selectedOptions && elPu.selectedOptions[0] ? elPu.selectedOptions[0].text : '';
                    puPosition = elPu.value;
                }
            }

            const dataRabotInput = BX('datarabotpu-input');
            const guidInput = BX('guidpozitsiyadialog-input');
            const puNumberInput = BX('nomerpudialog-input');

            if (dataRabotInput) {
                dataRabotInput.value = workDate.value;
            }
            if (guidInput) {
                guidInput.value = puPosition;
            }
            if (puNumberInput) {
                puNumberInput.value = puNum;
            }

            if (calendarEnergouchetFreeDate && typeof calendarEnergouchetFreeDate.Close === 'function') {
                calendarEnergouchetFreeDate.Close();
            }
        };
    }
})(window, window.BX, window.jQuery);