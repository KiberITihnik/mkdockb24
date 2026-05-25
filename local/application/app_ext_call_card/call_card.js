BX.ready(function(){
    bindEventSearchCompanyByInn();
    bindEventSelectionContact();
    bindEventCreateContact();
    bindEventTransfer();
});

function bindEventSearchCompanyByInn(){
    let companyInput = document.querySelectorAll('input[name=inn]');

    if (companyInput) {
        companyInput.forEach(item => {
            item.addEventListener('change', (event)=>{
                event.stopPropagation();
                let params = {};
                let inn = event.target.value;
                params.inn = inn;
                if (inn.length !== 10 && inn.length !== 12) {
                    alert('ИНН компании должен содержать 10 или 12 цифр');

                } else {
                    searchCompanyByInn(inn, event.target);
                }
                let bindContactButton = item.closest('section').querySelector('.bind-contact-company');

                if (bindContactButton) {
                    let contactId = bindContactButton.closest('.contact_info_find').dataset.findcontactid;
                    let companyId = item.closest('section').querySelector('input[name=company_id]');
                    bindContactButton.addEventListener('click', (event) => {
                        if (companyId.value && contactId) {
                            bindContactCompany(companyId.value, contactId);
                        }
                    }, {once:true});
                }
            });
        });
    }
}
function searchCompanyByInn(inn, element){
    BX.ajax({
        url: 'ajax.php',
        data: {inn: inn, active: 'searchCompany'},
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            if (JSON.parse(data).length !== 0) {
                innerDropdownCompany(JSON.parse(data), element);
            } else {
                alert('Компании с таким ИНН не найдено');

                if (document.querySelector('#companycontainer')) {
                    document.querySelector('#companycontainer').remove();
                }
                element.closest('section').querySelector('.create_company').classList.remove('ui-btn-disabled');
                element.closest('section').querySelector('.create_company').classList.add('ui-btn-success');
                //innerFormSearchContact();
                companyCreateForm(element);
                bindEventForCreateCompany(element);

                ///formCreateContactNewPhone();
            }

        },
        onfailure: function () {

        }
    });
}
function companyCreateForm(element) {
    let inpName = element.closest('section').querySelector('input[name=name_company]');
    let inpKpp = element.closest('section').querySelector('input[name=kpp]');
    if (inpName && inpKpp) {
        inpName.closest('.col').remove();
        inpKpp.closest('.col').remove();
    }
    let form = element.closest('section').querySelector('[id^=searchCompany]');

    let closestCol = form.querySelector('.col');
    let redLabelName = document.createElement('span');
    redLabelName.setAttribute('style', 'color: rgb(255, 0, 0);');
    redLabelName.innerHTML = '*';
    let divColName = document.createElement('div');
    divColName.setAttribute('class', 'col');
    let labelName = document.createElement('label');
    labelName.innerHTML = 'Наименование: ';
    let boxName = document.createElement('div');
    boxName.setAttribute('class', 'ui-ctl ui-ctl-textbox');
    let inputName = document.createElement('input');
    inputName.setAttribute('name', 'name_company');
    inputName.setAttribute('class', 'ui-ctl-element');

    let divColKpp = document.createElement('div');
    divColKpp.setAttribute('class', 'col');
    let labelKpp = document.createElement('label');
    labelKpp.innerHTML = 'КПП: ';
    let boxKpp = document.createElement('div');
    boxKpp.setAttribute('class', 'ui-ctl ui-ctl-textbox');
    let inputKpp = document.createElement('input');
    inputKpp.setAttribute('name', 'kpp');
    inputKpp.setAttribute('class', 'ui-ctl-element');

    labelName.appendChild(redLabelName);
    boxName.appendChild(inputName);
    divColName.appendChild(labelName);
    divColName.appendChild(boxName);
    closestCol.after(divColName);

    boxKpp.appendChild(inputKpp);
    divColKpp.appendChild(labelKpp);
    divColKpp.appendChild(boxKpp);
    divColName.after(divColKpp);
}
function bindEventForCreateCompany(element) {
    let buttonCreateCompany = element.closest('section').querySelector('.create_company');
    let phone = document.querySelector('input[name=phone]').value;

    if (buttonCreateCompany) {
        let fieldCompany = {};

        buttonCreateCompany.addEventListener('click', event => {
            //let contactId = document.querySelector('input[name=contact_id]').value;
            let inn = element.closest('section').querySelector('input[name=inn]').value;
            let nameCompany = element.closest('section').querySelector('input[name=name_company]').value;
            let kpp = element.closest('section').querySelector('input[name=kpp]').value;
            fieldCompany.phone = phone;
            fieldCompany.inn = inn;
            fieldCompany.name = nameCompany;
            fieldCompany.kpp = kpp;
            //fieldCompany.contactId = contactId;
            if (!inn && !nameCompany) {
                alert('Заполните обязательные поля');
            } else {
                createCompany(fieldCompany, element);
            }
        });
    }
}
function createCompany(data, element) {
    BX.ajax({
        url: 'ajax.php',
        data: {data: data, active: 'createCompany'},
        dataType: 'json',
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            if (data) {
                BX.SidePanel.Instance.open('/crm/company/details/'+data+'/', {
                    requestMethod: "post",
                    requestParams: { // post-параметры
                        action: "load",
                    },
                });
                element.closest('section').querySelector('input[name=company_id]').value = data;
                element.closest('section').querySelector('.create_company').classList.remove('ui-btn-success');
                element.closest('section').querySelector('.create_company').classList.add('ui-btn-disabled');
                if (element.closest('section').querySelector('#searchCompany')) {
                    // если новый телефон, показываем форму создания контакта
                    formCreateContact(element);
                } else {
                    // если нет, разрешаем создание сделки
                    // и привязываем контакт к компании
                    let bindContactButton = element.closest('section').querySelector('.bind-contact-company');

                    if (bindContactButton) {
                        let contactId = bindContactButton.closest('.contact_info_find').dataset.findcontactid;
                        let companyId = element.closest('section').querySelector('input[name=company_id]');
                        if (companyId.value && contactId) {
                            bindContactCompany(companyId.value, contactId);
                        }
                    }
                    let buttonCreateDeal = element.closest('section').querySelector('[id^=createdealbutton]');
                    element.closest('section').querySelector('input[name=company_id]').value = data;
                    buttonCreateDeal.classList.remove('ui-btn-disabled');
                    buttonCreateDeal.classList.add('ui-btn-success');
                    element.closest('section').querySelector('.create_company').classList.remove('ui-btn-success');
                    element.closest('section').querySelector('.create_company').classList.add('ui-btn-disabled');
                   /* buttonCreateDeal.addEventListener( "click", (event)=>{
                        getCategoryDeal(buttonCreateDeal);
                    }, {once:true});*/
                }
            }
        },
        onfailure: function () {

        }
    });
}
function formCreateContact(element) {
    let buttonCreateContact = element.closest('section').querySelector('.create_contact');
    buttonCreateContact.classList.remove('ui-btn-disabled');
    buttonCreateContact.classList.add('ui-btn-success');
    innerFormCreateContact(element);
    buttonCreateContact.addEventListener( "click", (event)=>{
        let dataFormContact = {};
        dataFormContact.user_phone = document.querySelector('input[name=phone]').value;
        dataFormContact.name_first = element.closest('section').querySelector('input[name=name]').value;
        dataFormContact.name_last = element.closest('section').querySelector('input[name=last_name]').value;
        dataFormContact.name_second = element.closest('section').querySelector('input[name=second_name]').value;
        if (!dataFormContact.name_first && !dataFormContact.name_last) {
            alert('Заполните Имя и Фамилию');
            return;
        }
        if (dataFormContact) {
            createContact(dataFormContact, element);
        }
    }, {once:true});
}
function getCategoryDeal(buttonDeal) {
    BX.ajax({
        url: 'ajax.php',
        data: {active: 'getCategoryDeal'},
        method: 'POST',
        timeout: 15,
        dataType: 'json',
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            innerDropdownSelectCategory(data, buttonDeal);
        },
        onfailure: function () {

        }
    });
}
function innerDropdownDeal(data, contactId, companyId, item) {
    //let contactInput = document.querySelector('.contact_info[data-contactid="'+contactId+'"]');
    let dealContactContainer;
    if (item) {
        if (item.closest('.new_phone')) {
            dealContactContainer = item.closest('section').querySelector('#searchCompany');
        } else {
            dealContactContainer = item;
        }
    } else {
        if(contactId && companyId) {
            dealContactContainer = document.querySelector('#deal_contact_'+contactId+'_'+companyId);

        } else {
            dealContactContainer = item.closest('section').querySelector('[id^=searchCompany]');
        }
    }

    $('#dealcontainer_'+contactId+'_'+companyId).remove();
    $('#dealclosedcontainer_'+contactId+'_'+companyId).remove();
    $('#dealclosed_'+contactId+'_'+companyId).remove();
    $('#createdealbutton_'+contactId+'_'+companyId).remove();
    let divDealContainer = document.createElement('div');
    divDealContainer.setAttribute('id', 'dealcontainer_' + contactId+'_'+companyId);

    let divClosedDealContainer = document.createElement('div');
    divClosedDealContainer.setAttribute('id', 'dealclosedcontainer_'+contactId+'_'+companyId);
    divClosedDealContainer.setAttribute('class', 'ui-btn ui-btn-primary');
    divClosedDealContainer.innerHTML = 'Показать закрытые обращения';
    divClosedDealContainer.style.display = 'none';
    let divClosedDeal = document.createElement('div');
    divClosedDeal.setAttribute('id', 'dealclosed_'+contactId+'_'+companyId);
    divClosedDeal.style.display = 'none';
    divClosedDealContainer.addEventListener( "click", (event)=>{
        divClosedDeal.style.display = 'block';
    });
    let createDealButton = document.createElement('button');
    createDealButton.setAttribute('id', 'createdealbutton_'+contactId+'_'+companyId);
    createDealButton.classList.add('ui-btn', 'ui-btn-success');
    createDealButton.innerHTML = 'Создать обращение';
    createDealButton.addEventListener( "click", (event)=> {
        BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+companyId+'&contact_id='+contactId);
        //getCategoryDeal(createDealButton);
    });

    $.each(data, function (index, value) {
        if (value.CLOSED === 'N') {
            let divOpt = document.createElement('div');

            let spanOpt = document.createElement('span');
            spanOpt.setAttribute('class', 'deal-title');
            spanOpt.innerHTML = value.TITLE.trim();

            let spanOptStatus = document.createElement('span');
            spanOptStatus.setAttribute('class', 'deal-status');
            spanOptStatus.innerHTML = ' Стадия: ' + value.STATUS.trim();

            let spanOptCreateDate = document.createElement('span');
            spanOptCreateDate.innerHTML = ' Дата создания: ' + value.DATE_CREATE.trim();

            let spanOptCreatedBy = document.createElement('span');
            spanOptCreatedBy.innerHTML = ' Ответственный: ' + value.ASSIGNED_BY_ID.trim();

            let spanOptCategory = document.createElement('span');
            spanOptCategory.innerHTML = ' Направление: ' + value.CATEGORY.trim();

            divOpt.appendChild(spanOpt);
            divOpt.appendChild(spanOptStatus);
            divOpt.appendChild(spanOptCreateDate);
            divOpt.appendChild(spanOptCreatedBy);
            divOpt.appendChild(spanOptCategory);
            divOpt.dataset.dealid = value.ID;
            divOpt.setAttribute('class', 'd-flex flex-column bd-highlight');
            //divOpt.innerHTML = /*value.TITLE.trim() + */' Статус: ' + value.STATUS.trim();
            spanOpt.addEventListener("click", (event)=>{
                BX.SidePanel.Instance.open('/crm/deal/details/'+divOpt.dataset.dealid+'/', {
                    requestMethod: "post",
                    requestParams: { // post-параметры
                        action: "load",
                    },
                });
            });
            divDealContainer.appendChild(divOpt);

        } else {
            divClosedDealContainer.style.display = 'block';
            let divOptClosed = document.createElement('div');

            let spanOptClosed = document.createElement('span');
            spanOptClosed.setAttribute('class', 'deal-title');
            spanOptClosed.innerHTML = value.TITLE.trim();

            let spanOptStatusClosed = document.createElement('span');
            spanOptStatusClosed.setAttribute('class', 'deal-status');
            spanOptStatusClosed.innerHTML = ' Стадия: ' + value.STATUS.trim();

            let spanOptCreateDateClosed = document.createElement('span');
            spanOptCreateDateClosed.innerHTML = ' Дата создания: ' + value.DATE_CREATE.trim();

            let spanOptSourceClosed = document.createElement('span');
            spanOptSourceClosed.innerHTML = ' Канал связи: ' + (value.SOURCE ? value.SOURCE.trim() : '');

            let spanOptGroupThemeClosed = document.createElement('span');
            spanOptGroupThemeClosed.innerHTML = ' Группа тем: ' + (value.GROUP_THEME ? value.GROUP_THEME.trim() : '');

            let spanOptThemeClosed = document.createElement('span');
            spanOptThemeClosed.innerHTML = ' Тема обращения: ' + (value.THEME ? value.THEME.trim() : '');

            divOptClosed.appendChild(spanOptClosed);
            divOptClosed.appendChild(spanOptStatusClosed);
            divOptClosed.appendChild(spanOptCreateDateClosed);
            divOptClosed.appendChild(spanOptSourceClosed);
            divOptClosed.appendChild(spanOptGroupThemeClosed);
            divOptClosed.appendChild(spanOptThemeClosed);
            divOptClosed.dataset.dealid = value.ID;
            divOptClosed.setAttribute('class', 'd-flex flex-column bd-highlight');
            divOptClosed.addEventListener("click", (event)=>{
                BX.SidePanel.Instance.open('/crm/deal/details/'+divOptClosed.dataset.dealid+'/', {
                    requestMethod: "post",
                    requestParams: { // post-параметры
                        action: "load",
                    },
                });
            });

            divClosedDeal.appendChild(divOptClosed);

        }

    });
    dealContactContainer.appendChild(divDealContainer);
    divDealContainer.after(divClosedDealContainer);
    divClosedDealContainer.after(divClosedDeal);
    divClosedDeal.after(createDealButton);

}
function innerFormCreateContact(element) {
    let inpLastName = element.closest('section').querySelector('input[name=last_name]');
    let inpName = element.closest('section').querySelector('input[name=name]');
    let inpSecond = element.closest('section').querySelector('input[name=second_name]');
    if (inpLastName) {
        inpLastName.closest('.col').remove();
    }
    if (inpName) {
        inpName.closest('.col').remove();
    }
    if (inpSecond) {
        inpSecond.closest('.col').remove();
    }
    let contactInputId = element.closest('section').querySelector('input[name=contact_id]');
    let contactContainer = contactInputId.closest('.col');

    let divColName = document.createElement('div');
    divColName.setAttribute('class', 'col');
    let labelName = document.createElement('label');
    labelName.innerHTML = 'Имя: ';
    let boxName = document.createElement('div');
    boxName.setAttribute('class', 'ui-ctl ui-ctl-textbox');
    let inputName = document.createElement('input');
    inputName.setAttribute('name', 'name');
    inputName.setAttribute('class', 'ui-ctl-element');

    let divColLastName = document.createElement('div');
    divColLastName.setAttribute('class', 'col');
    let labelLastName = document.createElement('label');
    labelLastName.innerHTML = 'Фамилия: ';
    let boxLastName = document.createElement('div');
    boxLastName.setAttribute('class', 'ui-ctl ui-ctl-textbox');
    let inputLastName = document.createElement('input');
    inputLastName.setAttribute('name', 'last_name');
    inputLastName.setAttribute('class', 'ui-ctl-element');

    let divColSecondName = document.createElement('div');
    divColSecondName.setAttribute('class', 'col');
    let labelSecondName = document.createElement('label');
    labelSecondName.innerHTML = 'Отчество: ';
    let boxSecondName = document.createElement('div');
    boxSecondName.setAttribute('class', 'ui-ctl ui-ctl-textbox');
    let inputSecondName = document.createElement('input');
    inputSecondName.setAttribute('name', 'second_name');
    inputSecondName.setAttribute('class', 'ui-ctl-element');

    boxLastName.appendChild(inputLastName);
    divColLastName.appendChild(labelLastName);
    divColLastName.appendChild(boxLastName);
    contactContainer.after(divColLastName);

    //labelName.appendChild(redLabelName);
    boxName.appendChild(inputName);
    divColName.appendChild(labelName);
    divColName.appendChild(boxName);
    divColLastName.after(divColName);

    boxSecondName.appendChild(inputSecondName);
    divColSecondName.appendChild(labelSecondName);
    divColSecondName.appendChild(boxSecondName);
    divColName.after(divColSecondName);

}
function createContact(dataForm, item) {
    BX.ajax({
        url: 'ajax.php',
        data: {dataForm: dataForm, active: 'createContact'},
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            if (data) {
                let contactId;
                let companyId;
                if (item) {
                    contactId = item.closest('section').querySelector('input[name=contact_id]');
                    if (contactId) {
                        contactId.value = data;
                    }
                    companyId = item.closest('section').querySelector('input[name=company_id]').value;
                    if (companyId) {
                        bindContactCompany(companyId, data);
                    }
                    item.closest('section').querySelector('.create_contact').classList.remove('ui-btn-success');
                    item.closest('section').querySelector('.create_contact').classList.add('ui-btn-disabled');
                    let buttonCreateDeal = item.closest('section').querySelector('#createdealbutton');
                    if (buttonCreateDeal) {
                        buttonCreateDeal.classList.remove('ui-btn-disabled');
                        buttonCreateDeal.classList.add('ui-btn-success');
                        buttonCreateDeal.addEventListener( "click", (event)=>{
                            BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+companyId+'&contact_id='+contactId);
                            //getCategoryDeal(buttonCreateDeal);
                        });
                    } else {

                        let btnCreateContact = document.querySelector('[id^=createdealbutton]');
                        if (btnCreateContact) {
                            btnCreateContact.remove();
                        }
                        let createDealButton = document.createElement('span');
                        createDealButton.setAttribute('id', 'createdealbutton_'+data+'_'+companyId);
                        createDealButton.classList.add('ui-btn', 'ui-btn-success');
                        createDealButton.innerHTML = 'Создать обращение';
                        createDealButton.addEventListener( "click", (event)=>{
                            BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+companyId+'&contact_id='+contactId);
                            //getCategoryDeal(createDealButton);
                        });
                        item.closest('section').querySelector('.create_contact').after(createDealButton);
                    }
                    BX.SidePanel.Instance.open('/crm/contact/details/'+data+'/', {
                        requestMethod: "post",
                        requestParams: { // post-параметры
                            action: "load",
                        },
                    });
                } else {
                    let elementCompany = document.querySelector('#other_contact_company_'+dataForm.companyId);
                    let btnCreateDeal = elementCompany.querySelector('.create_deal');

                    if (btnCreateDeal) {
                        btnCreateDeal.classList.remove('ui-btn-disable');
                        btnCreateDeal.classList.add('ui-btn-success');
                        btnCreateDeal.addEventListener("click", (event)=>{
                            BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+dataForm.companyId+'&contact_id='+dataForm.contactId);
                            //getCategoryDeal(btnCreateDeal);
                        });
                    }
                    elementCompany.querySelector('input[name=contact_id]').value = data;
                    bindContactCompany(dataForm.companyId, data);
                    BX.SidePanel.Instance.open('/crm/contact/details/'+data+'/', {
                        requestMethod: "post",
                        requestParams: { // post-параметры
                            action: "load",
                        },
                    });
                }
            }
        },
        onfailure: function () {

        }
    });
}
function bindContactCompany(companyId, contactId) {
    if (!companyId.length && !contactId.length) {
        return false;
    }
    BX.ajax({
        url: 'ajax.php',
        data: {companyId: companyId, contactId: contactId, active: 'bindContactCompany'},
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            if (data) {
                alert('Контакт успешно привязан к компании');
                let btnBindContact = document.querySelector('.contact_info_find[data-findcontactid="'+contactId+'"]');
                let btnCreateDeal;
                if (btnBindContact) {
                    btnBindContact.querySelector('.bind-contact-company').classList.remove('ui-btn-success');
                    btnBindContact.querySelector('.bind-contact-company').classList.add('ui-btn-disabled');
                    btnCreateDeal = btnBindContact.closest('.row').querySelector('#createdealbutton_'+contactId);
                } else {
                    btnCreateDeal = document.querySelector('.new_phone').querySelector('#createdealbutton_'+contactId);
                }

                if (btnCreateDeal) {
                    btnCreateDeal.classList.remove('ui-btn-disabled');
                    btnCreateDeal.classList.add('ui-btn-success');
                    btnCreateDeal.addEventListener( "click", (event)=>{
                        BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+companyId+'&contact_id='+contactId);
                        //getCategoryDeal(btnCreateDeal);
                    }, {once:true});
                }
            }
        },
        onfailure: function () {

        }
    });
}
function innerDropdownSelectCategory(data, buttonDeal) {
    if (data) {
        let params = {
            'isMulti': false
        };
        $('#dealcategoryselect').remove();

        let divSelectFilterContainer = document.createElement('div');
        divSelectFilterContainer.setAttribute('id', 'dealcategoryselect');
        divSelectFilterContainer.style.margin = '5px';

        let divSelectContainer = document.createElement('div');
        divSelectContainer.dataset.name = "SELECT_SINGLE";
        divSelectContainer.classList.add('main-ui-filter-wield-with-label', 'main-ui-filter-date-group', "main-ui-control-field-group");

        let divSelect = document.createElement('div');
        divSelect.dataset.name = "SELECT_SINGLE";
        divSelect.dataset.items = JSON.stringify(data);
        divSelect.dataset.params = JSON.stringify(params);
        divSelect.setAttribute('id', 'select');
        divSelect.classList.add('main-ui-control', 'main-ui-select');

        let spanTooltip = document.createElement('span');
        spanTooltip.classList.add('main-ui-select-name');
        spanTooltip.innerHTML = "Выберите воронку";

        let spanTooltipSearch = document.createElement('span');
        spanTooltipSearch.classList.add('main-ui-square-search');

        let input = document.createElement('input');
        input.classList.add('main-ui-square-search-item');
        input.setAttribute('type', 'text');
        input.setAttribute('tabindex', '2');

        BX.addCustomEvent('UI::Select::change', function() {
            let fieldDeal = {};
            let filter = BX('dealcategoryselect');
            let fields = BX.findChildren(filter, {
                attribute: 'data-name',
                className: 'main-ui-control'
            }, true);

            fieldDeal.category = JSON.parse(fields[0].dataset.value).VALUE;
            let section = buttonDeal.closest('section');

            if (section) {
                if (section.querySelector('.contact_info')) {
                    fieldDeal.contactId = buttonDeal.closest('.contact_info').dataset.contactid;
                    fieldDeal.companyId = buttonDeal.closest('.contact_info').dataset.companyid;
                  //  console.log(666)
                }
                if (section.querySelector('#searchCompany')) {
                    fieldDeal.contactId = buttonDeal.closest('section').querySelector('input[name=contact_id]').value;
                    fieldDeal.companyId = buttonDeal.closest('section').querySelector('input[name=company_id]').value;
                   // console.log(123)
                }
                if (section.querySelector('.bind-contact-company')) {
                    fieldDeal.contactId = buttonDeal.closest('.contact_info_find').dataset.findcontactid;
                    fieldDeal.companyId = buttonDeal.closest('section').querySelector('input[name=company_id]').value;
                   // console.log(444)
                }
                if (section.querySelector('#createContact')) {
                    fieldDeal.contactId = buttonDeal.closest('section').querySelector('input[name=contact_id]').value;
                    fieldDeal.companyId = buttonDeal.closest('section').querySelector('input[name=company_id]').value;
                   // console.log(555)
                }
            }


            $('#dealcategoryselect').remove();
            if (fieldDeal.length !== 0) {
                fieldDeal.phone = document.querySelector('input[name=phone]').value;
               // checkContactPhone(fieldDeal);
                setPhoneToContact(fieldDeal);
                createDeal(fieldDeal, buttonDeal);
            }
        });

        spanTooltipSearch.appendChild(input);
        spanTooltip.after(spanTooltipSearch);
        divSelect.appendChild(spanTooltip);
        divSelect.appendChild(spanTooltipSearch);
        divSelectContainer.appendChild(divSelect);
        divSelectFilterContainer.appendChild(divSelectContainer);
        if (buttonDeal =='createdealbutton') {
            document.querySelector('[id^=createdealbutton]').after(divSelectFilterContainer);
        } else {
            buttonDeal.after(divSelectFilterContainer);
        }


    }
}
function checkContactPhone(fieldDeal) {
    BX.ajax({
        url: 'ajax.php',
        data: {params: fieldDeal, active: 'checkContactPhone'},
        dataType: 'json',
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function(data){

        },
        onfailure: function(){

        }
    });
}
function createDeal(params, button) {
    BX.ajax({
        url: 'ajax.php',
        data: {data: params, active: 'createDeal'},
        dataType: 'json',
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            if (data) {
                BX.SidePanel.Instance.open('/crm/deal/details/'+data+'/', {
                    requestMethod: "post",
                    requestParams: { // post-параметры
                        action: "load",
                    },
                });
                if (button) {
                    button.classList.remove('ui-btn-success');
                    button.classList.add('ui-btn-disabled');
                }
            }
        },
        onfailure: function () {

        }
    });
}
function innerDropdownCompany(data, element) {
    let divCompanyContainer = element.closest('section').querySelector('#companycontainer');
    if (divCompanyContainer) {
        divCompanyContainer.remove();
    }
    let companyInput = element.closest('section').querySelector('input[name=inn]');
    let companyInputId = element.closest('section').querySelector('input[name=company_id]');
    divCompanyContainer = document.createElement('div');
    divCompanyContainer.setAttribute('id', 'companycontainer');
    divCompanyContainer.setAttribute('class', 'popup-select-content');
    let selectorDialog = document.createElement('div');
    selectorDialog.setAttribute('class', 'ui-selector-dialog');
    selectorDialog.setAttribute('style', 'width:565px;');
    let selectorTabs = document.createElement('div');
    selectorTabs.setAttribute('class', 'ui-selector-tabs');
    let selectorFooterContainer = document.createElement('div');
    selectorFooterContainer.setAttribute('class', 'ui-selector-footer-container');
    let selectorFooter = document.createElement('div');
    selectorFooter.setAttribute('class', 'ui-selector-search-footer');
    let selectorSearchFooter = document.createElement('div');
    selectorSearchFooter.setAttribute('class', 'ui-selector-search-footer-box');
    let spanSelectorSearchFooter = document.createElement('span');
    spanSelectorSearchFooter.setAttribute('class', 'ui-selector-search-footer-label');
    spanSelectorSearchFooter.innerHTML = 'Создать компанию:';
    let spanSelectorSearchFooterQuery = document.createElement('span');
    spanSelectorSearchFooterQuery.setAttribute('class', 'ui-selector-search-footer-query');
    spanSelectorSearchFooterQuery.innerHTML = companyInput.value;
    selectorSearchFooter.addEventListener("click", (event)=>{
        element.closest('section').querySelector('.create_company').classList.remove('ui-btn-disabled');
        element.closest('section').querySelector('.create_company').classList.add('ui-btn-success');
        //innerFormSearchContact();
        companyCreateForm(element);
        bindEventForCreateCompany(element);
        element.nextSibling.remove();
    });

    $.each(data, function (index, value) {
        let divOpt = document.createElement('div');
        divOpt.dataset.companyid = value.ID;
        divOpt.innerHTML = value.TITLE.trim() + (value.UF_CRM_1614707300942 ? (' ' + value.UF_CRM_1614707300942.trim()) : '');
        divOpt.setAttribute('class', 'ui-ctl-element');
        divOpt.addEventListener("click", (event)=>{
            companyInput.value = event.target.textContent;
            companyInputId.value = event.target.dataset.companyid;
            if (element.closest('.new_phone')) {
                searchContactByCompany(companyInputId.value, element);
                element.nextSibling.remove();
            } else {
                element.closest('section').querySelector('.bind-contact-company').classList.remove('ui-btn-disabled');
                element.closest('section').querySelector('.bind-contact-company').classList.add('ui-btn-success');
            }
            if (element.closest('section').querySelector('#companycontainer')) {
                element.closest('section').querySelector('#companycontainer').remove();
            }
        });
        divCompanyContainer.appendChild(divOpt);
    });
    selectorTabs.appendChild(divCompanyContainer);
    selectorDialog.appendChild(selectorTabs);
    selectorTabs.after(selectorFooterContainer);
    selectorSearchFooter.appendChild(spanSelectorSearchFooter);
    spanSelectorSearchFooter.after(spanSelectorSearchFooterQuery);
    selectorFooter.appendChild(selectorSearchFooter);
    selectorFooterContainer.appendChild(selectorFooter);

    //companyInput.after(divCompanyContainer);
    companyInput.after(selectorDialog);
}
function searchContactByCompany(companyId, element) {
    BX.ajax({
        url: 'ajax.php',
        data: {companyId:companyId, active: 'findContactByCompany'},
        dataType: 'json',
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function(data){

            if (data.length !== 0) {
                innerDropdownContact(data, element);
            } else {
                formCreateContactNewPhone(element);
            }
        },
        onfailure: function(){

        }
    });
}
function innerDropdownContact(data, element) {

    if (element.closest('section').querySelector('#contactcontainer')) {
        element.closest('section').querySelector('#contactcontainer').remove();
    }
    let contactInput = element.closest('section').querySelector('input[name=contact]');

    let contactInputId = element.closest('section').querySelector('input[name=contact_id]');
    let companyInputId = element.closest('section').querySelector('input[name=company_id]').value;
    let phone = document.querySelector('input[name=phone]').value;
    let divContactContainer = document.createElement('div');
    divContactContainer.setAttribute('id', 'contactcontainer');
    divContactContainer.setAttribute('class', 'popup-select-content');

    let selectorDialog = document.createElement('div');
    selectorDialog.setAttribute('class', 'ui-selector-dialog');
    selectorDialog.setAttribute('style', 'width:565px;');
    let selectorTabs = document.createElement('div');
    selectorTabs.setAttribute('class', 'ui-selector-tabs');
    let selectorFooterContainer = document.createElement('div');
    selectorFooterContainer.setAttribute('class', 'ui-selector-footer-container');
    let selectorFooter = document.createElement('div');
    selectorFooter.setAttribute('class', 'ui-selector-search-footer');
    let selectorSearchFooter = document.createElement('div');
    selectorSearchFooter.setAttribute('class', 'ui-selector-search-footer-box');
    let spanSelectorSearchFooter = document.createElement('span');
    spanSelectorSearchFooter.setAttribute('class', 'ui-selector-search-footer-label');
    spanSelectorSearchFooter.innerHTML = 'Создать контакт';
    let spanSelectorSearchFooterQuery = document.createElement('span');
    spanSelectorSearchFooterQuery.setAttribute('class', 'ui-selector-search-footer-query');

    selectorSearchFooter.addEventListener("click", (event)=>{
        element.closest('section').querySelector('.create_contact').classList.remove('ui-btn-disabled');
        element.closest('section').querySelector('.create_contact').classList.add('ui-btn-success');
        //innerFormSearchContact();
        //innerFormCreateContact(element);
        formCreateContact(element);
        contactInput.nextSibling.remove();
    });
    $.each(data, function (index, value) {
        let params = {};
        let divOpt = document.createElement('div');
        divOpt.dataset.contactid = value.ID;
        let fullName = '';
        if (value.LAST_NAME) {
            fullName = value.LAST_NAME.trim();
        }
        if (value.NAME) {
            fullName = fullName + ' ' +value.NAME.trim();
        }
        if (value.SECOND_NAME) {
            fullName = fullName + ' ' +value.SECOND_NAME.trim()
        }
        divOpt.innerHTML = fullName;
        divOpt.setAttribute('class', 'ui-ctl-element');
        divOpt.addEventListener("click", (event)=>{
            contactInput.value = event.target.textContent;
            contactInputId.value = event.target.dataset.contactid;
            if (element.closest('section').querySelector('#contactcontainer')) {
                element.closest('section').querySelector('#contactcontainer').remove();
            }
            contactInput.nextSibling.remove();
            //setPhoneToContact(contactInputId.value, phone);
            params.contactId = event.target.dataset.contactid;
            params.phone = phone;
            setPhoneToContact(params);
            //$('#createdealbutton').removeClass('ui-btn-disabled').addClass('ui-btn-success');
            findDeals(companyInputId, value.ID, element);
        });
        divContactContainer.appendChild(divOpt);
    });
    selectorTabs.appendChild(divContactContainer);
    selectorDialog.appendChild(selectorTabs);
    selectorTabs.after(selectorFooterContainer);
    selectorSearchFooter.appendChild(spanSelectorSearchFooter);
    spanSelectorSearchFooter.after(spanSelectorSearchFooterQuery);
    selectorFooter.appendChild(selectorSearchFooter);
    selectorFooterContainer.appendChild(selectorFooter);

    contactInput.after(selectorDialog);
}
function formCreateContactNewPhone(element) {
    let buttonCreateContact = element.closest('section').querySelector('.create_contact');

    buttonCreateContact.classList.remove('ui-btn-disabled');
    buttonCreateContact.classList.add('ui-btn-success');
    innerFormCreateContact(element);
    buttonCreateContact.addEventListener( "click", (event)=>{
        let dataFormContact = {};
        dataFormContact.user_phone = document.querySelector('input[name=phone]').value;
        dataFormContact.name_first = element.closest('section').querySelector('input[name=name]').value;
        dataFormContact.name_last = element.closest('section').querySelector('input[name=last_name]').value;
        dataFormContact.name_second = element.closest('section').querySelector('input[name=second_name]').value;
        if (!dataFormContact.name_first && !dataFormContact.name_last) {
            alert('Заполните Имя и Фамилию');
            return;
        }
        if (dataFormContact) {
            createContact(dataFormContact, element);
        }
    });
}
function setPhoneToContact(params) {
    BX.ajax({
        url: 'ajax.php',
        data: {active: 'setPhoneToContact', params: params},
        method: 'POST',
        timeout: 15,
        dataType: 'json',
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function (data) {
            //innerDropdownSelectCategory(data);
        },
        onfailure: function () {

        }
    });
}
function findDeals(companyId, contactId, item) {
    BX.ajax({
        url: 'ajax.php',
        data: {companyId:companyId, contactId:contactId, active: 'findDeals'},
        dataType: 'json',
        method: 'POST',
        timeout: 15,
        async: true,
        processData: true,
        scriptsRunFirst: true,
        emulateOnload: true,
        start: true,
        cache: false,
        onsuccess: function(data){

            if (data.length) {
                innerDropdownDeal(data, contactId, companyId, item);
            } else {
                let btnDeal = item.closest('section').querySelector('#createdealbutton_'+contactId+'_'+companyId);
                if (btnDeal) {
                    btnDeal.remove();
                }

                let divContainer = item.closest('section').querySelector('.create_contact');

                if (!divContainer) {
                    divContainer = item.querySelector('[id^=deal_contact]');
                }
                let createDealButton = document.createElement('button');
                createDealButton.setAttribute('id', 'createdealbutton_'+contactId+'_'+companyId);
                createDealButton.classList.add('ui-btn', 'ui-btn-success');
                createDealButton.innerHTML = 'Создать обращение';
                createDealButton.addEventListener( "click", (event)=>{
                    BX.SidePanel.Instance.open('/crm/deal/details/0/?category_id=0&from_ext_call_card=Y&company_id='+companyId+'&contact_id='+contactId);
                    //getCategoryDeal(createDealButton);
                });
                divContainer.after(createDealButton);
            }
        },
        onfailure: function(){

        }
    });
}
function bindEventSelectionContact() {
    let buttonContact = document.querySelectorAll('.contact_info');
    if (buttonContact) {
        buttonContact.forEach(item => {
            item.addEventListener("click", (event)=>{
                let companyid = item.closest('.company_info').dataset.companyid;
                let contactid = item.closest('.contact_info').dataset.contactid;
                let params = {};
                params.contactId = item.closest('.contact_info').dataset.contactid;
                params.phone = document.querySelector('input[name=phone]').value;
                if (!document.querySelector('#dealcontainer_' + contactid + '_' + companyid)) {
                    findDeals(companyid, contactid, item);
                }
                setPhoneToContact(params);
            }, {once:true});
        });
    }
    //return;
}

