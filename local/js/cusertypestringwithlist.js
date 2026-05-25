var StringWithList = BX.namespace('StringWithList');

StringWithList.bindTemplate = 'STRING_WITH_LIST_PROPERTY_ENUM_';
StringWithList.ajaxUrl      = '/local/lib/usertypes/cusertypestringwithlist/ajax.php';
StringWithList.iBlockId     = '';

StringWithList.iBlockEnumsList = null;

StringWithList.inputName = null;
StringWithList.inputCode = null;

StringWithList.isWorkTimeGate = false;


StringWithList.setInputValue = function (select)
{
    const option = select.children[select.selectedIndex];
    const input  = select.previousElementSibling;
    input.value = option.value;
}

StringWithList.onGetPropertyFieldHtml = function ()
{
    // StringWithList.logAllBitrixCustomEvents();

    BX.addCustomEvent('OnEditorCreated', function (eventObject, eventName, eventParams, secureParams) {
        StringWithList.isWorkTimeGate = true;
    });
    BX.addCustomEvent('OnSubmit', function (eventObject, eventName, eventParams, secureParams) {
        StringWithList.isWorkTimeGate = false;
    });
    BX.addCustomEvent('onAjaxSuccessFinish', function (eventObject, eventName, eventParams, secureParams) {
        if (!StringWithList.isWorkTimeGate) return;
        StringWithList.setPropertyFieldSettings(eventObject);
    });
}

StringWithList.setPropertyFieldSettings = function (eventObject)
{
    if (!StringWithList.iBlockEnumsList)
    {
        StringWithList.iBlockId = StringWithList.getIBlockId();
        StringWithList.getIBlockEnumsList();
        return;
    }

    StringWithList.inputName = document.querySelector('input#PROPERTY_NAME[name="PROPERTY_NAME"]');
    StringWithList.inputCode = document.querySelector('input#PROPERTY_CODE[name="PROPERTY_CODE"]');

    if (!StringWithList.isStringBindingToList()) {
        StringWithList.showPopupSelect();
    }
}

StringWithList.getIBlockId = function ()
{
    const location = document.location.href;
    if (!location.includes('iblock_edit.php')) return '0';

    const tmp = location.split('ID=')[1];

    return tmp.split('&')[0];
}

StringWithList.isStringBindingToList = function ()
{
    if (!StringWithList.inputCode) return false;
    const code = StringWithList.inputCode.value;

    return code.includes(StringWithList.bindTemplate);
}

StringWithList.getIBlockEnumsList = function ()
{
    BX.ajax.post (
        StringWithList.ajaxUrl,
        {
            action   : 'getIBlockEnumsList',
            iBlockId : StringWithList.iBlockId,
            sessid   : BX.bitrix_sessid(),
        },
        function (result)
        {
            StringWithList.iBlockEnumsList = JSON.parse(result);
        }
    );
}

StringWithList.showPopupSelect = function ()
{
    if (StringWithList.popupSelect) {
        StringWithList.popupSelect.close();
        StringWithList.popupSelect.destroy();
    }

    StringWithList.popupSelect = new BX.PopupWindow(
        'stringwithlist_popupselect',
        null,
        {
            width: 700,
            height: 420,
            closeByEsc: true,
            closeIcon: true,
            overlay: {
                opacity: 50,
                backgroundColor: '#000'
            },
            titleBar: 'Выберите целевой список для привязки поля',
            content: BX.create(
                'div',
                {
                    html: StringWithList.createPopupHtml()
                }
            ),
            buttons: [
                new BX.PopupWindowButton({
                    text: 'ВЫБРАТЬ',
                    className: 'popup-window-button-accept',
                    events: {
                        click: StringWithList.writeResultToEditForm
                    }
                })
            ]
        }
    );

    StringWithList.popupSelect.show();
}


StringWithList.createPopupHtml = function () {
    let html;
    html  = StringWithList.createHeaderPopupHtml();
    html += StringWithList.createSelectPopupHtml()

    return html;
}

StringWithList.createHeaderPopupHtml = function () {
    let html;
    html  = '<p>В настройках поля будут автоматически изменены значения:</p>';
    html += '<p> - <B>Название поля</B> (на название соответсвующего списка)</p>';
    html += '<p> - <B>Символьный код</B> (занесена информация о целевом списке)</p>';

    return html;
}

StringWithList.createSelectPopupHtml = function () {
    let html;
    html  = '<select size="8" name="createSelectPopupHtml">';

    const obList  = StringWithList.iBlockEnumsList;
    const options = Object.keys(obList);
    options.forEach( (key, index) => {
        html += '<option value="' +key+ '">' +obList[key]+ '</option>';
    });
    html += '</select>';

    return html;
}

StringWithList.writeResultToEditForm = function () {
    const select  = StringWithList.popupSelect.params.content.lastElementChild;
    const option = select.children[select.selectedIndex];
    if (!option) return;

    StringWithList.popupSelect.close();
    StringWithList.popupSelect.destroy();

    StringWithList.inputName.value = option.text;
    StringWithList.inputCode.value = StringWithList.bindTemplate + option.value;
}


// ------------------- Service function, call if need -----------------------

StringWithList.logAllBitrixCustomEvents = function (element) {
    let originalBxOnCustomEvent = BX.onCustomEvent;

    BX.onCustomEvent = function (eventObject, eventName, eventParams, secureParams) {
        // onMenuItemHover например выбрасывает в другом порядке
        let realEventName = BX.type.isString(eventName) ?
            eventName : BX.type.isString(eventObject) ? eventObject : null;

        if (realEventName) {
            console.log(
                '%c' + realEventName,
                'background: #222; color: #bada55; font-weight: bold; padding: 3px 4px;'
            );
        }

        console.dir({
            eventObject: eventObject,
            eventParams: eventParams,
            secureParams: secureParams
        });

        originalBxOnCustomEvent.apply(
            null, arguments
        );
    };
}