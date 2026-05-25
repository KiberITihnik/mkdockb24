const VerifyContact = BX.namespace('VerifyContact');

function loadCSS(url) {
    const link = document.createElement('link');
    link.rel = 'stylesheet';
    link.href = url;
    document.head.appendChild(link);
}

function loadScript(url, callback) {
    const script = document.createElement('script');
    script.src = url;
    script.onload = callback;
    document.head.appendChild(script);
}

const filesToLoad = [
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/jsgrid/jsgrid.js',
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/jsgrid/i18n/jsgrid-ru.js',
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/jsgrid/jsgrid.min.css',
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/jsgrid/jsgrid-theme.min.css',
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/select2/js/select2.full.min.js',
    '/local/components/bit/reducing_labor_costs/templates/.default/assets/select2/css/select2.min.css',
];

function loadFiles(index) {
    if (index < filesToLoad.length) {
        const file = filesToLoad[index];
        if (file.endsWith('.js')) {
            loadScript(file, function () {
                loadFiles(index + 1);
            });
        } else if (file.endsWith('.css')) {
            loadCSS(file);
            loadFiles(index + 1);
        } else {
            loadFiles(index + 1);
        }
    }
}

loadFiles(0);

VerifyContact.ajaxUrl = '/local/lib/ajax/verifyMultiFieldsContact/addVerifyDealCardAjax.php';
VerifyContact.ajaxUrlPostContacts = '/local/lib/ajax/verifyMultiFieldsContact/getContactsForSearch.php';
VerifyContact.userFieldVerify = 'UF_CRM_ADDITIONAL_PHONES';
VerifyContact.userFieldEmailClient = 'UF_CRM_1616747432915';
VerifyContact.userFieldPhoneClient = 'UF_CRM_1616509023760';
VerifyContact.themesSeparator = ';';
VerifyContact.targetInput = null;
VerifyContact.dealModeView = true;

const VERIFY = [
    {Name: "Верифицирован", Id: 1},
    {Name: "Не верифицирован", Id: 0},
];
let addNewClient;
let allUpdatedThemes = [];
let result = [];
let foundElements = [];
let allThemes = [];
let companyId = '';
let dealId1 = '';
let deleteThemes = [];
let contactsArray = [];

let contactClientRefusedId = [{"contactId":"4287072"}];

VerifyContact.main = function () {
    VerifyContact.setCurrentDealMode();
    BX.addCustomEvent('OnIframeBeforeGetValue', function () {                                               // deal Add
        if (!VerifyContact.targetInput) VerifyContact.setTargetInput(null);
    });
    BX.addCustomEvent('onAjaxSuccessFinish', function (eventObject) { // deal Update
        VerifyContact.setTargetInput(eventObject);
    });
}

VerifyContact.setCurrentDealMode = function () {
    const location = document.location.href;
    if (location.includes('crm/deal/details/0/')) {
        VerifyContact.dealModeView = false;
    }
}

VerifyContact.setTargetInput = function (eventObject) {
    if (eventObject) {
        VerifyContact.targetInput = VerifyContact.getTargetInput();

        if (!VerifyContact.targetInput) return;

        if (AdditionalThemesList.targetInput) {
            AdditionalThemesList.targetInput.setAttribute("readonly", "readonly");
        }

        VerifyContact.targetInput.onclick = VerifyContact.onInputClick;
    }
}
VerifyContact.getTargetInput = function ()
{
    const fieldButton = document.querySelector(`.ui-entity-editor-content-block[data-cid="${VerifyContact.userFieldVerify}"]`);

    if (fieldButton) {
        const targetButton = fieldButton.querySelector('#btnContactsField');
        if (!targetButton) {
            const button = document.createElement('button');
            button.textContent = 'Верификация контактов';
            button.className = 'ui-btn ui-btn-primary';
            button.id = 'btnContactsField';
            button.type = 'button';
            button.setAttribute('role', 'button');

            fieldButton.insertBefore(button, fieldButton.firstChild);
        }

        return targetButton;
    }
}

VerifyContact.getEntityId = function () {
    const url = window.location.href;
    let entity = {};

    const companyIdMatch = url.match(/company_id=([^&]*)/);
    if (companyIdMatch) {
        entity.companyId = companyIdMatch[1];
        companyId = companyIdMatch[1];
    }

    const parentIdMatch = url.match(/parentId=([^&]*)/);
    if (parentIdMatch) {
        entity.elsId = parentIdMatch[1];
        companyId = parentIdMatch[1];
    }

    const patternDealId = /crm\/deal\/details\/(\d+)\//;
    const matchDealId = url.match(patternDealId);

    if (matchDealId) {
        entity.dealId = matchDealId[1];
        dealId1 = matchDealId[1];
    }

    return entity;
}