function bindEventCreateContact() {
    let contactsOther = document.querySelectorAll('.add-contact-for-company');

    contactsOther.forEach(item => {
        item.addEventListener("click", (event)=>{
            event.stopPropagation();
            let btnSaveContact = event.target.closest('.col').querySelector('.save_contact');
            btnSaveContact.addEventListener("click", (event)=>{
                let dataFormContact = {};
                dataFormContact.user_phone = document.querySelector('input[name=phone]').value
                dataFormContact.name_first = item.closest('.col').querySelector('input[name=name_first]').value;
                dataFormContact.name_last = item.closest('.col').querySelector('input[name=name_last]').value;
                dataFormContact.name_second = item.closest('.col').querySelector('input[name=name_second]').value;
                dataFormContact.companyId = item.closest('.company_info').dataset.companyid;

                if (!dataFormContact.name_first && !dataFormContact.name_last) {
                    alert('Заполните Имя и Фамилию');
                    return;
                }
                if (dataFormContact) {
                    createContact(dataFormContact);
                }

                btnSaveContact.classList.remove('ui-btn-success');
                btnSaveContact.classList.add('ui-btn-disabled');
            }, {once:true});
        }, {once:true});


    });

}
function bindEventTransfer() {
    let transfer = document.querySelector('#transfer');
    transfer.addEventListener("click", (event)=>{
        alert('Звонок переведен на другого оператора');
    });
}