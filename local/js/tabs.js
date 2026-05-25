var SECTION_VISIBILITY = BX.namespace('SECTION_VISIBILITY')
SECTION_VISIBILITY.showIcon = '<svg style="width:14px; height: 14px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="chevron-down" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path fill="currentColor" d="M207.029 381.476L12.686 187.132c-9.373-9.373-9.373-24.569 0-33.941l22.667-22.667c9.357-9.357 24.522-9.375 33.901-.04L224 284.505l154.745-154.021c9.379-9.335 24.544-9.317 33.901.04l22.667 22.667c9.373 9.373 9.373 24.569 0 33.941L240.971 381.476c-9.373 9.372-24.569 9.372-33.942 0z"></path></svg>';
SECTION_VISIBILITY.hideIcon = '<svg style="width:14px; height: 14px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="chevron-up" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512"><path fill="currentColor" d="M240.971 130.524l194.343 194.343c9.373 9.373 9.373 24.569 0 33.941l-22.667 22.667c-9.357 9.357-24.522 9.375-33.901.04L224 227.495 69.255 381.516c-9.379 9.335-24.544 9.317-33.901-.04l-22.667-22.667c-9.373-9.373-9.373-24.569 0-33.941L207.03 130.525c9.372-9.373 24.568-9.373 33.941-.001z"></path></svg>';
SECTION_VISIBILITY.hasDataIcon = '<svg style="width:10px; height: 10px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="dot-circle" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="#86ad03" d="M256 8C119.033 8 8 119.033 8 256s111.033 248 248 248 248-111.033 248-248S392.967 8 256 8zm80 248c0 44.112-35.888 80-80 80s-80-35.888-80-80 35.888-80 80-80 80 35.888 80 80z"></path></svg>';
SECTION_VISIBILITY.hasNotDataIcon = '<svg style="width:10px; height: 10px;" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="dot-circle" class="" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><path fill="#cccccc" d="M256 8C119.033 8 8 119.033 8 256s111.033 248 248 248 248-111.033 248-248S392.967 8 256 8zm80 248c0 44.112-35.888 80-80 80s-80-35.888-80-80 35.888-80 80-80 80 35.888 80 80z"></path></svg>';
SECTION_VISIBILITY.infoIcon = '<svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="14px" y="14px" viewBox="0 0 512 512" style="width:14px; height: 14px;enable-background:new 0 0 512 512;" xml:space="preserve"><g><g><path d="M256,0C114.497,0,0,114.507,0,256c0,141.503,114.507,256,256,256c141.503,0,256-114.507,256-256 C512,114.497,397.492,0,256,0z M256,472c-119.393,0-216-96.615-216-216c0-119.393,96.615-216,216-216 c119.393,0,216,96.615,216,216C472,375.393,375.384,472,256,472z"/></g></g><g><g><path d="M256,214.33c-11.046,0-20,8.954-20,20v128.793c0,11.046,8.954,20,20,20s20-8.955,20-20.001V234.33 C276,223.284,267.046,214.33,256,214.33z"/></g></g><g><g><circle cx="256" cy="162.84" r="27"/></g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g></svg>';
SECTION_VISIBILITY.pop = {};
SECTION_VISIBILITY.addShowButton = function (afterNode) {
    var showButton = BX.create('div', {
        events: {
            click: BX.proxy(
                function () {
                    var button = BX.proxy_context;
                    var buttonContainer = BX.findParent(button, {tag: 'div'});
                    var sectionHeader = BX.findParent(buttonContainer, {tag: 'div'});
                    var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
                    var section = BX.findParent(sectionHeader, {tag: 'div'});
                    var sectionContent = BX.findChildByClassName(section, 'ui-entity-editor-section-content');
                    BX.adjust(sectionContent, {style: {display: 'block'}});
                    BX.remove(button);
                    SECTION_VISIBILITY.addHideButton(buttonContainer)
                },
                this
            )
        },
        html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.showIcon + '</span>'
    })
    BX.append(showButton, afterNode);
}
SECTION_VISIBILITY.addHideButton = function (afterNode) {
    var showButton = BX.create('div', {
        events: {
            click: BX.proxy(
                function () {
                    var button = BX.proxy_context;
                    var buttonContainer = BX.findParent(button, {tag: 'div'});
                    var sectionHeader = BX.findParent(buttonContainer, {tag: 'div'});
                    var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
                    var section = BX.findParent(sectionHeader, {tag: 'div'});
                    var sectionContent = BX.findChildByClassName(section, 'ui-entity-editor-section-content');
                    BX.adjust(sectionContent, {style: {display: 'none'}});
                    BX.remove(button);
                    SECTION_VISIBILITY.addShowButton(buttonContainer)
                },
                this
            )
        },
        html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.hideIcon + '</span>'
    })
    BX.append(showButton, afterNode);
}
SECTION_VISIBILITY.init = function () {
    if (!BX.CrmActivityEditor) return;
    var editorName = Object.keys(BX.CrmActivityEditor.items)[0];
    if (!editorName) {
        return;
    }
    var containerId = BX.CrmActivityEditor.items[editorName]._settings.containerID;
    if (!containerId) {
        return;
    }
    var container = BX(containerId);
    if (!container) {
        return;
    }
    var sections = BX.findChildrenByClassName(container, 'ui-entity-editor-section')

    sections.shift();
    sections.map(function (section) {
        var sectionId = section.attributes['data-cid'].value;
        var sectionHeader = BX.findChildByClassName(section, 'ui-entity-editor-section-header');
        var sectionTitle = BX.findChildByClassName(sectionHeader, 'ui-entity-editor-header-title');
        var sectionContent = BX.findChildByClassName(section, 'ui-entity-editor-section-content');
        var buttonContainer = BX.findChildByClassName(sectionHeader, 'visibility-buttons');
        if (!buttonContainer) {
            buttonContainer = BX.create('div', {
                attrs: {
                    className: "visibility-buttons"
                }
            });
            BX.insertAfter(buttonContainer, sectionTitle);
        }
        var button = BX.findChildByClassName(buttonContainer, 'show-section-content');
        if (button) {
            button.remove();
        }
        var button = BX.findChildByClassName(buttonContainer, 'hide-section-content');
        if (button) {
            button.remove();
        }
        SECTION_VISIBILITY.addShowButton(buttonContainer);
        BX.adjust(sectionContent, {style: {display: 'none'}});
    })
    if (window.location.href.includes('crm/company/details') || window.location.href.includes('crm/contact/details') || window.location.href.includes('crm/lead/details')) {
        return;
    }
    var url = window.location.href.split('/crm/deal/details')[1];
    if (url === '/0/?category_id=1' || url === '/0/?category_id=1&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER' || url.indexOf('category_id=1') !== -1) {
        console.log('TABS.JS НАЙДЕНО')
        var sectionsZNI = BX.findChildrenByClassName(container, 'ui-entity-editor-section-edit');
        console.log(sectionsZNI)

        sectionsZNI.shift();
        sectionsZNI.map(function (section) {
            section.style = 'display:none;';
        })
        document.querySelector("[data-cid='UF_DATA_PLAN_FINISH']").style = 'display:none;';
        document.querySelector("[data-cid='UF_DATA_PLAN']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1614328010']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620210560']").style = 'display:none;';
        document.querySelector("[data-cid='ASSIGNED_BY_ID']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620297330']").style = 'display:none;';
        if (document.querySelector("[data-cid='UF_CRM_1618594057735']")) {
            document.querySelector("[data-cid='UF_CRM_1618594057735']").style = 'display:none;';
        }
        document.querySelector("[data-cid='UF_CRM_1621198217970']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1628051522674']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1619119279356']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1619119234599']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1620381200']").style = 'display:none;';
        document.querySelector("[data-cid='UF_CRM_1621195564']").addEventListener('change', (e) => {
            if (e.target.value === '324') {
                //console.dir(document.getElementsByName('UF_CRM_1621195609')[0])
                //document.querySelector("[data-cid='UF_CRM_1621195609']").value = '';
                //document.querySelector("[data-cid='UF_CRM_1621195609']").innerHTML = '';
                document.getElementsByName('UF_CRM_1621195609')[0].value = '';
                document.getElementsByName('UF_CRM_1621195609')[0].innerHTML = '';
                document.getElementsByName('UF_CRM_1621195620')[0].value = '';
            }
        })
    }

    // Проверяет является ли слайд созданием сделки по звонку
    const searchParams = new URLSearchParams(window.location.search);
    const telephonyMarker = searchParams.get('from_ext_call_card');

    if (telephonyMarker) {
        const isTelephony = telephonyMarker === "Y";
        if (isTelephony) {
            SECTION_VISIBILITY.removeFields();
        }
    }

    // Проверяет наличие ID компании в адресной строке браузера
/*
    const pathName = window.location.pathname;
    const companyId = searchParams.get('company_id');

    if(companyId && pathName.includes('/crm/deal/details/')) {
        SECTION_VISIBILITY.setDefaultSourceIdValue();
    }
*/

    var tabs = document.querySelectorAll('.crm-entity-section-tab');
}
/*SECTION_VISIBILITY.setDefaultSourceIdValue = function () {
    const sourceSelect = document.querySelector("[data-cid='SOURCE_ID']");
    if (sourceSelect) {
        setTimeout(function() {
            const selectContainer = document.querySelector('.ui-entity-editor-field-select[data-cid="SOURCE_ID"]');
            const dropdown = selectContainer.querySelector('.ui-ctl-element');
            const hiddenInput = sourceSelect.querySelector('input[name="SOURCE_ID"]');
            const hiddenInputVal = hiddenInput.value;

            if (hiddenInput && hiddenInputVal !== "CALL") {
                dropdown.click();
                setTimeout(function() {
                    const list = document.getElementById('popup-window-content-menu-popup-SOURCE_ID');
                    if (list) {
                        list.style.opacity = "0";
                        const items = list.querySelectorAll('.menu-popup-item');
                        if (items.length) {
                            items.forEach(item => {
                                const itemInner = item.querySelector(".menu-popup-item-text");
                                if(item.textContent === "Звонок") {
                                    item.click();
                                }
                            })
                        }
                    }
                }, 300);
            }
        }, 2000);
    }
}*/
SECTION_VISIBILITY.initInfo = function () {
    var fields = document.querySelectorAll('[data-cid*="UF_CRM_"] > div.ui-entity-editor-content-block');
    var fieldsContainers = document.querySelectorAll('[data-cid*="UF_CRM_"]');
    //   console.log(fieldsContainers)
    var fieldsContainersNew = [];
    for (let i = 0; i < fieldsContainers.length; i++) {
        if (fieldsContainers[i].style.display !== 'none') {
            fieldsContainersNew.push(fieldsContainers[i])
        }
    }
    // console.log(fieldsContainersNew)
    for (let i = 0; i < fields.length; i++) {
        if (fieldsContainersNew[i] && fieldsContainersNew[i] !== 'undefined' && fieldsContainersNew[i].dataset.cid) {
            if (SECTION_VISIBILITY?.infoTitles?.[fieldsContainersNew[i]?.dataset?.cid] ) {
                var popupText = '<div class="popup-text">' + SECTION_VISIBILITY.infoTitles[fieldsContainersNew[i].dataset.cid] + '</div>';
                var infoContainer = BX.create('div', {
                    attrs: {
                        className: "information"
                    },
                    dataset: {
                        uf: fieldsContainersNew[i].dataset.cid
                    },
                    html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + SECTION_VISIBILITY.infoIcon + '</span>' + popupText
                });
                if (!document.querySelector('[data-uf="' + fieldsContainersNew[i].dataset.cid + '"]')) {
                    fields[i].appendChild(infoContainer)
                    fields[i].style = "display:flex;justify-content: space-between;";
                }
            }
        }
    }
    $(document).ready(function () {
        var p1 = 'UF_CRM_1628051522674';
        $("div[data-cid='" + p1 + "'] .webform-field-upload").hide();
        $("div[data-cid='" + p1 + "'] del[data-bx-role='file-delete']").hide();
    });
}
/*SECTION_VISIBILITY.fieldUpdate = function (event) {

    if (event.eventsNamespace === "BX.UI.EntityEditorField") {
        let themeValue = '';
        let type;

        let theme = document.getElementsByName('UF_CRM_THEME_OBRASHCHENIYA')[0];

        if (theme) {
            theme.addEventListener('change', (e) => {
                //if(SECTION_VISIBILITY.popups[e.target.value] !== undefined && SECTION_VISIBILITY.pop[e.target.value]!== 1){
                //    alert(SECTION_VISIBILITY.popups[e.target.value]);
                //    SECTION_VISIBILITY.pop[e.target.value] = 1;
                //}
                if (e.target.value == 3128954 || //ИС ЭУ. Замена в МКД ПУ заявка
                    e.target.value == 3128951 || //ИС ЭУ. Ввод в эксплуатацию прибора учета  установленного потребителем при этом прибор учета расчетный
                    e.target.value == 3098688 || //ИС ЭУ. Настройка  времени в  ПУ МКД
                    e.target.value == 3128956 || //ИС ЭУ. Проверка в МКД ПУ, в т.ч. Неисправность
                    e.target.value == 3140200 ||   //ИС ЭУ. Установка в МКД ПУ заявка
                    e.target.value == 3140201 ||     //ИС ЭУ. Настройка тарификатора в  ПУ МКД
                    e.target.value == 3140202 ||    //ИС ЭУ. Восстановить пломбу после распломбировки (ПУ не выводился из расчетов)
                    e.target.value == 3140203 ||  //ИС ЭУ. Ввод в эксплуатацию прибора учета установленного потребителем
                    e.target.value == 3283147  //prod 3283147 //ИС ЭУ. Поверка в МКД ПУ с истекшим МПИ заявка
                ) {

                    let code = '';
                    switch (e.target.value) {
                        case '3128954': //ИС ЭУ. Замена в МКД ПУ заявка
                            code = '9';
                            break;
                        case '3128951': //ИС ЭУ. Ввод в эксплуатацию прибора учета  установленного потребителем при этом прибор учета расчетный
                            code = '2';
                            break;
                        case '3098688': //ИС ЭУ. Настройка  времени в  ПУ МКД
                            code = '7';
                            break;
                        case '3128956': //ИС ЭУ. Проверка в МКД ПУ, в т.ч. Неисправность
                            code = '8';
                            break;
                        case '3140200': //ИС ЭУ. Установка в МКД ПУ заявка
                            code = '3';
                            break;
                        case '3140201': //ИС ЭУ. Настройка тарификатора в  ПУ МКД
                            code = '6';
                            break;
                        case '3140202': //ИС ЭУ. Восстановить пломбу после распломбировки (ПУ не выводился из расчетов)
                            code = '1';
                            break;
                        case '3140203': //ИС ЭУ. Ввод в эксплуатацию прибора учета установленного потребителем
                            code = '4';
                            break;
                        case '3283147': //ИС ЭУ. Поверка в МКД ПУ с истекшим МПИ заявка
                            code = '5';
                            break;
                    }
                    if (SECTION_VISIBILITY.dialog) SECTION_VISIBILITY.dialog.Show();
                }
            })
        }
    }
}*/
SECTION_VISIBILITY.removeFields = function () {
    const unnecessaryFields = [
        "ID",
        "BEGINDATE",
        "UF_PROBLEM_OBJ_DOCS_RECEIVED",
        "UF_CRM_DEAL_CASCANA_ID",
        "UF_CRM_FORM_RESPONSE",
        "UF_LIMITATION_RENEWAL",
        "UF_CRM_1615483202859",
        "UF_CRM_1724323648",
        "UF_CRM_1615483220601",
        "UF_CRM_1615483913161",
        "UF_CRM_1615486334735",
        "UF_CRM_1661752685756",
        "UF_CRM_1626863804409",
        "UF_CRM_1616673580309",
        "UF_NUMBER_OF_METERING_DEVICES",
        "ASSIGNED_BY_ID",
        "COMMENTS",
        "UF_CRM_1635254420",
        "UF_CRM_1616747432915",
        "UF_CRM_1616509023760",
        "UF_CRM_1616430648614",
        "UF_CRM_1616430340",
        "UF_CRM_1618320132521",
        "UF_CRM_1621840063304",
        "UF_CRM_DEAL_VERIFIER",
        "UF_CRM_1737433252",
        "UF_OTHER_CONTACT",
        "PARENT_ID_136",
        "UF_CRM_DEAL_AUTOANSWER_STATUS",
        "UF_CRM_1621422867",
        "UF_CRM_18496275_IDLK",
        "UF_CRM_18496275_IDSED",
        "UF_CRM_6011684C0AFBD",
        "UF_CRM_18496275_STSED",
        "UF_CRM_1638188539707",
        "UF_CRM_1637226232358",
        "UF_CRM_1631177323",
        "UF_CRM_1621840742443",
        "UF_CRM_1621840093716",
        "UF_CRM_1621840078747",
        "UF_DEAL_ADDITIONAL_THEMES_LIST",
    ];

    unnecessaryFields.forEach(item => {
        const element = document.querySelector(`[data-cid="${item}"]`);
        if (element) {
            element.style.display = "none";
        } else {
            console.error(`Элемент с data-cid="${item}" не найден`);
        }
    })
}
SECTION_VISIBILITY.disableFields = function () {
    var fileCascana = document.querySelectorAll('div[data-cid="UF_CASCANA_DOWNLOAD"] > div.ui-entity-editor-content-block');

    if (fileCascana) {
        setTimeout(function () {
            var cascanaID = $('div[data-cid="UF_CRM_DEAL_CASCANA_ID"] > div.ui-entity-editor-content-block > span > span').text().trim();

            var cascanaSection = $('div[data-cid="UF_CASCANA_DOWNLOAD"] > div.ui-entity-editor-content-block');

            cascanaSection.html('<a href="javascript:void(0)"  class="ui-btn ui-btn-light-border">Не заполнен номер обращения из Avelana</a>');
            cascanaSection.attr('style', 'opacity:0.3')

            if (cascanaID) {
                cascanaSection.html('<a href="javascript:void(0)"  class="ui-btn ui-btn-success down_file_cascana">Загрузить документы из Avelana</a>');
                cascanaSection.attr('style', 'opacity:1')

                $('.down_file_cascana').on('click', function () {
                    BX.SidePanel.Instance.open("/local/lib/services/cascana/loadfiles.php", {
                        requestMethod: "post",
                        width: 700,
                        cacheable: true,
                        mobileFriendly: true,
                        allowChangeHistory: false,
                        requestParams: {
                            idCascana: cascanaID,
                            idDeal: SECTION_VISIBILITY.dealID,
                        },
                        label: {
                            text: "Закрыть панель",
                            color: "#ffffff",
                            bgColor: "#E2AE00",
                            opacity: 80
                        },
                    });
                });
            }
        }, 3000);
    }
    console.log(SECTION_VISIBILITY.ZniStage);
    if (SECTION_VISIBILITY.ZniCategory !== '1' && SECTION_VISIBILITY.ZniCategory !== '2') return false;
    if (SECTION_VISIBILITY.ZniStage === 'C2:PREPARATION' && SECTION_VISIBILITY.ZniCategory === '2') return false;
    if (BX.message('USER_ID') == SECTION_VISIBILITY.ZniCreated && SECTION_VISIBILITY.ZniCategory === '2') {
        console.log('Открываем');
        return false;
    }
    console.log('Далее');
    var fields = document.querySelectorAll('[data-cid*=UF_CRM]');

    fields.forEach((field) => {
        if (field.dataset.cid === 'UF_CRM_1618224114978') return;
        if (field.dataset.cid === 'UF_CRM_1618594057735') return;
        if (field.dataset.cid === 'UF_CRM_1628051522674') return;
        if (field.dataset.cid === 'UF_CRM_1628076103386') return;
        if (field.dataset.cid === 'UF_CRM_1628075850677') return;
        if (field.dataset.cid === 'UF_CRM_1628075968639') return;
        if (field.dataset.cid === 'UF_CRM_1628145827') return;

        if (SECTION_VISIBILITY.ZniStage !== 'C1:NEW') {
            var changeButton = field.parentElement.parentElement.querySelector('.ui-entity-editor-header-actions');
            if (changeButton)
                changeButton.remove();
            var newContent = field.querySelector('.ui-entity-editor-content-block');
            //console.log(newContent);
            if (newContent) {
               // if (field.dataset.cid === 'UF_CRM_1623319771235')
                newContent.style = 'pointer-events: none;';
            }
        } else {
            if (field.parentElement.parentElement.dataset.cid !== 'main') {
                var changeButton = field.parentElement.parentElement.querySelector('.ui-entity-editor-header-actions');
                if (changeButton)
                    changeButton.remove();
                var newContent = field.querySelector('.ui-entity-editor-content-block');
                if (newContent) {
                    // && !field.dataset.cid === 'UF_CRM_1623319771235'
                    newContent.style = 'pointer-events: none;';
                }
            }
        }
        if (BX.message('USER_ID') == 277 && (field.dataset.cid === 'UF_CRM_1629968878' || field.dataset.cid === 'UF_CRM_1628072517')) {
            field.querySelector('.ui-entity-editor-content-block').style = 'pointer-events: auto;';
        }
    })
}
var urlParts = document.location.href.split('/crm/contact/details/');
SECTION_VISIBILITY.contactId = parseInt(urlParts[1]);
if (SECTION_VISIBILITY.contactId) {
    BX.ajax.get(
        '/local/tools/contact-section-visibility.php?contactId=' + SECTION_VISIBILITY.contactId,
        {},
        function (data) {
            SECTION_VISIBILITY.settings = JSON.parse(data)['sections'];
            SECTION_VISIBILITY.init();
        }
    );
}