VerifyContact.onInputClick = function () {
    const entity = VerifyContact.getEntityId();

    if (entity.companyId || entity.elsId || entity.dealId) {
        VerifyContact.getListValues(entity);
    } else {
        console.warn("Не найден companyId или elsId или dealId" );
    }
}

VerifyContact.getListValues = function (entity) {
    const element = document.querySelector('#btnContactsField');
    const loader = BX.showWait(element);

    BX.ajax.post(
        VerifyContact.ajaxUrl,
        {
            action: 'getList',
            ...entity,
            sessid: BX.bitrix_sessid(),
        },
        function (result) {
            BX.closeWait(element, loader);

            if (result.length > 0) {
                allThemes = Array.from(JSON.parse(result));
            } else {
                allThemes = [];

            }
            allThemes.push(...allUpdatedThemes);
            VerifyContact.showPopupSelect(allThemes);
        }
    );
}

VerifyContact.showPopupSelect = function (allThemes) {
    if (VerifyContact.popupSelect) {
        VerifyContact.popupSelect.close();
        VerifyContact.popupSelect.destroy();
    }
    VerifyContact.popupSelect = new BX.PopupWindow(
        'additionalPhones_popupselect',
        null,
        {
            width: '100vw',
            height: document.documentElement.clientHeight,
            closeByEsc: true,
            closeIcon: false,
            overlay: {
                opacity: 50,
                backgroundColor: '#000'
            },
            titleBar: 'Выберите перечень необходимых номеров контактов',
            content: BX.create(
                'div',
                {
                    html: VerifyContact.createThemesList()
                }
            ),
            buttons: [
                new BX.PopupWindowButton({
                    text: 'ВЫБРАТЬ',
                    className: 'popup-window-button-accept',
                    events: {
                        click: function () {
                            const gridData = $('#tableContacts').jsGrid("option", "data");
                            const filteredData = gridData.filter((item) => {
                                return !!(item.Checkbox || gridData.some(el => el.ID === item.ID && el.Checkbox));
                            });

                            if (VerifyContact.validateContact(filteredData)) {
                                return;
                            }

                            let emailValuesClient = concatenateValues(filteredData, 'EMAIL');
                            let phoneValuesClient = concatenateValues(filteredData, 'PHONE');

                            const emailInput = document.querySelector(`input[name="${VerifyContact.userFieldEmailClient}"]`);
                            if (emailInput && emailValuesClient) {
                                emailInput.value = emailValuesClient;
                            }

                            const phoneInput = document.querySelector(`input[name="${VerifyContact.userFieldPhoneClient}"]`);
                            if (phoneInput && phoneValuesClient) {
                                phoneInput.value = phoneValuesClient;
                            }

                            const filteredPhoneNumbers = filteredData.map(item => item.ID);
                            const matchedElements = deleteThemes.filter(item => {
                                return typeof item.ID === 'string' && filteredPhoneNumbers.includes(item.ID);
                            });

                            const deleteRowsData = matchedElements.filter(item => !filteredData.includes(item));

                            if (filteredData.length === 0) {
                                this.setClassName('.ui-btn-danger-dark');
                                return;
                            }
                            BX.ajax.post(
                                VerifyContact.ajaxUrl,
                                {
                                    action: 'sendData',
                                    companyId: companyId,
                                    dealId: dealId1,
                                    data: filteredData,
                                    deleteRowsData: deleteRowsData,
                                    sessid: BX.bitrix_sessid(),
                                },
                                function(result) {
                                    const parsedData = JSON.parse(result);
                                    contactsArray = [];
                                    contactsArray = parsedData['ROWS'];
                                    const dataArray = parsedData['IDS'].map(item => ({
                                        name: item.name.trim(),
                                        contactId: item.contactId
                                    }));

                                    //при создании
                                    const jsonField = document.querySelector(`input[name="${VerifyContact.userFieldVerify}"]`);
                                    if (jsonField){
                                        jsonField.value = JSON.stringify(dataArray);
                                    }
                                }
                            );
                            VerifyContact.popupSelect.close();

                            const button = document.getElementById('btnContactsField');
                            if (button) {
                                button.textContent = 'КОНТАКТ ВЫБРАН';
                                button.className = 'ui-btn ui-btn-success';
                            }
                        }
                    }
                }),
                new BX.PopupWindowButton({
                    text: 'Отказался предоставить контакт',
                    className: 'ui-btn ui-btn-primary',
                    events: {
                        click: function () {
                            const jsonValue = JSON.stringify(contactClientRefusedId);
                            const jsonField = document.querySelector(`input[name="${VerifyContact.userFieldVerify}"]`).value = jsonValue;
                            const phoneFieldClient = document.querySelector(`input[name="${VerifyContact.userFieldPhoneClient}"]`).value = '+79000000000';
                            VerifyContact.popupSelect.close();

                            const button = document.getElementById('btnContactsField');
                            if (button) {
                                button.textContent = 'Отказался предоставить контакт';
                                button.className = 'ui-btn ui-btn-secondary';
                            }
                        }
                    }
                }),
            ],
            events: {
                onPopupShow: function () {
                    VerifyContact.createTable(allThemes);
                    VerifyContact.targetInput.setAttribute("disabled", "disable");
                    document.body.style.overflow = 'hidden';
                },
                onPopupClose: function () {
                    VerifyContact.targetInput.removeAttribute("disabled");
                    document.body.style.overflow = '';
                }
            }
        }
    );

    VerifyContact.popupSelect.show();
}

