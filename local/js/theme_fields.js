const PROPERTY_ACTUALNOST = 'PROPERTY_276';
const PROPERTY_ACTUALNOST_KEY_NO = 152;

function extractObjectIdFromUrl() {
    const url = window.location.href;
    const matches = url.match(/company_id=(\d+)/);
    return matches ? matches[1] : null;
}

const selectController = function (element) {
    if (element.length === 1 && element.find('input[name="PARAMS[CATEGORY_ID]"]').length === 1) {

         /**----Функция для проверки появления элемента на странице----- */
         function elementReady(observeEl, selector) {
            return new Promise(resolve => {
                const observer = new MutationObserver((mutations, obs) => {
                    if (document.querySelector(selector)) {
                        resolve(document.querySelector(selector)); // Промис выполнен, элемент найден
                        obs.disconnect();
                    }
                });

                observer.observe(observeEl, { childList: true, subtree: true });
            });
        }

          /**-------Функция для определения типа лицевого счета ------------ */
        function definitionTipLitsevogoScheta({ companyId, dealId }) {

            if ((companyId > 0 && companyId !== undefined && companyId !== null) || (dealId !== undefined && dealId > 0)) {
                BX.ajax({
                    url: '/local/tools/deal/getTypeAccount.php',
                    data: { companyId: companyId, dealId: dealId },
                    method: 'POST',
                    dataType: 'json',
                    onsuccess: function (data) {
                        element.find('select[name=UF_CRM_TYPE_ACCOUNT] > option').each((index, obj) => {
                            if ($(obj).val() !== data.id && $(obj)[0].selected) {
                                $(obj)[0].removeAttribute("selected");
                            }
                            else if ($(obj).val() === data.id && !$(obj)[0].selected) {
                                $(obj)[0].setAttribute("selected", "selected");
                            }
                        });

                        // ======================================================= //

                        const callId = localStorage.getItem("call_id");

                        const callIdElement = element.find('input[name=UF_CRM_1751962122844]')

                        if (callId && callIdElement) {
                            callIdElement.val(callId);
                            // localStorage.removeItem("call_id");
                        }

                        // ======================================================= //

                        const isResetFields = companyId ? true : false;
                        filterThemeFields(data.id, isResetFields);
                    },
                });
            }
        }

         /**------Функция фильтрации элементов в выпадающем списке "Группа тем" ------ */
        function filterThemeFields (id, isResetFields) {
            if (isResetFields) {
                /** Сбрасываем значения в полях "ГРУППА ТЕМ" и "ТЕМА ОБРАЩЕНИЯ", если в них что-то выбрано */
                hideOptions("UF_CRM_GROUP_THEME");
                hideOptions("UF_CRM_THEME_OBRASHCHENIYA");
            }

            /* ------------- Вызов метода AJAX для получения элементов инфоблока("ГРУППА ТЕМ") ------------- */

            if(id !== "") {

                BX.ajax({
                    url: '/local/lib/ajax/getThemeFields.php',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        'IBLOCK_TYPE_ID': 'lists', //Тип инфоблока (группа инфоблоков)
                        'IBLOCK_ID': '54', //код инфоблока, IBLOCK_ID
                        'FILTER': {'PROPERTY_TYPE_PERSONAL_ACCOUNT' : id,  'ACTIVE': 'Y'},
                        'SELECT': ['ID'],
                    },
                    onsuccess: function(result) {

                        if (result.error) {
                            console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
                        } else {

                            const resData = result.data;
                            /** Получаем ID каждого элемента option */
                            const OptionId = [];
                            resData.forEach( function(item) {
                                OptionId.push(item.ID)
                            })

                            /**  фильтруем элементы в поле "ГРУППА ТЕМ" */

                            function getUfSrmGroupTheme() {
                                return new Promise((resolve) => {
                                    const intervalId = setInterval(() => {
                                        const ufSrmGroupTheme = element.find('select[name=UF_CRM_GROUP_THEME]')[0];
                                        if (ufSrmGroupTheme) {
                                            element.find('select[name=UF_CRM_GROUP_THEME] > option').each((index, obj) => {

                                                if ($(obj).val() === "" || Array.isArray(OptionId) && OptionId.indexOf($(obj).val()) !== -1) {
                                                    $(obj).show();
                                                } else {
                                                    $(obj).hide();
                                                }
                                            });
                                            resolve(true);
                                            clearInterval(intervalId);
                                        }
                                    }, 100);
                                });
                            }

                            getUfSrmGroupTheme();
                            return OptionId;
                        }
                    },
                    onfailure: function (error) {
                        console.error(error);
                    }
                });
            }
        }

         /**---- Функция для скрытия элементов выпадающих списков options ---- */

         function hideOptions(resetSelectName) {
            const select = element.find(`select[name=${resetSelectName}] > option`)[0];
            if(select) {
                select.selected = true;
            }
            /* ------------------- Скрываем все option, кроме "выбрать все" ------------------- */
            element.find(`select[name=${resetSelectName}] > option`).each((index, obj) => {
                if ($(obj).val() === "") {
                    $(obj).show();
                }
                else {
                    $(obj).hide();
                }
            });
        }

          /**----Функция для создания массива тем после запроса------ */
          function getThemesArray(data) {
            const TemaArray_Temp =[];

            resData = data;

            data.map(function(item){
                podskazka = "";
                if (item["PROPERTY_168"]){
                    podskazka = item["PROPERTY_168"]["TEXT"]
                }
                let isNotActiveTheme = (item[PROPERTY_ACTUALNOST])
                    && (item[PROPERTY_ACTUALNOST] == PROPERTY_ACTUALNOST_KEY_NO);
                if (isNotActiveTheme) {
                    //  console.log('Тема ', item['NAME'], 'не актуальна!');
                } else {
                    TemaArray_Temp.push([
                        item["PROPERTY_169"],
                        item["ID"],
                        item["NAME"],
                        podskazka,
                    ]);

                }
            });

            return TemaArray_Temp;
        }


        function waitForDOM () {

            /* --------------------------- Ищем поля во фрейме -------------------------- */

            let FrameContent = element;
            let GruppaTem =  FrameContent.find('select[name=UF_CRM_GROUP_THEME]');
            let TemaObrasheniya =  FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA]');

            /*---------------Кнопка "Изменить"----------------*/
            const changeBtn = FrameContent.find(".ui-entity-editor-header-edit-lnk");

            //Получаем "company_id" и отправляем запрос на определение типа ЛС
            let params = (new URL(document.location)).searchParams;
            const companyId = params.get("company_id");

            definitionTipLitsevogoScheta({ companyId });

            !changeBtn && hideOptions("UF_CRM_GROUP_THEME");

            //Если в селекте "Группа тем" есть option и в селекте "Тема обращения" есть option
            if (GruppaTem.length != 0 && TemaObrasheniya.length != 0) {
                //Если ЕЛС то в UF_CRM_GROUP_THEME выводим только ФЛ
                if (window.location.href.includes('parentTypeId=136') && window.location.href.includes('parentId=')) {
                    BX.ajax({
                        url: '/local/lib/ajax/getThemeFields.php',
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            'IBLOCK_TYPE_ID': 'lists',
                            'IBLOCK_ID': '54',
                            'FILTER': {'ACTIVE': 'Y', 'PROPERTY_TYPE_PERSONAL_ACCOUNT': '3442375'},
                            'SELECT': ['ID'],
                        },
                        onsuccess: function(result) {
                            const ufSrmGroupTheme = element.find('select[name=UF_CRM_GROUP_THEME]')[0];
                            const options = ufSrmGroupTheme.querySelectorAll('option');

                            const validIDs = result.data.map(item => item.ID);

                            options.forEach(option => {
                                if (!validIDs.includes(option.value)) {
                                    option.style.display = 'none';
                                }
                            });
                        },
                        onfailure: function (error) {
                            console.error(error);
                        }
                    });
                }

                GruppaTemArray2 = [];
                FrameContent.find('select[name=UF_CRM_GROUP_THEME] > option').each((index, obj) => {
                    if ($(obj).val() !== "") GruppaTemArray2.push($(obj).val());
                });

                let TemaArray = {};

                //console.log('Данные по массивам инфоблоков');
                for (var t = 0; t < GruppaTemArray2.length; t++) {
                    /* ----------- формируем параметры запроса с фильтром по коду темы ---------- */
                    let Arkey = GruppaTemArray2[t]; // - ключ массива (код темы)

                    /* ------------- Вызов метода AJAX для получения элементов инфоблока Тема------ */
                    let data = {
                        'IBLOCK_TYPE_ID': 'lists', //Тип инфоблока (группа инфоблоков)
                        'IBLOCK_ID': '55', //код инфоблока, IBLOCK_ID
                        'FILTER': { 'PROPERTY_169': Arkey, 'ACTIVE': 'Y' },  // код группы тем
                        'SELECT': ['PROPERTY_168', 'PROPERTY_169', 'PROPERTY_276'],
                    }
                    let oId = extractObjectIdFromUrl();
                    if(oId){
                        data['OBJECT_ID'] = oId;
                    }

                    BX.ajax({
                        url: '/local/lib/ajax/getThemeFields.php',
                        method: 'POST',
                        dataType: 'json',
                        data: data,
                        onsuccess: function (result) {

                            if (result.error) {
                                console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
                            }
                            else {
                                if (result.more) { //Показать следующий инфоблок
                                    result.next;
                                }

                                //ПОСЛЕ ПРОВЕРКИ УДАЛИТЬ
                                // TemaArray_Temp =[];

                                // resData = result.data;

                                // result.data.map(function(item){
                                //     podskazka = "";
                                //     if (item["PROPERTY_168"]){
                                //         podskazka = item["PROPERTY_168"]["TEXT"]
                                //     }
                                //     let isNotActiveTheme = (item[PROPERTY_ACTUALNOST])
                                //         && (item[PROPERTY_ACTUALNOST] == PROPERTY_ACTUALNOST_KEY_NO);
                                //     if (isNotActiveTheme) {
                                //         //  console.log('Тема ', item['NAME'], 'не актуальна!');
                                //     } else {
                                //         TemaArray_Temp.push([
                                //             item["PROPERTY_169"],
                                //             item["ID"],
                                //             item["NAME"],
                                //             podskazka,
                                //         ]);

                                //     }
                                // });

                                const TemaArray_Temp = getThemesArray(result.data);

                                TemaArray[Arkey] = TemaArray_Temp;
                                onUF_CRM_GROUP_THEMEchange(false);
                            }
                        }
                    });
                }

                if (GruppaTem.length && TemaObrasheniya.length && !changeBtn) {
                    let TemaObrasheniyaOption = FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option');
                    TemaObrasheniyaOption.each(function () {
                        if (this.value == "") {
                            $(this).show();
                        } else {
                            $(this).hide();
                        }
                    });
                    FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option')[0].selected = true;
                }

                /* ----------------- Событие на изменение поля "ГРУППА ТЕМ" ----------------- */
                GruppaTem.on('change', GruppaTem, function () {
                    if (GruppaTem.length && TemaObrasheniya.length) {
                        //   console.log('%c Проверка длинны полей / запуск функции', 'Background: MediumVioletRed; color: #fff;');
                        onUF_CRM_GROUP_THEMEchange();
                    }
                });

                /* ----------------- Событие на изменение поля "ТЕМА ОБРАЩЕНИЯ" ----------------- */
                TemaObrasheniya.on('change', TemaObrasheniya, function () {
                    /* -------------------- получаем id option из списка тем -------------------- */
                    let alertID = FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] option:selected').val();
                    /* -------------------- по id нужно найти элемент массива ------------------- */
                    alertMessage = TemaArray[GruppaTemValue].filter(element => element[1] == alertID);
                    // console.log('%c массив для alert', 'Background: MediumVioletRed; color: darkblue;', alertMessage);

                    if (alertMessage[0][3] !== "") {
                        /* var popup = new BX.CDialog({
                             'title': 'Подсказка',
                             'content': alertMessage[0][3],
                             'width': 600, // ширина окна
                             'height': 300, // высота окна
                             'draggable': true,
                             'resizable': true,
                             'buttons': [BX.CDialog.btnClose]
                         });
                         popup.Show();*/
                        let popup = BX.PopupWindowManager.create("popup-message " + alertID, null, {
                            content: alertMessage[0][3],
                            width: 500, // ширина окна
                            height: 400, // высота окна
                            zIndex: 100, // z-index
                            closeIcon: {
                                // объект со стилями для иконки закрытия, при null - иконки не будет
                                opacity: 1
                            },
                            titleBar: 'Подсказка',
                            closeByEsc: true, // закрытие окна по esc
                            darkMode: false, // окно будет светлым или темным
                            autoHide: true, // закрытие при клике вне окна
                            draggable: true, // можно двигать или нет
                            resizable: true, // можно ресайзить
                            min_height: 200, // минимальная высота окна
                            min_width: 200, // минимальная ширина окна
                            lightShadow: true, // использовать светлую тень у окна
                            angle: true, // появится уголок
                            overlay: {
                                // объект со стилями фона
                                backgroundColor: 'black',
                                opacity: 500
                            },
                            buttons: [],
                            events: {
                                onPopupShow: function () {
                                    // Событие при показе окна
                                },
                                onPopupClose: function () {
                                    // Событие при закрытии окна                
                                }
                            }
                        });

                        popup.show();
                    }
                });

                // Функция фильтрования
                function onUF_CRM_GROUP_THEMEchange(change = true) {
                    /* ------------------------- значение из группы тем ------------------------- */
                    /**Получаем текст из выбранной группы */
                    GruppaTemText = FrameContent.find('select[name=UF_CRM_GROUP_THEME] option:selected').text();
                    /**Получаем значение value у выбранной группы */
                    GruppaTemValue = FrameContent.find('select[name=UF_CRM_GROUP_THEME] option:selected').val();
                    // console.log('%c Массив тем по выбранной группе', 'Background: DarkSlateGray; color: #fff;', TemaArray[GruppaTemValue]);

                    let TemaObrasheniyaOption = FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option');

                    /* - Если в группе тем "не выбрано",скрываем в темах все кроме "не выбрано" - */
                    if (GruppaTemText == "не выбрано") {
                        //    console.log('%c ВЫБРАННАЯ ГРУППА ТЕМ = ""', 'Background: MidnightBlue; color: yellow;', GruppaTemValue);
                        FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option')[0].selected = true;
                        /* ------------------------- Скрываем все option тем ------------------------- */
                        TemaObrasheniyaOption.each(function () {
                            if (this.value == "") {
                                $(this).show();
                            }
                            else {
                                $(this).hide();
                            }
                        });
                    }

                    /* ------------------------ список option в поле темы ----------------------- */
                    OptionID = [];
                    TemaArray[GruppaTemValue]?.forEach(function (item) {
                        OptionID.push(item[1]);
                    });
                    // console.log('%c Список ID options', 'Background: DarkSlateGray; color: orange;', OptionID);

                    /*----- Меняем первоначально значение поля ТЕМА ОБРАЩЕНИЯ на "НЕ ВЫБРАНО", если сработало изменение -----*/
                    if (change) {
                        //  console.log('%c CHANGE = ""', 'Background: MidnightBlue; color: yellow;', GruppaTemValue);
                        FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option')[0].selected = true;
                    }

                    //Перебираем значения опций во втором списке по одной
                    TemaObrasheniyaOption = FrameContent.find('select[name=UF_CRM_THEME_OBRASHCHENIYA] > option');
                    // console.log('%c TemaObrasheniyaOption', 'Background: DarkOliveGreen; color: #fff;', TemaObrasheniyaOption);
                    TemaObrasheniyaOption.each(function () {
                        if (this.value == "" || Array.isArray(OptionID) && OptionID.indexOf(this.value) !== -1) {
                            $(this).show();
                        } else {
                            $(this).hide();
                        }
                    });
                }

            } else {
                setTimeout(waitForDOM, 300); // Попробовать снова через 300 миллисекунд
            }
        }

        waitForDOM();

        //**----Функция для обработки клика при редактированиии уже заполненной формы-------- */
        async function handleDocumentChangeThemeClick(e) {
            const target = e.target;
            let params = (new URL(document.location)).pathname;
            const dealId = params.split("/")[4];

            //Если клик произошел на кнопке "Изменить" или на поле "Группа тем" или на поле "Тема обращения" при редактировании
            if ((target.getAttribute("class") === "ui-entity-editor-header-edit-lnk" && target.closest('div[data-cid="main"]'))
                || (target.closest("[data-cid=UF_CRM_GROUP_THEME]") && target.getAttribute("class") === "field-item") ||
                (target.closest("[data-cid=UF_CRM_THEME_OBRASHCHENIYA]") && target.getAttribute("class") === "field-item")
            ) {
                //Определить тип лицевого счета и отправить запрос на фильтрацию группы тем
                definitionTipLitsevogoScheta({ dealId });
                if (target.closest("[data-cid=UF_CRM_THEME_OBRASHCHENIYA]") && target.getAttribute("class") === "field-item") {
                    const selectedGroupThemeEl = element.find('div[data-cid=UF_CRM_GROUP_THEME]');
                    const selectedGroupThemeId = selectedGroupThemeEl.find('span[data-id]')[0].getAttribute("data-id");
                    console.debug("ПРОИЗОШЕЛ ВЫЗОВ handleDocumentChangeThemeClick", target);
                    //Вызов ajax для получения актуального списка тем
                    BX.ajax({
                        url: '/local/lib/ajax/getThemeFields.php',
                        method: 'POST',
                        dataType: 'json',
                        data: {
                            'IBLOCK_TYPE_ID': 'lists', //Тип инфоблока (группа инфоблоков)
                            'IBLOCK_ID': '55', //код инфоблока, IBLOCK_ID
                            'FILTER': { 'PROPERTY_169': selectedGroupThemeId, 'ACTIVE': 'Y' },  // код группы тем
                            'SELECT': ['PROPERTY_168', 'PROPERTY_169', 'PROPERTY_276'],
                        },
                        onsuccess: function (result) {

                            if (result.error) {
                                console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
                            }
                            else {
                                if (result.more) { //Показать следующий инфоблок
                                    result.next;
                                }

                                const TemaArray_Temp = getThemesArray(result.data);

                                //массив с id тем обращения
                                const OptionID = [];
                                TemaArray_Temp.forEach(function (item) {
                                    OptionID.push(item[1]);
                                });

                                //Получаем модльное окно с формой, чтоб отследить появление select Тема обращения при быстром редактировании
                                const observeEl = document.querySelector(".ui-page-slider-wrapper");
                                //Ждем, пока элемент select Тема обращения появится в observeEl

                                (async () => {
                                    // Работа с обнаруженным элементом select Тема обращения
                                    const element = await elementReady(observeEl, 'select[name=UF_CRM_THEME_OBRASHCHENIYA]');
                                    const themaObrasheniyaOptions = element.querySelectorAll("option");
                                    themaObrasheniyaOptions.forEach(function (item) {
                                        if (item.value == "" || Array.isArray(OptionID) && OptionID.indexOf(item.value) !== -1) {
                                            item.style.display = "block";
                                        } else {
                                            item.style.display = "none";
                                        }
                                    });
                                })();

                            }
                        }
                    });
                }

            }
        }

        $(document).click((e) => handleDocumentChangeThemeClick(e));
    }
}; //конец-файла