var urlParts = document.location.href.split('/crm/deal/details/');
SECTION_VISIBILITY.dealID = parseInt(urlParts[1]);
let data = {};
if (!isNaN(SECTION_VISIBILITY.dealID)) data = {'dealID': SECTION_VISIBILITY.dealID};
if (SECTION_VISIBILITY.dealID) {
    BX.ajax.get(
        '/local/tools/info-titles.php',
        data,
        function (data) {
            data = JSON.parse(data);
            SECTION_VISIBILITY.infoTitles = data.TITLES;
            if (data.dealStage) {
                SECTION_VISIBILITY.ZniCategory = data.dealCategory;
                SECTION_VISIBILITY.ZniStage = data.dealStage;
                SECTION_VISIBILITY.ZniCreated = data.dealCreated;
                SECTION_VISIBILITY.disableFields();
            }
        }
    );
}

BX.addCustomEvent('BX.Crm.EntityEditor:onRefreshLayout', function () {
    SECTION_VISIBILITY.init();
    SECTION_VISIBILITY.initInfo();
    SECTION_VISIBILITY.disableFields();
});
BX.addCustomEvent('onAjaxSuccessFinish', function (e) {

    if (e.url === '/local/tools/info-titles.php' || e.url === '/bitrix/tools/uf.php') {
        SECTION_VISIBILITY.initInfo();
    }
});
BX.addCustomEvent('BX.Crm.EntityEditor:onInit', function () {
    SECTION_VISIBILITY.init();
    SECTION_VISIBILITY.disableFields();
});
BX.addCustomEvent('BX.UI.Viewer.Controller:onSetItems', (event) => {
    let popup = document.querySelector('.crm-list-end-deal-text');
})
BX.addCustomEvent('BX.UI.ActionPanel:created', (event) => {
    let popup = document.querySelector('.crm-list-end-deal-text');
})
/*BX.addCustomEvent('onControlChanged', function (event) {

    SECTION_VISIBILITY.fieldUpdate(event);
});*/