VerifyContact.createThemesList = function () {
    return '<div id="tableContacts" class="jsgrid"></div>';
};

//валидация контакта при нажатии на "ВЫБРАТЬ"
VerifyContact.validateContact = function (filteredData) {
    let hasInvalidContacts = false;
    for (const item of filteredData) {
        if (!VerifyContact.isContactValueValid(item.VALUE) && item.TYPE_ID === "PHONE" && item.Checkbox === true) {
            hasInvalidContacts = true;
            VerifyContact.showBitrixMessageBox(
                '⚠️ВЫБРАНЫ НЕВАЛИДНЫЕ НОМЕРА ТЕЛЕФОНОВ!!!⚠️ <br>' +
                'Валидные форматы: <br>' +
                '+7 (999) 999-99-99 <br>' +
                '79999999999 <br>' +
                '8(987)9999999'
            );
            break;
        }
    }


    if (hasInvalidContacts) {
        $('#tableContacts').jsGrid("option", "rowClass", function(item) {
            if (!VerifyContact.isContactValueValid(item.VALUE) && item.TYPE_ID === "PHONE" && item.Checkbox === true) {
                return "invalid-contact-row";
            }

            const rows = document.querySelectorAll('.invalid-contact-row');
            rows.forEach(row => {
                const cells = row.querySelectorAll('.jsgrid-cell');
                cells.forEach(cell => {
                    cell.style.setProperty('background-color', '#ffd7d7', 'important');
                });
            });
            return "";
        });

        return true;
    }
    return false;
};

VerifyContact.isContactValueValid = function (value) {
    const regexp = /^\s?(\+\s?7|7|8)([- ()]*\d){10}(?:\s.*)?$/;

    if (regexp.test(value)) {
        const cleaned = value.replace(/[^0-9()]/g, '');

        if (cleaned === "()" || cleaned === "") {
            console.log(value);
        }
        return true;
    }

    return false;
}

VerifyContact.showBitrixMessageBox = function (message) {
    BX.UI.Dialogs.MessageBox.show({
        message: message,
        buttons: BX.UI.Dialogs.MessageBoxButtons.OK,
        popupOptions: {
            bindElement: BX("yesnocancel"),
            offsetLeft: 20,
            closeIcon: true,
        }
    });
}