$(document).ready(function () {
    const anyRequestForm = $('form[name^="deal_"]');

    if (anyRequestForm.length) {
        selectController(anyRequestForm);
    }
});

/* -------------------------------------------------------------------------- */
/* -------------------------------------------------------------------------- */

/* --------------- проверяем что это фрейм создания УМШ --------------- */

const urlYMH = window.location.href.split('/crm/deal/details')[1];

if (urlYMH === '/0/?category_id=2' || urlYMH === '/0/?category_id=2&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER') {
    console.log("Страница создания УМШ");

    BX.addCustomEvent("SidePanel.Slider:onLoad", function (event) {
        setTimeout(() => {
            const ChtoBudemUluchshat = document.querySelector('select[name="UF_CRM_1629968878"]');
            const KakBudemUluchshat = document.querySelector('select[name="UF_CRM_1628072517"]');

            function addOptionsFromAPI(select, iblockId, filterProperty) {
                const params = {
                    'IBLOCK_TYPE_ID': 'lists',
                    'IBLOCK_ID': iblockId,
                    'FILTER': { [filterProperty]: filterProperty === 'PROPERTY_456' ? '257' : '259' },
                };

                console.log(params);
                BX.ajax({
                    url: '/local/lib/ajax/getThemeFields.php',
                    method: 'POST',
                    dataType: 'json',
                    data: params,
                    onsuccess: function (result) {
                        if (result.error) {
                            console.error(result.error);
                            return;
                        }

                        const elements = result.data;
                        console.log(elements);

                        elements.forEach((element) => {
                            const option = document.createElement('option');
                            option.value = element.ID;
                            option.text = element.NAME;
                            select.add(option);
                        });
                    },
                    onfailure: function (error) {
                        console.error(error);
                    }
                });
            }

            [ChtoBudemUluchshat, KakBudemUluchshat].forEach((select) => {
                const options = select.querySelectorAll('option');
                console.log(options);

                options.forEach((option) => {
                    option.style.display = option.value === "" ? 'block' : 'none';
                });

                options[0].selected = true;
            });

            addOptionsFromAPI(ChtoBudemUluchshat, '66', 'PROPERTY_456');
            addOptionsFromAPI(KakBudemUluchshat, '60', 'PROPERTY_457');
        }, 500);
    });
}

