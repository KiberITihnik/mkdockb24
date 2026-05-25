let EnergouchetService = BX.namespace('EnergouchetService');
let calendarEnergouchetFreeDate;
EnergouchetService.main = function (eventObject) {
    const themeSelect = document.querySelector('select[name="UF_CRM_THEME_OBRASHCHENIYA"]');
    const companyObj = eventObject.url.match(new RegExp('company_id' + '=([^&=]+)'));
    if (!companyObj) return;
    const companyID = companyObj[1];
    if (themeSelect && companyID) {
        themeSelect.addEventListener("change", (event) => {

            let selectedTheme = themeSelect.value;
            if (selectedTheme == 3471168 || themeSelect == 3471166 || themeSelect == 3471164 || themeSelect == 3471163) {
                document.querySelector(".ui-btn-success").addEventListener('click',(e)=> {
                    e.preventDefault();
                    const fieldData = document.querySelector('input[name="UF_CRM_1621840742443"]'); console.log(fieldData);
                    if (fieldData.value === '') {
                        alert('Не заполнено поле "ДатаРаботПУ"')
                    }
                });
            }
            BX.EnergouchetService.getFreeDate(event, companyID).then(function(freeDate){
                if (freeDate.error || freeDate.errorDates) return;
				if (freeDate.length == 0) return;
				if (!freeDate && !freeDate.dates.length) return;
                BX.EnergouchetService.showCalendar(freeDate);
            });
        },);
    }
}
EnergouchetService.getFreeDate = async function (event, companyID) {
    let params = {
        theme: event.target.value,
        companyID: companyID
    };

    let response = await fetch('/local/lib/ajax/EnergouchetAjax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json;charset=utf-8'
        },
        body: JSON.stringify(params)
    });

    let result = await response.json();
    return result;
}
EnergouchetService.showCalendar = function(date){
    if (calendarEnergouchetFreeDate) {
        calendarEnergouchetFreeDate.DIV.parentNode.removeChild(calendarEnergouchetFreeDate.DIV);
    }
    let contentFormCalendar = EnergouchetService.formCalendar(date);
    calendarEnergouchetFreeDate = new BX.CDialog({
        'title': 'Выберите дополнительные параметры для отправки в ИС Энергоучет',
        'content': contentFormCalendar,
        'width': 700,
        'height': 600,
    });

    calendarEnergouchetFreeDate.Show();
    picker.attach({
        target: "input-opt",
        container: "pick-opt",
        disableday: date.dates,
        startmon: true
    });
}
EnergouchetService.formCalendar = function(date) {
    let htmlFormContainerCalendar = BX.create('div',{
        props: {
            className: 'calendar_energouchet'
        },
    });
    let htmlCalendarH2 = BX.create('h2',{
        text : 'Выберите дату предполагаемую дату работ'
    });
    htmlFormContainerCalendar.append(htmlCalendarH2);
    let htmlCalendarInputHidden = BX.create('input',{
        props: {
            id: 'input-opt',
            type: 'text',
        },
        style: {
            display: 'none',
        }
    });
    htmlFormContainerCalendar.append(htmlCalendarInputHidden);
    let htmlCalendarDivPick = BX.create('div', {
        props: {
            id: 'pick-opt'
        },
    });
    htmlFormContainerCalendar.append(htmlCalendarDivPick);
    let htmlCalendarDivFlex = BX.create('div',{
        props: {
            className: 'flex-parent'
        },
    });
    let htmlPU = BX.create({
        tag: 'div',
        props:{
            className : 'pu-row'
        },
    });

    let htmlPuH2 = BX.create('h2',{
        text : 'Номер ПУ'
    });
    let selectListPU = BX.create('select',{
        props:{
            className : 'pu-num'
        },
    });
    if (date.listPU) {
        date.listPU.forEach(function(elem){
            console.log(elem);
            BX.selectUtils.addNewOption(selectListPU, elem.values, elem.name);
        });
    }
    htmlPU.append(htmlPuH2);
    htmlPU.append(selectListPU);
    htmlCalendarDivFlex.append(htmlPU);
    htmlFormContainerCalendar.append(htmlCalendarDivFlex);
    let htmlInputCalendarDate = BX.create('div',{
        children: [
            BX.create('input',{
                props: {
                    type: 'text',
                    value: Date.now(),
                    name: 'date'
                },
                events: {
                    click: function(e) {
                        e.preventDefault();
                        BX.calendar({
                            node: this,
                            field: this,
                            bTime: (type === 'datetime'),
                            bHideTime: (type === 'date')
                        });
                    }
                },
            })
        ]
    });
    let buttonSaveCalendar = BX.create('button',{
        props:{
            className : 'ui-btn ui-btn-success energouchet-calendar-button'
        },
        text : 'Отправить',
        events: {
            click: function(e) {
                e.preventDefault();
                EnergouchetService.save();
            }
        },
    });
    htmlFormContainerCalendar.append(buttonSaveCalendar);

    return htmlFormContainerCalendar;
}
EnergouchetService.save = function() {
    let workDate = document.querySelector('#input-opt');
    if (!isNaN(workDate.value)) {
    EnergouchetService.checkField();
    } else {
        let puNum = '';
        let puPosition = '';
        if (!document.querySelector(".pu-row").classList.contains('disable-popup-el')) {
            let elPu = document.querySelector('.pu-num');
            if (elPu.value) {
                puNum = elPu.selectedOptions[0].text;
                puPosition = elPu.value;
            }
        }

        document.querySelector("[name='UF_CRM_1621840742443']").value = document.querySelector('#input-opt').value;
        document.querySelector("[name='UF_CRM_1621840078747']").value = puPosition;
        document.querySelector("[name='UF_CRM_1621840063304']").value = puNum;
        document.querySelector("[name='UF_CRM_1621840093716']").value = '1';

        calendarEnergouchetFreeDate.Close();
    }
}
EnergouchetService.checkField = function () {
    let workDate = document.querySelector('#input-opt');
    if (!isNaN(workDate.value)) {
        alert('Выберете дату');
    }
}
BX.ready(function () {
    let slider = BX.SidePanel.Instance.getTopSlider();
    if (slider && slider.url.includes('/crm/deal/details/0/')) {
        setTimeout(() => {BX.EnergouchetService.main(slider)}, 5000);
    }
});