VerifyContact.createTable = function (allThemes, addNewClient) {
    const newThemes = [];
    deleteThemes = [];

    if (addNewClient) {
        allThemes.push(...addNewClient);
    }

    allThemes.forEach(theme => {
        theme.FIELD_MULTI.forEach(field => {
            const verifyValue = (field.VERIFY === "1") ? 1 : (field.VERIFY === "0" || field.VERIFY === null) ? 0 : field.VERIFY;
            if (field.VALUE !== undefined && field.VALUE !== null && field.VALUE !== '') {
                const newTheme = {
                    ID: theme.ID,
                    NAME: theme.VALUE,
                    TYPE_ID: field.TYPE_ID,
                    VALUE: field.VALUE,
                    VERIFY: verifyValue
                };

                if (field.TYPE_ID === 'PHONE') {
                    newTheme.ID_PHONE = field.ID;
                } else if (field.TYPE_ID === 'EMAIL') {
                    newTheme.ID_EMAIL = field.ID;
                }
                delete newTheme.Checkbox;

                deleteThemes.push(newTheme)
                newThemes.push(newTheme);
            }
        });
    });

    $('#tableContacts').css('height', '100%');
    $('#tableContacts').jsGrid({
        width: '100%',
        height: '100%',
        filtering: false,
        editing: true,
        sorting: true,
        paging: false,
        pageSize: 100,
        confirmDeleting: false,
        data: newThemes,
        noDataContent: 'Нет контактов связанных с обьектом☹️',
        fields: [
            {
                name: 'ID',
                type: 'text',
                width: 70,
                title: 'ID контакта',
                editing: false,
                filtering: false,
                sorting: true
            },
            {
                name: 'NAME',
                type: 'text',
                width: 150,
                title: 'ФИО',
                editing: true,
                sorting: true,
                sorter: "string",
                filtering: true
            },
            {name: 'VALUE', type: 'text', width: 150, title: 'Контакт', filtering: false},
            {
                name: 'VERIFY',
                type: 'select',
                items: VERIFY,
                valueField: 'Id',
                textField: 'Name',
                title: 'Верификация',
                filtering: false
            },
            {
                name: 'Checkbox',
                type: 'checkbox',
                title: 'Выберите нужный контакт для фиксирования в обращении',
                filtering: false
            },
            {type: 'control', editButton: true, deleteButton: true, clearFilterButton: true, modeSwitchButton: true}
        ],
        //обновление всех строк с одинаковым ID при изменении NAME
        onItemUpdated: function (args) {
            if (args.item.NAME !== args.previousItem.NAME) {
                const gridData = $('#tableContacts').jsGrid("option", "data");
                gridData.forEach(function (item) {
                    if (item.ID === args.item.ID && item.NAME !== args.item.NAME) {
                        item.NAME = args.item.NAME;
                    }
                });
                $('#tableContacts').jsGrid("option", "data", gridData);
            }
        },
    });

    //сохранение галок чекбоксов при открытии\закрытии таблицы
    contactsArray.forEach(contact => {
        const contactsToCheck = newThemes.filter(theme => theme.ID === contact.ID && theme.VALUE === contact.VALUE);  // Фильтруем по ID и VALUE

        contactsToCheck.forEach(contactToCheck => {
            if (!contact.hasOwnProperty('Checkbox') && contactToCheck.hasOwnProperty('Checkbox')) {
                delete contactToCheck.Checkbox;
            }

            if (contact.Checkbox) {
                contactToCheck.Checkbox = true;
                $('#tableContacts').jsGrid("updateItem", contactToCheck);
            }
        });
    });
    $("#tableContacts").jsGrid("sort", {field: "NAME", order: "asc"});


    if (!addNewClient) {
        const addContactButton = '<button class="ui-btn ui-btn-success" onclick="VerifyContact.addParticipantPopup()">Добавить участника</button>'
        const buttonsDiv = $('<div class="buttons-div" style="margin-top: 20px"></div>');

        buttonsDiv.append(addContactButton);
        $('#tableContacts').after(buttonsDiv);
    }
};
VerifyContact.createParticipant = function () {
    let html = '<div id="createParticipant">';
    html += '<div id="searchParticipant" style="display: flex; justify-content: space-between; margin-bottom: 15px">';
    html += '<div class="crm-entity-widget-content-search-row" style="width: 100%;"><div class="crm-entity-widget-content-search-inner" style="display: flex; justify-content: space-between; margin-bottom: 15px">';
    html += '<div class="crm-entity-widget-content-search-box" style="width: 100%;">';
    html += '<div class="crm-entity-widget-img-box crm-entity-widget-img-contact"></div>';
    html += '<input type="text" name="search" id="search_text" placeholder="Имя контакта, телефон или e-mail" class="crm-entity-widget-content-input crm-entity-widget-content-search-input" autocomplete="nope" oninput="VerifyContact.handleSearchInputChange(event)">';
    html += '<div class="crm-entity-widget-badge"></div>';
    html += '<div class="crm-entity-widget-btn-edit"></div>';
    html += '<div class="crm-entity-widget-btn-select" title="Выбрать другой контакт"></div>';
    html += '<div class="ui-ctl-after ui-ctl-icon-loader" style="display: none; right: 15px"></div>';
    html += '<div class="crm-entity-widget-content-dropdown-list" style="position: absolute; z-index: 10; background-color: white; width: 100%;"></div>';
    html += '</div></div></div>';
    html += '</div>';
    html += '<div id="cardContact"></div>';
    html += '<span class="crm-entity-widget-actions-btn-add" onclick="VerifyContact.addSearchRow()">Добавить еще участника</span>';
    html += '</div>';

    return html;
}
VerifyContact.searchInArray = function (char, inputElement) {
    const searchRow = inputElement.closest('.crm-entity-widget-content-search-row');
    const loader = searchRow.querySelector('.ui-ctl-icon-loader');
    loader.style.display = 'block';
    BX.ajax.post(
        VerifyContact.ajaxUrlPostContacts,
        {
            char: char,
            sessid: BX.bitrix_sessid(),
        },
        function (result) {
            loader.style.display = 'none';
            const myArray = JSON.parse(result).map(item => ({
                id: item.ID,
                name: item.FULL_NAME,
                phones: item.FIELD_MULTI.filter(entry => entry.TYPE_ID === 'PHONE').map(entry => ({
                    ID: entry.ID,
                    VALUE: entry.VALUE,
                    VERIFY: entry.VERIFY || null
                })),
                emails: item.FIELD_MULTI.filter(entry => entry.TYPE_ID === 'EMAIL').map(entry => ({
                    ID: entry.ID,
                    VALUE: entry.VALUE,
                    VERIFY: entry.VERIFY || null
                }))
            }));

            for (let i = 0; i < myArray.length; i++) {
                foundElements = [...myArray];
            }

            let dropdownList = inputElement.querySelector('.crm-entity-widget-content-dropdown-list');
            dropdownList.innerHTML = '';

            foundElements.forEach(element => {
                let listItem = createDropdownItem(element);
                listItem.addEventListener('click', function () {
                    handleDropdownItemClick(inputElement, element, dropdownList);
                });
                dropdownList.appendChild(listItem);
            });

            let alertContainer = document.createElement('div');
            alertContainer.classList.add('ui-dropdown-alert-container');
            alertContainer.innerHTML = `
                <div class="ui-dropdown-alert">
                    <div class="ui-dropdown-alert-name" style="margin: 0; font-size: 15px;">${char}</div>
                    <div class="placement-container menu-popup">
                        <div class="menu-popup-items"></div>
                    </div>
                    <div class="ui-dropdown-alert-text">создать новый контакт</div>
                </div>
            `;
            dropdownList.appendChild(alertContainer);
            alertContainer.querySelector('.ui-dropdown-alert-text').addEventListener('click', function () {
                handleDropdownItemClick(inputElement, {
                    id: 0,
                    name: char,
                    phones: [{ID: 0, VALUE: '', VERIFY: null}],
                    emails: [{ID: 0, VALUE: ''}],
                }, dropdownList);
            });
        }
    );
};