//Добавление флажка и тултипа на странице /crm/company/details
$(document).ready(function () {
    //Добавление флажка и тултипа на странице /crm/company/details

    //Функция создания тултипа
    function createPopUp(tooltipMarkup, selector) {
         return BX.PopupWindowManager.create(selector, null, {
            content: tooltipMarkup,
            width: 500, // ширина окна
            height: 400, // высота окна
            zIndex: 100, // z-index
            closeIcon: {
                 // объект со стилями для иконки закрытия, при null - иконки не будет
                opacity: 1
            },
            titleBar: 'Подсказка',
            closeByEsc: true, // закрытие окна по esc
            darkMode: false, // окно будет светлым или темным
            autoHide: true, // закрытие при клике вне окна
            draggable: true, // можно двигать или нет
            resizable: true, // можно ресайзить
            min_height: 200, // минимальная высота окна
            min_width: 200, // минимальная ширина окна
            lightShadow: true, // использовать светлую тень у окна
            angle: true, // появится уголок
            overlay: {
                // объект со стилями фона
                backgroundColor: 'black',
                opacity: 500
            },
            buttons: [],
            events: {
                onPopupShow: function() {
                    // Событие при показе окна
                },
                onPopupClose: function() {
                    // Событие при закрытии окна
                }
            }
        });
    }

    const urlCompanyDetails = window.location.href.split('/crm/company/details')[1];
    if (urlCompanyDetails) {
        let tooltipMarkup = "";

        if (!tooltipMarkup) {
            BX.ajax({
                url: '/local/tools/getObjectDocsTooltip.php',
                method: 'GET',
                onsuccess: function (result) {

                    if (result.error){
                        console.log('%c BX.Error','Background: DarkBlue; color: #fff;', result.error());
                    }
                    else {
                        const data = JSON.parse(result);
                        tooltipMarkup = data.tooltip.tooltipMarkup;
                        renderTooltip(tooltipMarkup, true);
                    }
                }
            });
        }

        function getFormHeader() {
            const HEIGHT_COEFFICIENT = 10;
            const WIDTH_COEFFICIENT = 32;

            const headerTitle = document.querySelector(".ui-entity-editor-section .ui-entity-editor-header-title");
            const headerTitleText = headerTitle.querySelector(".ui-entity-editor-header-title-text");
            const headerTitleTextWidth = headerTitleText.offsetWidth;
            const headerTitleTextCoords = headerTitleText.getBoundingClientRect();
            const headerTitleTextHeight = headerTitleText.offsetHeight;
            const headerTitleTextLeft = headerTitleTextCoords.left;
            const headerTitleTextTop = headerTitleTextCoords.top;
            const currentTop = headerTitleTextTop + headerTitleTextHeight + HEIGHT_COEFFICIENT + "px";
            const currentLeft = headerTitleTextWidth + headerTitleTextLeft - WIDTH_COEFFICIENT + "px";
            return { headerTitle, headerTitleText, currentLeft, currentTop };
        }

        function getNeedRequestDocsValue() {
            return new Promise((resolve) => {
                const intervalId = setInterval(() => {
                    const needRequestDocsField = document.querySelector("[data-cid=UF_NEED_REQUEST_DOCS] .field-item");
                    const text = needRequestDocsField?.textContent.trim().toUpperCase();
                    if (text === "ДА") {
                        resolve(text);
                        clearInterval(intervalId);
                    }
                }, 100)
            })
        }

        function getElsSpFieldState() {
            return new Promise((resolve) => {
                const intervalId = setInterval(() => {
                    const els_sp = document.querySelector("[data-cid=PARENT_ID_136] .crm-entity-widget-client-box-name");
                    const text = els_sp?.textContent.trim();
                    resolve(text);
                    clearInterval(intervalId);

                }, 100)
            })
        }

        async function renderTooltip(tooltipMarkup, isShowPopup = false) {
            const selectedValue = await getNeedRequestDocsValue();
            const els_spText = await getElsSpFieldState();

            if(selectedValue.toUpperCase() === "ДА" || !els_spText) {
                const element = `
                <span class="custom-flag">
                    <img src="/local/img/flag.png" alt="Подсказка" width="16" height="16"/>
                </span>`;
                const { headerTitleText, headerTitle, currentLeft, currentTop }= getFormHeader();

                if (headerTitle.querySelector(".custom-flag")) {
                    return;
                }
                headerTitleText.insertAdjacentHTML("afterend", element);

                const customFlagEl = headerTitle.querySelector(".custom-flag");

                let popup = createPopUp(tooltipMarkup, "popup-message-needRequestDocs");
            
                isShowPopup && popup.show();
                const popUpMessage = document.getElementById("popup-message-needRequestDocs");
                popUpMessage.style.left = currentLeft;
                popUpMessage.style.top = currentTop;

                customFlagEl.addEventListener("click", () => {
                    popup.show()
                });
            }
        }

        async function  handleDocumentClick(e) {
            if (e.target.classList.contains("ui-btn-success") && e.target.closest("#cancel_confirmation")) {
                renderTooltip(tooltipMarkup);
            }
            if (e.target.classList.contains("ui-btn-success") && e.target.getAttribute("title")==="[Ctrl+Enter]") {
                renderTooltip(tooltipMarkup);
            }
        }

        $(document).click((e) => handleDocumentClick(e));
    }

    //Добавление флажка на странице /crm/company/list
    const urlCrmCompanyList = window.location.href.split('/crm/company/list')[1];

    if (urlCrmCompanyList) {
        function getTableData(flagEl) {
            const HEIGHT_COEFFICIENT = 15;
            const WIDTH_COEFFICIENT = 20;

            const flagElWidth = flagEl.offsetWidth;
            const flagElCoords = flagEl.getBoundingClientRect();
            const flagElBottom = flagElCoords.bottom;
            const flagElLeft = flagElCoords.left;
            const currentLeft = flagElLeft - flagElWidth - WIDTH_COEFFICIENT + "px";
            const currentTop = flagElBottom + HEIGHT_COEFFICIENT + window.scrollY + "px";

            return { currentLeft, currentTop }
        }

        let tooltipMarkup = "";

        const tableContainer = document.getElementById("CRM_COMPANY_LIST_V12").closest("div[id^=comp_]");

        /**Наблюдение за изменением внутри таблицы */
        const observer = new MutationObserver(mutationRecords => {
            console.log(mutationRecords); // console.log(изменения)
            //**Формируем массив id и узлов (tr) */
            const crmCmpanyListItemsId = [];
            const addedNodes = [];
            for (const record of mutationRecords) {
                if(record.target.nodeName === "TBODY") {
                    for (const addedEl of record.addedNodes) {
                        if (!addedEl.getAttribute("hidden")) {
                            addedNodes.push(addedEl);
                            crmCmpanyListItemsId.push(addedEl.getAttribute("data-id"));
                        }
                    }
                } 
            }

            /**Если есть элементы, вызываем функцию отрисовки тултипа */
            if (addedNodes.length > 0) {
                const crmCompanyList = document.getElementById("CRM_COMPANY_LIST_V12_table").querySelector("tbody");
                if (crmCompanyList) {
                    renderTooltip({itemsArr: addedNodes, idArr: crmCmpanyListItemsId, tooltipMarkup});
                }
            }
          });
          
          observer.observe(tableContainer, {
            childList: true, // наблюдать за непосредственными детьми
            subtree: true, // и более глубокими потомками
            characterDataOldValue: true, // передавать старое значение в колбэк
            characterData: true // наблюдать ли за node.data (текстовое содержимое)
          });

        //Функция отрисовки тултипа 
        async function renderTooltip({itemsArr, idArr, tooltipMarkup}) {

            /**Запрос на подтверждении нужен флажок или нет */
            BX.ajax({
                url: '/local/tools/getObjectsNeedRequestDocs.php',
                data: {objects: idArr},
                method: 'POST',
                dataType: 'json',
                onsuccess: function(data) {

                    for (const item of itemsArr) {
                        const crmCompanyListItemId = item.dataset.id;

                        //Проверка, если id элемента в пришедшем массиве === true, то отрисовываем флажок
                        if (data[crmCompanyListItemId] === true) {
                            const targetCellForFlag = item.querySelectorAll("td")[1];
                            const element = `
                                <span class="custom-flag">
                                    <img src="/local/img/flag.png" alt="Подсказка" width="16" height="16"/>
                                </span>`;
                            
                            targetCellForFlag.insertAdjacentHTML("beforeend", element);
                            const flagEl = targetCellForFlag.querySelector(".custom-flag");

                            let popup = createPopUp(tooltipMarkup, `popup-message-objectNeedRequestDocs${crmCompanyListItemId}`);

                            flagEl.addEventListener("click", () => {
                                popup.show();
                                const popUpMessage = document.getElementById(`popup-message-objectNeedRequestDocs${crmCompanyListItemId}`);
                                const { currentLeft, currentTop } = getTableData(flagEl);

                                // popUpMessage.style.position = "fixed";
                                popUpMessage.style.left = currentLeft;
                                popUpMessage.style.top = currentTop;
                            });
                        }
                    }
            
                },
                onfailure: function(error) {
                    console.error("ОШИБКА ПРИ ЗАПРОСЕ getObjectsNeedRequestDocs:", error);
                }
            });
        } 

        const crmCompanyList = document.getElementById("CRM_COMPANY_LIST_V12_table").querySelector("tbody");

        if (crmCompanyList) {
           /**Запрос за тултипом */
            if (!tooltipMarkup) {
                BX.ajax({
                    url: '/local/tools/getObjectDocsTooltip.php',
                    method: 'GET',
                    onsuccess: function (result) {

                        if (result.error){
                            console.log('%c BX.Error','Background: DarkBlue; color: #fff;', result.error());
                        }
                        else {
                            const data = JSON.parse(result);
                            const crmCompanyListItems = Array.from(crmCompanyList.querySelectorAll("[data-id]")).filter(item => !item.getAttribute("hidden"));
                            const crmCompanyListItemsId = [];
                            for (let i = 1; i < crmCompanyListItems.length; i++) {
                                crmCompanyListItemsId.push(crmCompanyListItems[i].dataset.id);
                            }
                            tooltipMarkup = data.tooltip.tooltipMarkup;
                            renderTooltip({itemsArr: crmCompanyListItems, idArr: crmCompanyListItemsId, tooltipMarkup});
                        }
                    }
                });
            }
        }

    }

    //Добавление флажка на странице /crm/type/136/details/
    const urlCrmTypeDetailsList = window.location.href.split('/crm/type/136/details/')[1];

    if (urlCrmTypeDetailsList) {

        async function renderTooltipElement(targetElem, pageId, tooltipMarkup) {

            targetElem.style.position = "relative";

            const element = `
                <span class="custom-flag" style="margin-left: 8px">
                    <img src="/local/img/flag.png" alt="Подсказка" width="16" height="16"/>
                </span>`;

            /**Запрос на подтверждении нужен флажок или нет */
            BX.ajax({
                url: '/local/tools/getObjectDocsTooltip.php',
                method: 'POST',
                data: {elsId: pageId},
                dataType: 'json',
                onsuccess: function(data) {
                    if (data.isTooltip === true) {
                        tooltipMarkup = data?.popupContent;

                        const paddingsSize = 40;
                        const rect = targetElem.getBoundingClientRect();
                        const elemWidth = targetElem.clientWidth;
                        const currentTop = rect.top + paddingsSize + "px";
                        const currentLeft = rect.left + elemWidth - paddingsSize + "px";

                        if (!!tooltipMarkup) {
                            targetElem.insertAdjacentHTML("beforeend", element);
                            const flagEl = targetElem.querySelector(".custom-flag");

                            let popup = createPopUp(tooltipMarkup, `popup-message-getObjectDocsTooltip${pageId}`);

                            flagEl.addEventListener("click", () => {
                                popup.show();
                                const popUpMessage = document.getElementById(`popup-message-getObjectDocsTooltip${pageId}`);
                                popUpMessage.style.position = "fixed";
                                popUpMessage.style.left = currentLeft;
                                popUpMessage.style.top = currentTop;
                            });

                            if (popup.popupContainer.parentNode.classList.contains("ui-page-slider-wrapper")) {
                                popup.show();
                                const popUpMessage = document.getElementById(`popup-message-getObjectDocsTooltip${pageId}`);
                                popUpMessage.style.position = "fixed";
                                popUpMessage.style.left = currentLeft;
                                popUpMessage.style.top = currentTop;
                            }

                        }
                    }

                },
                onfailure: function(error) {
                    console.error("ОШИБКА ПРИ ЗАПРОСЕ getObjectDocsTooltip:", error);
                }
            });
        }

        let tooltipMarkup = "";

        const pageTitleBox = document.querySelector(".ui-toolbar-title-box");
        const urlSegmented = window.location.href.split('/');
        const thisId = urlSegmented[urlSegmented.length - 2];

        if (pageTitleBox) {
            renderTooltipElement(pageTitleBox, thisId, tooltipMarkup)
        }
    }
});