/* event editor mail*/
document.addEventListener("DOMContentLoaded", function (event) {
    setTimeout(function () {
        localStorage.setItem('emailObr', '');
        var IDobr = document.querySelector('[data-cid*=UF_CRM_1618320132521]');
        if (IDobr) {
            if (IDobr.querySelector('.field-item') != null) {
                var resIDobr = IDobr.querySelector('.field-item').innerText;
                localStorage.setItem('IDobr', resIDobr);
            }
        }
        var emailObr = document.querySelector('[data-cid*=UF_CRM_1635254420]');
        if (emailObr) {
            if (emailObr.querySelector('.field-item') != null) {
                var resemailObr = emailObr.querySelector('.field-item').innerText;
                localStorage.setItem('emailObr', resemailObr);
            }
        }

        /*if (emailObr) {
            var emailObrStorage = localStorage.getItem('emailObr');
            BX.ajax.get(
                '/local/mailDeal/contact.php?dealID=' + SECTION_VISIBILITY.dealID + '&email=' + emailObrStorage,
                function (data) {
                    var resData = JSON.parse(data);
                    if (!resData['deal']['CONTACT_ID']) {
                        BX.rest.callMethod("crm.deal.update", {
                            id: SECTION_VISIBILITY.dealID,
                            fields: {"CONTACT_ID": resData['contact']['ID']}
                        });
                    }
                }
            );
        }*/
        var dealID = SECTION_VISIBILITY.dealID;
        if (localStorage.getItem('dealIDstor') !== dealID) {
            localStorage.setItem('dealIDstor', dealID);
        }

        var dataStartDeal = document.querySelector('[data-cid*=BEGINDATE]');

        if (dataStartDeal) {
            if (dataStartDeal.querySelector('.ui-entity-editor-content-block-text') != null) {
                var resDataStartDeal = dataStartDeal.querySelector('.ui-entity-editor-content-block-text').innerText;
                const mes = {
                    '01': 'января',
                    '02': 'февраля',
                    '03': 'марта',
                    '04': 'апреля',
                    '05': 'мая',
                    '06': 'июня',
                    '07': 'июля',
                    '08': 'августа',
                    '09': 'сентября',
                    '10': 'октября',
                    '11': 'ноября',
                    '12': 'декабря',
                };
                var dte = resDataStartDeal.trim().split(/\s+/);
                var resDataStartDealFormat = '';
                $.each(mes, function (index, value) {
                    if (value === dte[1]) {
                        if (dte[0] < 10) {
                            dte[0] = '0' + dte[0];
                            resDataStartDealFormat = dte[0] + '.' + index + '.' + dte[2];
                        } else {
                            resDataStartDealFormat = dte[0] + '.' + index + '.' + dte[2];
                        }
                    }
                });
                localStorage.setItem('dataStartDeal', resDataStartDealFormat);
            }
        }
    }, 30000);
   // const userMt = localStorage.getItem('usrMt');

   /**** отдается всегда пустой массив, нигде не используется
       закомментировано 23.08.2025, через 2 недели можно окончательно удалить вместе с бэк кодом
    BX.ajax({
        url: '/local/tools/crm_usr_mt.php',
        method: 'POST',
        dataType: 'json',
        onsuccess: function(data) {
            console.log('usrMT получил');
            if (data) {
                localStorage.setItem('usrMt', JSON.stringify(data));
            }
        },
    });
    ***/
   const statusListStorage = localStorage.getItem('statusList');

   if (statusListStorage == null || statusListStorage.trim() === '') {
       BX.ajax({
           url: '/local/tools/crmStatusList.php',
           method: 'POST',
           dataType: 'json',
           onsuccess: function(data) {
               console.log('statusList получил');
               localStorage.setItem('statusList', JSON.stringify(data));
           },
       });
   }
});