//создание выпадающего списка при поиске
function createDropdownItem(element) {
    let listItem = document.createElement('div');
    listItem.classList.add('ui-dropdown-item');

    let itemName = document.createElement('div');
    itemName.classList.add('ui-dropdown-item-name');
    itemName.textContent = element.name;

    let phones = element.phones.map(phone => phone.VALUE).join('<br>');
    let itemPhone = document.createElement('div');
    itemPhone.classList.add('ui-dropdown-item-phone');
    itemPhone.innerHTML = phones;

    let emails = element.emails.map(email => email.VALUE).join('<br>');
    let itemEmail = document.createElement('div');
    itemEmail.classList.add('ui-dropdown-item-email');
    itemEmail.innerHTML = emails;

    listItem.appendChild(itemName);
    listItem.appendChild(itemPhone);
    listItem.appendChild(itemEmail);

    return listItem;
}

function createPhoneElement(phone) {
    let divToAdd = document.createElement('div');
    divToAdd.classList.add('crm-entity-widget-content-multifield');
    divToAdd.innerHTML = `
        <div class="crm-entity-widget-content-client-editor">
            <div>
                <div class="ui-entity-editor-column-wrapper"></div>
                <div class="ui-entity-editor-section-edit" style="padding: 0 0 10px 50px;">
                    <div class="ui-entity-editor-section-content">
                        <div class="ui-entity-editor-content-block ui-entity-editor-field-text">
                            <div data-field-tag="PHONE" class="ui-entity-editor-block-before-action"></div>
                            <div class="ui-entity-editor-block-title ui-entity-widget-content-block-title-edit">
                                <label class="ui-entity-editor-block-title-text" for="phone_${phone.ID}">Телефон</label>
                            </div>
                            <div class="ui-entity-editor-content-block">
                                <div class="ui-ctl-w100">
                                    <span class="crm-entity-widget-content-country-flag crm-entity-phone-number-input-flag-24" style="cursor: pointer; display: inline-block; border: 1px solid rgba(82, 92, 105, 0.2); background-image: url(&quot;/bitrix/js/crm/entity-selector/src/images/ru.png&quot;);">
                                        <span class="crm-entity-widget-content-country-flag-tick"></span>
                                    </span>
                                    <input type="text" id="phone_${phone.ID}" pattern="7\d{10}" placeholder="Пример: 73519345414" class="crm-entity-widget-content-input crm-entity-widget-content-search-input" autocomplete="nope" pattern="7\d{10}" title="Пожалуйста, введите 11 цифр, начинающихся с 7" oninput="VerifyContact.validatePhoneNumber(event)"  value="${phone.VALUE}">
                                </div>
                                <div id="error-message-phone"></div>
                            </div>
                            <div class="my-checkbox-phone" style="margin-bottom: -15px; top: -5px; color: #a3a9b1;">
                                <input id="checkbox-phone" type="checkbox" ${phone.VERIFY === "1" ? 'checked' : ''}> Верифицирован
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    let hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.id = 'id_text';
    hiddenInput.value = phone.ID;
    divToAdd.appendChild(hiddenInput);
    return divToAdd;
}

function createEmailElement(email) {
    let divToAdd = document.createElement('div');
    divToAdd.classList.add('crm-entity-widget-content-multifield');
    divToAdd.innerHTML = `
        <div class="crm-entity-widget-content-client-editor">
                <div>
                <div class="ui-entity-editor-column-wrapper"></div>
                <div class="ui-entity-editor-section-edit" style="padding: 0 0 10px 50px;">
                    <div class="ui-entity-editor-section-content">
                        <div class="ui-entity-editor-content-block ui-entity-editor-field-text">
                            <div data-field-tag="EMAIL" class="ui-entity-editor-block-before-action"></div>
                            <div class="ui-entity-editor-block-title ui-entity-widget-content-block-title-edit">
                                <label class="ui-entity-editor-block-title-text" for="email_${email.ID}">E-mail</label>
                            </div>
                            <div class="ui-entity-editor-content-block">
                                <input class="ui-ctl-element" type="text" id="email_${email.ID}" placeholder="E-mail" oninput="VerifyContact.validateEmail(event)" value="${email.VALUE}">
                                <div id="error-message-email"></div>
                                <div id="error-message"></div>
                            </div>
                            <div class="my-checkbox-email" style="margin-bottom: -15px; top: -5px; color: #a3a9b1;">
                                <input id="checkbox-email" type="checkbox" ${email.VERIFY === "1" ? 'checked' : ''}> Верифицирован
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;
    let hiddenInput = document.createElement('input');
    hiddenInput.type = 'hidden';
    hiddenInput.id = 'id_text';
    hiddenInput.value = email.ID;
    divToAdd.appendChild(hiddenInput);
    return divToAdd;
}