$(document).ready(function () {
    const linkAddition = "task/edit/0/?SCOPE=tasks_grid&TEMPLATE=98"
    const menuNode = document.getElementById("popup-window-content-popupMenuAdd")
    const itemWithSubmenu = document.querySelector(".menu-popup-item-submenu");

    const item = document.createElement("a");
    item.classList.add("menu-popup-item", "menu-popup-no-icon");
    item.setAttribute("href", `${window.location.pathname}${linkAddition}`)

    const itemText = document.createElement("span");
    itemText.classList.add("menu-popup-item-text");
    itemText.textContent = "Задачу для Энергоучета";

    item.appendChild(itemText);

    let menuPopupItems = null;

    if (menuNode) {
        menuPopupItems = menuNode.querySelector(".menu-popup-items")
    }

    if (menuPopupItems) {
        console.debug(menuPopupItems);
        menuPopupItems.insertBefore(item, itemWithSubmenu);
    }
})


//**Проверяем, что это страница */
const urlTemplate98 = window.location.search;
const parentIdStr = "PARENT_ID";
const parentIdStrIndex = urlTemplate98.indexOf(parentIdStr);
const parentId = urlTemplate98.slice(parentIdStrIndex + parentIdStr.length + 1, parentIdStrIndex + parentIdStr.length + 1 + 7);
const taskPageTemplate = "TEMPLATE=98"; // Если задача создаётся по шаблону Энергоучет
const taskTemplateParam = "UF_CRM_TASK"; // Если задача создается из обращения