function createSpanMenu(text, index, offsetLeft){
    return BX.create('SPAN', {
        props:{
            className: 'menu-popup-item menu-popup-no-icon template-mail'
        },
        events:{
            click: BX.delegate(function(e) {
                var el = e.target.parentNode.querySelector('.submenu-template');
                if(el.style.display === 'block'){
                    el.style.display = 'none';
                }else{
                    el.style.display = 'block';
                }
            }, this),
        },
        children: [
            BX.create('SPAN', {
                props: {
                    className: 'menu-popup-item-icon'
                },
            }),
            BX.create('SPAN', {
                props: {
                    className: 'menu-popup-item-text'
                },

                text: text,
            }),
            BX.create('div', {
                props: {
                    className: 'submenu-template submenu-template-index-'+index
                },
                style: {
                    left: offsetLeft
                },

            }),
        ],
    });
}

BX.addCustomEvent("SidePanel.Slider:onFrameFocus", function (event) {
    var urlSlide = event.getSlider().getUrl().indexOf('/bitrix/components/bitrix/crm.activity.planner/slider.php');
    const namesDocCookie = document.cookie.split('; ').find(row => row.startsWith('namesDocumentsNetworkOrganizations='));

    if (urlSlide === 0 && !namesDocCookie) {
        let sliderObject = event.getSlider().getFrameWindow();
        var themeMailVal = sliderObject.$('[name="DATA[subject]"]').val();
        var IDobr = localStorage.getItem('IDobr');

        /**
         * поиск дубля
         */


        var realDealID = localStorage.getItem('RealIDobr');
        console.log(realDealID);
        console.log(IDobr);
        if(realDealID === '' || realDealID === null){
            realDealID = document.location.href.match(/\/(\d+)\//)[1];
            console.log(realDealID);
        }
        /**
         * ЗНИ 2503236
         */

        if(realDealID !== ''){
            setTimeout(function () {
                GetAjaxSearhDeal(realDealID);
            }, 3000)
        }

        /**
         *
         * end ЗНИ 2503236
         */

        var dealID = localStorage.getItem('dealIDstor');
        if (dealID === NaN) {
            dealID = SECTION_VISIBILITY.dealID;
        }

        var dealId = document.location.href.match(/\/(\d+)\//)[1];
        var smailTPL = '';
        if(!!dealId) {
            BX.ajax({
                url: '/local/tools/getDealInfo.php',
                data: {id: dealId},
                method: 'POST',
                dataType: 'json',
                onsuccess: function(data) {
                    let dealInfo = data;
                    IDobr = dealInfo['UF_CRM_1618320132521'];
                    let otvet = '', realtheme = '';
                    let statusList = JSON.parse(localStorage.getItem('statusList'));
                    let statusName = statusList[dealInfo['SOURCE_ID']];
                    let date = new Date(dealInfo['BEGINDATE'].split('.').reverse().join('.'));
                    // изменение от 10.06.2024 ошибка в дате NaN
                    // в теме письма возникала ошибка даты NaN, посмотрела, что в dealInfo['BEGINDATE']
                    // приходит дата в нормальном формате, поставила пока её, ошибок и жалоб на текущий момент нет
                    // возможно до обновления приходила корявая дата, которую нужно было обрабатывать
                    // после обновления дата приходит нормальная и после обработки стала возникать ошибка NaN
                    //let dataStart = date.getDate().toString().padStart(2, '0') + "." + (date.getMonth() + 1).toString().padStart(2, '0') + "." + date.getFullYear().toString();
                    let dataStart = dealInfo['BEGINDATE'];
                    if(dealInfo['SOURCE_ID'] !== '2'){
                        realtheme = sliderObject.$('[name="DATA[subject]"]').val('Ответ на обращение № ' + dealInfo['ID'] + ' от ' + dataStart).attr('readonly', true);
                    }else{
                        if (IDobr !== '') {
                            realtheme = sliderObject.$('[name="DATA[subject]"]').val('Ответ на обращение № ' + IDobr + ' от ' + dataStart).attr('readonly', true);
                        }
                    }
                    otvet = 'answer_short_text_20598106=' + dealInfo['ID'] + '&answer_short_text_41840229=' + statusName + '&answer_short_text_42055492=' + dealInfo['UF_CRM_1615483178917'];

                    /*второй вариант*/
                    smailTPL = '<br/><br/><br/><table class="tbl-smile" style="width: 540px; border: 0; margin: 0 auto;">\n' +
                        '\t\t\t\t<tbody>\n' +
                        '\t\t\t\t<tr>\n' +
                        '\t\t\t\t\t<td colspan="3" style="text-align: center; font-size: 22px; padding-bottom: 10px;">\n' +
                        '\t\t\t\t\t\t Пожалуйста, оцените качество ответа!\n' +
                        '\t\t\t\t\t</td>\n' +
                        '\t\t\t\t</tr>\n' +
                        '\t\t\t\t<tr>\n' +
                        '\t\t\t\t\t<td style="text-align: center; width: 30%;">\n' +
                        ' <a' +
                        ' href="https://forms.yandex.ru/cloud/630f2d03013b7068f7073d6d/?'+otvet+'&answer_short_text_20598126=' + IDobr + '&answer_choices_20598139=31413720" title="Вопрос решен"><img alt="Вопрос решен" src="https://uralsbyt.ru/local/img/smile-gr.jpg" style="height: 105px;"></a>\n' +
                        '\t\t\t\t\t</td>\n' +
                        '\t\t\t\t\t<td style="text-align: center; width: 40%;">\n' +
                        ' <a href="https://forms.yandex.ru/cloud/630f2d03013b7068f7073d6d/?'+otvet+'&answer_short_text_20598126=' + IDobr + '&answer_choices_20598139=31413777" title="Вопрос решен частично"><img alt="Вопрос решен частично" src="https://uralsbyt.ru/local/img/smile-yl.jpg" style="height: 105px;"></a>\n' +
                        '\t\t\t\t\t</td>\n' +
                        '\t\t\t\t\t<td style="text-align: center; width: 30%;">\n' +
                        ' <a href="https://forms.yandex.ru/cloud/630f2d03013b7068f7073d6d/?'+otvet+'&answer_short_text_20598126=' + IDobr + '&answer_choices_20598139=31413778" title="Вопрос не решен"><img alt="Вопрос не решен" src="https://uralsbyt.ru/local/img/smile-rd.jpg" style="height: 105px;"></a>\n' +
                        '\t\t\t\t\t</td>\n' +
                        '\t\t\t\t</tr>\n' +
                        '\t\t\t\t</tbody>\n' +
                        '\t\t\t\t</table><br/><h3>Ваш «Уралэнергосбыт»</h3>' +
                        '<p style="color: #858585; font-style: italic">Отправка автоматическая, не отвечайте на данный почтовый ящик</p>' +
                        '<a href="https://uralsbyt.ru/" target="_blank">www.uralsbyt.ru</a><br/>' +
                        '<img src="https://uralsbyt.ru/local/img/logo_ues.jpg" />';

                    localStorage.setItem('smailTPL', smailTPL);
                    if (themeMailVal) {
                        if (themeMailVal === 'Ответ на обращение №') {
                            themeMailVal = sliderObject.$('[name="DATA[subject]"]').val(realtheme);
                        } else {
                            BX.ajax({
                                url: '/local/lib/ajax/getNameElIblock.php',
                                data: {
                                    iblockCode: 'namesDocumentsNetworkOrganizations'
                                },
                                method: 'POST',
                                dataType: 'json',
                                onsuccess: function(data) {
                                    const cleanedData = data.map(item => item.replace(/[^a-zA-Zа-яА-ЯёЁ0-9]/g, '').trim().toLowerCase());
                                    const themeBeforeSlash = themeMailVal.split('/')[0].trim().replace(/[^a-zA-Zа-яА-ЯёЁ0-9]/g, '').toLowerCase();

                                    if (cleanedData.includes(themeBeforeSlash)) {
                                        realtheme = sliderObject.$('[name="DATA[subject]"]').val('Заявка на допуск прибора учета по обращению № ' + dealInfo['ID'] + ' от ' + dataStart).attr('readonly', true);
                                        document.cookie = "namesDocumentsNetworkOrganizations=true; max-age=10800; path=/";
                                    }
                                },
                                onfailure: function(error) {
                                    console.log('Error:', error);
                                }
                            });
                        }
                    }
                },
            });
        }

        smailTPL = localStorage.getItem('smailTPL');
        sliderObject.$('.crm-activity-email-create-template').on('click', function (event) {
            var usrMt = JSON.parse(localStorage.getItem('usrMt'));
            if(!!usrMt){
                var domMenu = sliderObject.document.getElementById('menu-popup-crm-activity-email-0-template-menu');
                var leftMenuOffset = '-' + domMenu.offsetLeft/1.4 +'px';
                domMenu.querySelectorAll('.submenu-template').forEach((subMenu, index) => {
                    subMenu.style.left = leftMenuOffset;
                });
                if(domMenu.style.display === 'block') {
                    if(domMenu.querySelector('.template-mail'))
                        return;

                    domMenu.querySelector('.menu-popup-items').appendChild(createSpanMenu('Шаблоны ТЭ ФЛ', 1, leftMenuOffset));
                    domMenu.querySelector('.menu-popup-items').appendChild(createSpanMenu('Шаблоны ЭЭ ФЛ', 2, leftMenuOffset));

                    const menuItems = domMenu.querySelectorAll('.menu-popup-item');
                    menuItems.forEach((menuItem, index) => {
                        const menuItemText = menuItem.querySelector('.menu-popup-item-text').textContent;
                        const clonedMenuItem = menuItem.cloneNode(true);
                        clonedMenuItem.addEventListener('click', function(e) {
                            domMenu.querySelectorAll('.menu-popup-item')[index].click();
                        });

                        if (!!usrMt[menuItemText]) {
                            domMenu.querySelector('.submenu-template-index-'+usrMt[menuItemText]['SORT']).appendChild(clonedMenuItem);
                            menuItem.style.display = 'none';
                        }
                    });
                }
            }
        });

        if(localStorage.getItem('duble') !== '') {
            if (sliderObject.document.querySelector('.block-submit') === null) {
                sliderObject.$('.main-mail-form-footer-buttons-wrapper').prepend('<span class="block-submit"' +
                    ' style="cursor: pointer"></span>');
            }
        }


        if (sliderObject.document.querySelector('.block-submit') === null) {
            sliderObject.$('.main-mail-form-footer-buttons-wrapper').prepend('<span class="block-submit"></span>');
        }

        sliderObject.$('.block-submit').off().on('click', function (event) {
            sliderObject.$('.block-submit').css('display: none');
            var startHtmlMess = sliderObject.$('input[name="dummy_DATA[message]"]').val();
            /**
             * пишем письмо в хайлоад блок
             * @type {{mail: string, save: string, id: *, text: (*|[]|string)}}
             */

            let tpl = '';
            let tplD = '';
            let mailDuble = '';
            let DopTplService = '';
            let i = 0;
            if(localStorage.getItem('duble') !== ''){
                let arDuble = JSON.parse(localStorage.getItem('duble'));
                if(arDuble){
                    let iter = -1;
                    $.each(arDuble, function(iDuble,vDuble){
                        iter++;
                        let theme = Theme(vDuble['UF_CRM_THEME_OBRASHCHENIYA']);

                        let emailClient = vDuble.UF_CRM_1635254420;
                        if(emailClient === null){
                            emailClient = $('.crm-entity-widget-client-contact-email').text();
                        }
                        // let kanal = KanalSvyazy(vDuble.dfield.SOURCE_ID, emailClient);
                        if(theme === 'Y' ){
                            if(vDuble['ID'] === realDealID){
                                //  tpl = vDuble['UF_CRM_1615483178917'].trim();
                                var idDuble = '';
                                if(iDuble === 1){
                                    idDuble = arDuble[0]['ID']
                                }else if(arDuble[1]){
                                    idDuble = arDuble[1]['ID']
                                }else{
									return;
								}
                                let Nparam = {
                                    ID: idDuble,
                                    search: 'Y',
                                };
                                GetAjaxSaveMailDeal(Nparam, 'Y');
                                let mailDuble = localStorage.getItem('mailduble');
                                setTimeout(function () {
                                    if(mailDuble === null || mailDuble === 'null' || mailDuble === ''){

                                        let Sparam = {
                                            ID: realDealID,
                                            save: 'Y',
                                            EMAIL_TEXT: startHtmlMess,
                                            EMAIL: localStorage.getItem('emailObr')
                                        };
                                        GetAjaxSaveMailDeal(Sparam, 'N');

                                    }else{
                                        let Sparam = {
                                            ID: realDealID,
                                            save: 'Y',
                                            EMAIL_TEXT: startHtmlMess,
                                            EMAIL: localStorage.getItem('emailObr')
                                        };
                                        GetAjaxSaveMailDeal(Sparam, 'N');
                                        tpl = vDuble['UF_CRM_1615483178917'].trim();
                                        mailDuble = JSON.parse(mailDuble);
                                        if(tpl === 'ЭЭ ФЛ'){
                                            tpl = 'te';
                                            DopTplService = MailAddTplAutoResponse(tpl);
                                        }else if(tpl === 'ТЭ ФЛ'){
                                            tpl = 'ee';
                                            DopTplService = MailAddTplAutoResponse(tpl);
                                        }

                                        tplD =  DopTplService + removeRespectedLines(mailDuble['UF_EMAIL_TEXT']);

                                        if(tplD === ''){
                                            if(tpl === 'ЭЭ ФЛ'){
                                                tpl = 'te';
                                               // tplD =  MailtplAutoResponse(tpl);
                                            }else if(tpl === 'ТЭ ФЛ'){
                                                tpl = 'ee';
                                               // tplD =  MailtplAutoResponse(tpl);
                                            }

                                        }
                                        i = 1;

                                        sliderObject.$('iframe.bx-editor-iframe').contents().find('body').html(startHtmlMess +tplD + smailTPL);
                                        ClearLocalStorage();
                                        sliderObject.$('.main-mail-form-submit-button').click();
                                    }
                                }, 1500)
                            }

                             if(vDuble['ID'] !== realDealID){
                                if(i===1){
                                    return false;
                                }
                                tpl = vDuble['UF_CRM_1615483178917'].trim();
                                let Nparam = {
                                    ID: vDuble['ID'],
                                    search: 'Y',
                                };
                                console.log(Nparam);
                                GetAjaxSaveMailDeal(Nparam, 'Y');
                                // setTimeout(function () {}, 500)
                                let mailDuble = localStorage.getItem('mailduble');
                                console.log(mailDuble);

                                setTimeout(function () {
                                    if(mailDuble === null || mailDuble === 'null' || mailDuble === ''){
                                        let Sparam = {
                                            ID: realDealID,
                                            save: 'Y',
                                            EMAIL_TEXT: startHtmlMess,
                                            EMAIL: localStorage.getItem('emailObr')
                                        };
                                        GetAjaxSaveMailDeal(Sparam, 'N');
                                    }else{
                                        mailDuble = JSON.parse(mailDuble);
                                        if(tpl === 'ЭЭ ФЛ'){
                                            tpl = 'ee';
                                            DopTplService = MailAddTplAutoResponse(tpl);
                                        }else if(tpl === 'ТЭ ФЛ'){
                                            tpl = 'te';
                                            DopTplService = MailAddTplAutoResponse(tpl);
                                        }

                                        tplD =  DopTplService + removeRespectedLines(mailDuble['UF_EMAIL_TEXT']);
                                    }
                                    if(tplD === ''){
                                        if(tpl === 'ЭЭ ФЛ'){
                                            tpl = 'ee';
                                            //tplD =  MailtplAutoResponse(tpl);
                                        }else if(tpl === 'ТЭ ФЛ'){
                                            tpl = 'te';
                                           // tplD =  MailtplAutoResponse(tpl);
                                        }
                                    }

                                    sliderObject.$('iframe.bx-editor-iframe').contents().find('body').html(startHtmlMess +tplD + smailTPL);
                                    ClearLocalStorage();
                                    sliderObject.$('.main-mail-form-submit-button').click();

                                }, 1500)
                            }

                        }
                    });
                }
            }
            const currentSubject = sliderObject.$('[name="DATA[subject]"]').val();
            // sliderObject.$('.bxhtmled-textarea').val(startHtmlMess + smailTPL);
            var dealId = document.location.href.match(/\/(\d+)\//)[1];


            if (!currentSubject.startsWith('Заявка на допуск прибора учета по обращению №')) {
                sliderObject.$('iframe.bx-editor-iframe').contents().find('body').html(startHtmlMess + smailTPL);
                localStorage.setItem('IDobr', '');
                localStorage.setItem('dealIDstor', '');
                localStorage.setItem('dataStartDeal', '');
                localStorage.setItem('emailObr', '');
                localStorage.setItem('smailTPL', '');
            } else {
                // Если тема начинается с указанной строки, просто добавляем начальное сообщение
                sliderObject.$('iframe.bx-editor-iframe').contents().find('body').html(startHtmlMess);
                document.cookie = `namesDocumentsNetworkOrganizations=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
            }

            setTimeout( function () {
                sliderObject.$('.main-mail-form-submit-button').click();
            }, 2000)


            if(!!dealId) {
                BX.ajax({
                    url: '/local/tools/updateReportMail.php',
                    data: {id: dealId},
                    method: 'POST',
                    cache: false,
                });
            }

        });
    }
});

/*end event editor mail*/

/*SECTION_VISIBILITY.saveIS = function () {
    let workDate = document.querySelector('#input-opt');

    //let dealPUNum = document.querySelector("[name='UF_CRM_1617651569886']").value = workDate.value;
    let position = '', puNum = '';
    if (document.querySelector(".guid-position").classList.contains('disable-popup-el')) {
        position = document.querySelector(".guid-postion-input").value;
    }
    if (document.querySelector(".pu-row").classList.contains('disable-popup-el')) {
        puNum = ''
    } else {
        puNum = document.querySelector('.pu-num').value;
    }
    document.querySelector("[name='UF_CRM_1621840742443']").value = document.querySelector('#input-opt').value;
    document.querySelector("[name='UF_CRM_1621840078747']").value = position;
    document.querySelector("[name='UF_CRM_1621840063304']").value = puNum;
    document.querySelector("[name='UF_CRM_1621840093716']").value = '1';

    SECTION_VISIBILITY.dialog.Close();
}*/
function checkCookie(cookieName) {
    let cookies = document.cookie.split(';');
    for (let i = 0; i < cookies.length; i++) {
        let cookie = cookies[i].trim();
        // Проверяем, начинается ли строка куки с нужного имени
        if (cookie.indexOf(cookieName + "=") === 0) {
            return true;
        }
    }
    return false;
}

BX.ready(() => {
    const urlDeal = document.location.href;
    if(urlDeal.includes('/crm/deal/details/') && checkCookie('namesDocumentsNetworkOrganizations')){
        document.cookie = `namesDocumentsNetworkOrganizations=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
    }

    $('.ui-btn.main-mail-form-footer-button.ui-btn-link.main-mail-form-cancel-button').on('click', function() {
        document.cookie = `namesDocumentsNetworkOrganizations=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;`;
    });

    let taskDetails = document.querySelector('.task-view-buttonset');
    if (taskDetails) {
        let taskID = document.location.href.split('/tasks/task/view/')[1].split('/')[0];
        BX.ajax.get(
            '/local/tools/taskResponsible.php?taskID=' + taskID,
            {},
            function (data) {
                let hide = JSON.parse(data);
                if (hide.hide === false) {
                    taskDetails.style = 'display:block!important';
                }
            }
        );
    }

    /*var searchParams = new URLSearchParams(document.location.search);
    var companyID = searchParams.get("company_id");
    if (companyID !== null) {
        var code = '3';
        BX.ajax.get(
            '/local/tools/sendToIS.php?companyId=' + companyID + '&code=' + code,
            {},
            function (data) {
                data = JSON.parse(data);
                SECTION_VISIBILITY.dialog = new BX.CDialog({
                    'title': 'Выберите дополнительные параметры для отправки в ИС Энергоучет',
                    'content': `
                                            <h2>Выберите дату предполагаемую дату работ</h2>
                                            <input type="text" id="input-opt" style="display: none" />
                                                <div id="pick-opt"></div>
                                            <div class="flex-parent">
                                            <div class="pu-row ${data.listPU.style}">
                                                <h2>Номер ПУ</h2>
                                                <select class="pu-num" >
                                                <option disabled>Выберите номер ПУ</option>
                                                <option value="${data.listPU.values}">${data.listPU.values}</option>
                                                </select>
                                            </div>
                                            <div class="guid-position-row" >
                                                <h2>Место установки пу</h2>
                                                <select class="guid-position ${data.position.select}">
                                                <option disabled>Выберите позицию</option>
                                                <option value="${data.position.values}">${data.position.values}</option>
                                                </select>
                                                <input class="guid-postion-input ${data.position.input}" type="text"/>
                                            </div>
                                            </div>
                                            <div><input type="text" value="02.06.2023" name="date" onclick="BX.calendar({node: this, field: this, bTime: false});"></div>
                                            <br>
                                            <button class="ui-btn ui-btn-success" onclick="SECTION_VISIBILITY.saveIS(this)">Отправить</button>
                                            `,
                    'width': 600,
                    'height': 600
                });
                picker.attach({
                    target: "input-opt",
                    container: "pick-opt",
                    disableday: data.dates,
                    startmon: true
                });
            }
        );
    }*/
})

// Функция для удаления строки с "Уважаемая" или "Уважаемый" до <br>
function removeRespectedLines(text) {
    const greetings = ["Уважаемый", "Уважаемая"];
    let startIndex = -1;

    // Находим начало приветствия
    for (const greeting of greetings) {
        startIndex = text.indexOf(greeting);
        if (startIndex !== -1) break;
    }

    // Если приветствие не найдено, возвращаем исходный текст
    if (startIndex === -1) return text;

    // Ищем первую точку или восклицательный знак после приветствия
    let endIndex = -1;
    for (let i = startIndex; i < text.length; i++) {
        if (text[i] === '.' || text[i] === '!') {
            endIndex = i + 1; // включаем сам символ
            break;
        }
    }

    // Если нашли символ конца строки - вырезаем этот фрагмент
    if (endIndex !== -1) {
        return text.substring(0, startIndex) + text.substring(endIndex);
    }

    // Если не нашли - вырезаем от приветствия до конца строки
    return text.substring(0, startIndex);
}

function ClearLocalStorage(){
    localStorage.setItem('IDobr', '');
    localStorage.setItem('dealIDstor', '');
    localStorage.setItem('dataStartDeal', '');
    localStorage.setItem('emailObr', '');
    localStorage.setItem('smailTPL', '');
    localStorage.setItem('RealIDobr', '');
    localStorage.setItem('mailduble', '');
    localStorage.setItem('duble', '');
}

function GetAjaxSaveMailDeal(param, marker){
    BX.ajax({
        url: '/local/lib/services/auto_response/search_deal.php',
        data: param,
        method: 'POST',
        cache: false,
        async: false,
        onsuccess: function(data){
            if(marker === 'Y'){
                localStorage.setItem('mailduble', data)
            }


        }
    });
}

function Theme(idTheme) {
    var res = "Y";
    switch (idTheme) {
        case '3353707': // заключение
        case '3128987':
        case '3128988':
        case '3128962':
        case '3128985':
        case '3128963':
        case '3221582':  // расторжение
        case '3128940': // внесение изменений в базу
        case '3128957': // справки выдача
            return res;
        default:
            return 'N';
    }
}

function KanalSvyazy(idKanala, email=null) {
    var res = 'Y';
    switch (idKanala) {
        case '2':
            return res;

        default:
            if(email===null){
                return 'N';
            }else{
                return res;
            }


    }

}

function GetAjaxSearhDeal(ID_DEAL){
    BX.ajax({
        url: '/local/lib/services/auto_response/search_deal.php',
        data: {id: ID_DEAL, save: 'N'},
        method: 'POST',
        cache: false,
        onsuccess: function(data){
            console.log(data)
            localStorage.setItem('duble', data)

        }
    });
}

function MailtplAutoResponse(TypeService){
    let tpl = '';
    switch (TypeService){
        case 'ee':
            tpl = '<div>Дополнительно сообщаем, если у Вас был вопрос по услуге электроэнергия, то информация будет предоставлена после завершения рассмотрения вопроса.</div>';
            return tpl;
        case 'te':
            tpl = '<div>Дополнительно сообщаем, если у Вас был вопрос по услуге отопление и горячее водоснабжение, то информация будет предоставлена после завершения рассмотрения вопроса.</div>';
            return tpl;

    }
}

function MailAddTplAutoResponse(TypeService){
    let tpl = '';
    switch (TypeService){
        case 'ee':
            tpl = '<div><p>В части электроэнергии: </p></div>';
            return tpl;
        case 'te':
            tpl = '<div><p>В части теплоэнергии: </p></div>';
            return tpl;

    }
}