//клик по элементу выпадающего списка при поиске и создании формах с данными контакта
function handleDropdownItemClick(inputElement, element, dropdownList) {
    let parentInput = inputElement.closest('.crm-entity-widget-content-search-row');
    parentInput.querySelectorAll('.crm-entity-widget-content-multifield, .crm-entity-widget-actions-btn-add').forEach(element => {
        element.remove();
    });

    element.phones.forEach(phone => {
        let divToAdd = createPhoneElement(phone);
        parentInput.appendChild(divToAdd);
    });

    let addPhoneNumberSpan = document.createElement('span');
    addPhoneNumberSpan.textContent = 'Добавить еще номер телефона';
    addPhoneNumberSpan.classList.add('crm-entity-widget-actions-btn-add');
    addPhoneNumberSpan.style.cssText = 'margin-left: 60px; margin-top: 10px; margin-bottom: 10px;cursor:pointer;';
    addPhoneNumberSpan.addEventListener('click', function () {
        let divToAdd = createPhoneElement({ID: '0', VALUE: '', VERIFY: '0'});
        addPhoneNumberSpan.parentElement.insertBefore(divToAdd, addPhoneNumberSpan);
    });
    parentInput.appendChild(addPhoneNumberSpan);

    element.emails.forEach(email => {
        let divToAdd = createEmailElement(email);
        parentInput.appendChild(divToAdd);
    });

    let addEmailSpan = document.createElement('span');
    addEmailSpan.textContent = 'Добавить еще email';
    addEmailSpan.classList.add('crm-entity-widget-actions-btn-add');
    addEmailSpan.style.cssText = 'margin-left: 60px; margin-top: 10px; margin-bottom: 10px;';
    addEmailSpan.addEventListener('click', function () {
        let divToAdd = createEmailElement({ID: '0', VALUE: '', VERIFY: '0'});
        addPhoneNumberSpan.parentElement.insertBefore(divToAdd, addEmailSpan);
    });
    parentInput.appendChild(addEmailSpan);

    parentInput.querySelector('#search_text').value = element.name;

    dropdownList.innerHTML = '';
}