//Вызов ajax для получения актуального списка тем
if (parentId && !urlTemplate98.includes(taskPageTemplate)) {
    BX.ajax({
        url: '/local/lib/ajax/getThemeFields.php',
        method: 'POST',
        dataType: 'json',
        data: {
            'IBLOCK_TYPE_ID': 'lists', //Тип инфоблока (группа инфоблоков)
            'IBLOCK_ID': '55', //код инфоблока, IBLOCK_ID
            'FILTER': { 'PROPERTY_169': parentId, 'ACTIVE': 'Y' },  // код группы тем
            'SELECT': ['PROPERTY_168', 'PROPERTY_169', 'PROPERTY_276'],
        },
        onsuccess: function (result) {
    
            if (result.error) {
                console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
            }
            else {
                if (result.more) { //Показать следующий инфоблок
                    result.next;
                }
                // const TemaArray_Temp = getThemesArray(result.data);
    
                // //массив с id тем обращения
                // const OptionID = [];
                // TemaArray_Temp.forEach(function (item) {
                //     OptionID.push(item[1]);
                // });
    
                // //Получаем модльное окно с формой, чтоб отследить появление select Тема обращения при быстром редактировании
                // const observeEl = document.querySelector(".crm-iframe-popup");
                // //Ждем, пока элемент select Тема обращения появится в observeEl
    
                // (async () => {
                //     // Работа с обнаруженным элементом select Тема обращения
                //     const element = await elementReady(observeEl, 'select[name=UF_CRM_THEME_OBRASHCHENIYA]');
                //     const themaObrasheniyaOptions = element.querySelectorAll("option");
                //     themaObrasheniyaOptions.forEach(function (item) {
                //         if (item.value == "" || Array.isArray(OptionID) && OptionID.indexOf(item.value) !== -1) {
                //             item.style.display = "block";
                //         } else {
                //             item.style.display = "none";
                //         }
                //     });
                // })();
    
            }
        }
    });
}