VerifyContact.addSearchRow = function () {
    let createParticipantHtml =
        '<div class="crm-entity-widget-content-search-row"><div class="crm-entity-widget-content-search-inner" style="display: flex; justify-content: space-between; margin-bottom: 15px">' +
        '<div class="crm-entity-widget-content-search-box" style="width: 100%;">' +
        '<div class="crm-entity-widget-img-box crm-entity-widget-img-contact"></div>' +
        '<input type="text" name="search" id="search_text" placeholder="Имя контакта, телефон или e-mail" class="crm-entity-widget-content-input crm-entity-widget-content-search-input" autocomplete="nope" oninput="VerifyContact.handleSearchInputChange(event)">' +
        '<div class="crm-entity-widget-badge"></div>' +
        '<div class="crm-entity-widget-btn-edit"></div>' +
        '<div class="crm-entity-widget-btn-select" title="Выбрать другой контакт"></div>' +
        '<div class="ui-ctl-after ui-ctl-icon-loader" style="display: none; right: 15px"></div>' +
        '<div class="crm-entity-widget-content-dropdown-list" style="position: absolute;\n' +
        '    z-index: 10;\n' +
        '    background-color: white;\n' +
        '    width: 100%;"></div>' +
        '</div>' +
        '<div class="crm-entity-widget-btn-close" onclick="VerifyContact.removeSearchRow(this)"></div>' +
        '</div></div></div>';

    let createParticipant = document.createElement('div');
    createParticipant.innerHTML = createParticipantHtml;

    let cardContact = document.getElementById('cardContact');
    cardContact.appendChild(createParticipant.firstChild);
}

VerifyContact.addParticipantPopup = function () {
    if (VerifyContact.popupParticipant) {
        VerifyContact.popupParticipant.close();
        VerifyContact.popupParticipant.destroy();
    }

    VerifyContact.popupParticipant = new BX.PopupWindow(
        'additionalPhones_popupparticipant',
        null,
        {
            width: 600,
            height: document.documentElement.clientHeight,
            closeByEsc: true,
            closeIcon: true,
            overlay: {
                opacity: 50,
                backgroundColor: '#000'
            },
            titleBar: 'Добавить нового участника',
            content: BX.create(
                'div',
                {
                    html: VerifyContact.createParticipant()
                }
            ),
            buttons: [
                new BX.PopupWindowButton({
                    text: 'Добавить',
                    className: 'popup-window-button-accept',
                    events: {
                        click: function () {
                            addNewClient = VerifyContact.addNewClient();
                            foundElements.forEach(foundElement => {
                                addNewClient.forEach(newClient => {
                                    if (foundElement.name === newClient.VALUE) {
                                        newClient.ID = foundElement.id;
                                    }
                                });
                            });
                            addNewClient.forEach(newClient => {
                                if (!newClient.ID) {
                                    newClient.ID = "0";
                                }

                                const foundElement = foundElements.find(fe => fe.id === newClient.ID);
                                if (foundElement) {
                                    const allFieldIdsZero = newClient.FIELD_MULTI.every(field => field.ID === 0);

                                    if (allFieldIdsZero) {
                                        newClient.ID = "0";
                                    }
                                }
                            });
                            VerifyContact.createTable(allThemes, addNewClient);

                            VerifyContact.popupParticipant.close();
                        }
                    }
                }),
            ],
        }
    );

    VerifyContact.popupParticipant.show();
}

/**
 * Функция addNewClient форматирует данные из формы создания клиента в массив объектов при нажатии на кнопку "ДОБАВИТЬ".
 * Каждый объект содержит поля ID, FULL_NAME, PHONE, EMAIL и VERIFY.
 * Поле VERIFY устанавливается в 1, если флажок телефона отмечен, и в 0, если не отмечен.
 * Проверяет наличие элементов формы и пустое значение имени перед добавлением строки данных.
 * Если idInput отсутствует или его значение пусто, ID устанавливается на null.
 *
 * @returns {Array} Массив объектов, каждый из которых представляет данные одного клиента.
 */