// запрос тем обращения при создании задачи по шаблону Энергоучёт
if (parentId && urlTemplate98.includes(taskPageTemplate)) {

    const getUFCRMTaskValue = (url) => {
        // Используем URLSearchParams для удобного доступа к параметрам
        const urlParams = new URLSearchParams(url.split('?')[1]); // Получаем часть URL после "?"
        return urlParams.get(taskTemplateParam); // Возвращаем значение параметра
    }

    const select = document.querySelector('select[name="ACTION[0][ARGUMENTS][data][UF_TASK_THEME]"]');

    if (select.querySelectorAll('option').length > 0) {
        select.querySelectorAll('option').forEach(item => {
            item.remove();
        })
    }

    let activeTheme = null;

    if (urlTemplate98.includes(taskTemplateParam)) {
        BX.ajax({
            url: '/local/lib/ajax/getTaskEAFields.php',
            method: 'POST',
            dataType: 'json',
            data: {
                'UF_CRM_TASK': getUFCRMTaskValue(window.location.href),
            },
            onsuccess: function (result) {
                if (result.error) {
                    console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
                }
                else {
                    if (result.theme) {
                        activeTheme = result.theme;
                    } else {
                        activeTheme = null;
                    }
                }
            }
        });
    }

    BX.ajax({
        url: '/local/lib/ajax/getThemeFields.php',
        method: 'POST',
        dataType: 'json',
        data: {
            'IBLOCK_TYPE_ID': 'lists',
            'IBLOCK_ID': '55',
            'FILTER': {'PROPERTY_GRUPPA_TEM.NAME' : 'ФЛ Энергоучет', '!PROPERTY_SHOW_IN_ENERGY_ACCOUNTING_TASK': false, 'ACTIVE': 'Y'},
            'SELECT': ['PROPERTY_168', 'PROPERTY_169', 'PROPERTY_276'],
        },
        onsuccess: function (result) {
            if (result.error) {
                console.log('%c BX.Error', 'Background: DarkBlue; color: #fff;', result.error());
            }
            else {
                if (result.more) { //Показать следующий инфоблок
                    result.next;
                }

                const elements = result.data;

                if (!activeTheme) {
                    elements.unshift({NAME: "Не выбрано", selected: "selected" });
                } else {
                    elements.unshift({NAME: "Не выбрано", ID: "" });
                    elements.forEach(item => {
                        if (item.ID == activeTheme) {
                            item.selected = "selected";
                        }
                    })
                }

                elements.forEach((element) => {
                    const option = document.createElement('option');
                    option.value = element?.ID;
                    option.text = element.NAME;
                    option.selected = element?.selected;
                    select.add(option);
                });
            }
        }
    });
}