VerifyContact.addNewClient = function () {
    const createParticipant = document.getElementById("createParticipant");
    if (!createParticipant) {
        return;
    }

    const searchRows = createParticipant.querySelectorAll(".crm-entity-widget-content-search-row");
    const allData = [];

    searchRows.forEach(row => {
        const nameInput = row.querySelector("#search_text");
        const multifields = row.querySelectorAll(".crm-entity-widget-content-multifield");

        if (!nameInput || !multifields.length) {
            return;
        }
        if (!nameInput.value.trim()) {
            return;
        }
        const rowData = {
            VALUE: nameInput.value,
            FIELD_MULTI: []
        };

        multifields.forEach(multifield => {
            const phoneInput = multifield.querySelector("[id^='phone_']");
            const emailInput = multifield.querySelector("[id^='email_']");
            const phoneCheckboxInput = multifield.querySelector("#checkbox-phone");
            const emailCheckboxInput = multifield.querySelector("#checkbox-email");
            const phoneId = phoneInput ? phoneInput.id.replace(/^phone_(0)?/, '') || 0 : null;
            const emailId = emailInput ? emailInput.id.replace(/^email_(0)?/, '') || 0 : null;

            if (phoneInput || emailInput || phoneCheckboxInput || emailCheckboxInput || phoneId || emailId) {
                const fieldData = {};

                if (phoneInput) {
                    fieldData.ID = phoneId;
                    fieldData.TYPE_ID = 'PHONE';
                    fieldData.VALUE = phoneInput.value;
                } else if (emailInput) {
                    fieldData.ID = emailId;
                    fieldData.TYPE_ID = 'EMAIL';
                    fieldData.VALUE = emailInput.value;
                }
                if (phoneCheckboxInput) {
                    fieldData.VERIFY = phoneCheckboxInput.checked ? 1 : 0;
                } else if (emailCheckboxInput) {
                    fieldData.VERIFY = emailCheckboxInput.checked ? 1 : 0;
                }

                if (Object.keys(fieldData).length > 0) {
                    rowData.FIELD_MULTI.push(fieldData);
                }
            }
        });

        if (rowData.FIELD_MULTI.length > 0) {
            allData.push(rowData);
        }
    });

    return allData;
};

function concatenateValues(dataArray, typeId) {
    return dataArray
        .filter(data => data.TYPE_ID === typeId && data.Checkbox === true)
        .map(data => data.VALUE)
        .join(';');
}

VerifyContact.removeSearchRow = function (element) {
    let searchRow = element.closest('.crm-entity-widget-content-search-row');
    if (searchRow) {
        searchRow.remove();
    }
}

/**
 * Функция validatePhoneNumber осуществляет валидацию введенного номера телефона.
 * При вводе номера, функция проверяет его на соответствие формату: начинается с '7' и содержит 11 цифр.
 * В случае ошибки выводит сообщение об ошибке, в случае успешной валидации - сообщение об успешном вводе.
 *
 * @param {Event} event - Событие ввода, передаваемое функции.
 */
VerifyContact.validatePhoneNumber = function (event) {
    const input = event.target;
    const phoneNumber = input.value.replace(/\D/g, '');
    const errorMessage = "Номер телефона должен начинаться с 7 и содержать 11 цифр";
    const successMessage = "Номер введен верно";

    let parentElement = input.closest('.crm-entity-widget-content-multifield');
    if (!parentElement) {
        return;
    }
    let errorElement = parentElement.querySelector('#error-message-phone');

    if (phoneNumber === '') {
        errorElement.innerText = '';
    } else if (phoneNumber.length !== 11 || phoneNumber.substring(0, 1) !== '7') {
        input.value = phoneNumber.substring(0, 11);
        errorElement.innerText = errorMessage;
        errorElement.style.color = 'red';
    } else {
        errorElement.innerText = successMessage;
        errorElement.style.color = 'green';
    }
}

/**
 * Функция validateEmail осуществляет валидацию введенного e-mail адреса.
 * При вводе e-mail, функция проверяет его на корректность с помощью регулярного выражения.
 * В случае ошибки выводит сообщение об ошибке, в случае успешной валидации - сообщение об успешном вводе.
 *
 * @param {Event} event - Событие ввода, передаваемое функции.
 */
VerifyContact.validateEmail = function (event) {
    const input = event.target;
    const email = input.value.trim();
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const errorMessage = "Пожалуйста, введите корректный email";
    const successMessage = "Email введен верно";

    let parentElement = input.closest('.crm-entity-widget-content-multifield');
    if (!parentElement) {
        return;
    }
    let errorElement = parentElement.querySelector('#error-message-email');

    if (email === '') {
        errorElement.innerText = '';
    } else if (!emailRegex.test(email)) {
        errorElement.innerText = errorMessage;
        errorElement.style.color = 'red';
    } else {
        errorElement.innerText = successMessage;
        errorElement.style.color = 'green';
    }
}

function debounce(func, delay) {
    let timer;
    return function () {
        const context = this;
        const args = arguments;
        clearTimeout(timer);
        timer = setTimeout(() => {
            func.apply(context, args);
        }, delay);
    };
}

VerifyContact.handleSearchInputChange = debounce(function (event) {
    let inputValue = event.target.value.trim();
    let inputElement = event.target.parentElement;

    if (inputValue === '') {
        let dropdownList = inputElement.querySelector('.crm-entity-widget-content-dropdown-list');
        dropdownList.innerHTML = '';
    } else {
        VerifyContact.searchInArray(inputValue, inputElement);
    }
}, 800);