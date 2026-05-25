<?if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

CJSCore::Init(['jquery']);
\Bitrix\Main\UI\Extension::load("ui.notification");

$this->addExternalJS($templateFolder . '/assets/jsgrid/jsgrid.js');
$this->addExternalJS($templateFolder . '/assets/jsgrid/i18n/jsgrid-ru.js');
$this->addExternalCss($templateFolder . '/assets/jsgrid/jsgrid.min.css');
$this->addExternalCss($templateFolder . '/assets/jsgrid/jsgrid-theme.min.css');
$this->addExternalJS($templateFolder . '/assets/select2/js/select2.full.min.js');
$this->addExternalJS($templateFolder . '/assets/select2/css/select2.min.css');

?>
<div id="ReducingLaborCostsMessageComponent"></div>
<div id="ReducingLaborCostsErrorsComponent"></div>
<div id="ReducingLaborCostsComponent"></div>
<button class="ui-btn ui-btn-success" id="btnSave">Сохранить</button>
<div id="tooltip"></div>
<script>
    BX.ready(function() {
        const SelectField = jsGrid.SelectField;

        function Select2Field(config) {
            SelectField.call(this, config);
        }

        Select2Field.prototype = new SelectField({
            _createSelect() {
                const el = SelectField.prototype._createSelect.call(this);
                setTimeout(function() {
                    el.select2({
                        placeholder: '- - -',
                        width: '100%',
                        language: {
                            noResults: function() {
                                return 'Совпадений не найдено';
                            },
                        },
                    });
                }, 100);
                return el;
            }
        });
        jsGrid.fields.select2 = jsGrid.Select2Field = Select2Field;

        var data = <?= json_encode($arResult['ROWS'], JSON_UNESCAPED_UNICODE); ?>;
        var divisions = <?= json_encode($arResult['DIVISIONS'], JSON_UNESCAPED_UNICODE); ?>;
        var aph = <?= $arResult['APH']; ?>;
        var izni = <?= $arResult['IZNI']; ?>;
        //var status_fact_rls = <?= $arResult['FACT_SET_STATUS']; ?>;
        //var status_fact_hr = <?= $arResult['HR_FACT_STATUS']; ?>;

        var editable = <?= json_encode($arResult['EDITABLE'], JSON_UNESCAPED_UNICODE); ?>;

        var errors = [];

        function safeParseFloat(value) {
            if (value === undefined || value === null || value === '') {
                return 0;
            }
            let num = parseFloat(value.toString().replace(',', '.')) || 0;
            return Math.round(num * 100) / 100; // округление до сотых
        }

        function calculate(_data) {
            let all = aph;
            let all_fact = false
            let all_hr = false;
            $.each(_data, function(k, v) {
                let plan_rlc = safeParseFloat(v.PLAN_RLC);
                all = all - plan_rlc;

                if(all_fact === false) {
                    let fact_rlc = safeParseFloat(v.FACT_RLC);
                    all_fact = fact_rlc > 0;
                }

                if(all_hr === false) {
                    let hr_fact_rlc = safeParseFloat(v.HR_FACT_RLC);
                    all_hr = hr_fact_rlc > 0;
                }
            });

            all = Math.round(all * 100) / 100;
            if (all > 0) {
                $('#ReducingLaborCostsMessageComponent').html('Не распределено: ' + all + ' чел/часа');
                $('#btnSave').attr('disabled', true);
                if(document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button")){
                    document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button").style.display = 'inline-block';
                }
            } else if (all < 0) {
                $('#ReducingLaborCostsMessageComponent').html('Распределено больше чем есть: ' + all + ' чел/часа');
                $('#btnSave').attr('disabled', true);
                if(document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button")){
                    document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button").style.display = 'inline-block';
                }
            } /*else if(status_fact_rls && all_fact === false) {
                $('#ReducingLaborCostsMessageComponent').html('Укажите фактическое время');
                $('#btnSave').attr('disabled', true);
            }else if(status_fact_hr && all_hr === false){
                $('#ReducingLaborCostsMessageComponent').html('Укажите фактические сокращения трудозатрат в месяц от HR');
                $('#btnSave').attr('disabled', true);
            }*/else{
                $('#ReducingLaborCostsMessageComponent').html('');
                $('#btnSave').attr('disabled', false);
                if(document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button")){
                    document.querySelector(".jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button").style.display = 'none';
                }
            }
        }

        /*if (aph == 0) {
            errors.push('<li>Не заполнено «Сокращение трудозатрат в месяц (чел/часы)»</li>');
        }*/
        if (izni == 0) {
            errors.push('<li>Не заполнено «Инициатор ЗНИ»</li>');
        }
        if (errors.length > 0) {
            $('#ReducingLaborCostsErrorsComponent').html('<ul>' + errors.join('') + '</ul>');
        } else {
            if (editable.SHOW_MSG) {
                $('#ReducingLaborCostsMessageComponent').show();
            }
            if (editable.DIVISION || editable.PLAN_RLC || editable.FACT_RLC || editable.HR_FACT_RLC) {
                // $('#btnSave').show();
                $('#btnSave').click(function() {
                    $('#btnSave').attr('disabled', true);
                    let data = $('#ReducingLaborCostsComponent').jsGrid('option', 'data');
                    BX.ajax.runComponentAction('bit:reducing_labor_costs', 'save', {
                        mode: 'class',
                        data: {
                            deal: <?= $arResult['DEAL']; ?>,
                            rows: data,
                        },
                    }).then(function(response) {
                        window.location.reload();
                        BX.UI.Notification.Center.notify({
                            content: 'Успешно сохранено',
                        });
                    }, function(response) {
                        BX.UI.Notification.Center.notify({
                            content: 'Ошибка сохранения',
                        });
                        $('#btnSave').attr('disabled', false);
                    });
                });
            }
            jsGrid.locale('ru');
            calculate(data);
            $('#ReducingLaborCostsComponent').jsGrid({
                width: '100%',
                height: 'auto',
                inserting: editable.INSERTING,
                editing: (editable.DIVISION || editable.PLAN_RLC || editable.FACT_RLC || editable.HR_FACT_RLC),
                data: data,
                noDataContent: 'Нет данных',
                confirmDeleting: false,
                onItemInserted: function(args) {
                    calculate(this.data);
                },
                onItemUpdated: function(args) {
                    calculate(this.data);
                },
                onItemDeleted: function(args) {
                    calculate(this.data);
                },
                fields: [{
                        name: 'ID',
                        type: 'number',
                        visible: false,
                    },
                    {
                        type: 'control',
                        deleteButton: editable.DELETE,
                        deleteButtonTooltip: 'Удалить',
                        editButtonTooltip: 'Редактировать',
                        cancelEditButtonTooltip: 'Отменить редактирование',
                        updateButtonTooltip: 'Обновить',
                        visible: (editable.DIVISION || editable.PLAN_RLC || editable.FACT_RLC || editable.HR_FACT_RLC),
                    },
                    {
                        name: 'DIVISION',
                        title: 'Подразделение',
                        type: 'select2',
                        items: divisions,
                        textField: 'NAME',
                        valueField: 'ID',
                        valueType: 'number',
                        align: 'left',
                        width: 150,
                        editing: editable.DIVISION,
                        inserting: editable.DIVISION,
                    },
                    {
                        name: 'PLAN_RLC',
                        title: 'Плановое сокращение трудозатрат в месяц (чел/часы)',
                        type: 'text',
                        align: 'center',
                        width: 80,
                        editing: editable.PLAN_RLC,
                        inserting: editable.PLAN_RLC,
                        itemTemplate: function(value) {
                            if (!value) return '';
                            return parseFloat(value.toString().replace(',', '.'));
                        },
                        validate: [
                            'required',
                            {
                                validator: function(value) {
                                    var numValue = parseFloat(value.replace(',', '.'));
                                    return !isNaN(numValue) && isFinite(numValue) && numValue >= 1 && numValue <= aph;
                                },
                                message: 'Введите число от 1 до ' + aph
                            }
                        ],
                    },
                    {
                        name: 'FACT_RLC',
                        title: 'Факт сокращения трудозатрат в месяц от инициатора (чел/часы)',
                        type: 'text',
                        align: 'center',
                        width: 80,
                        editing: editable.FACT_RLC,
                        inserting: editable.FACT_RLC,
                        itemTemplate: function(value) {
                            if (!value) return '';
                            return parseFloat(value.toString().replace(',', '.'));
                        },
                        validate: [
                            {
                                validator: function(value) {
                                    if (value === '') return true;
                                    var numValue = parseFloat(value.replace(',', '.'));
                                    return !isNaN(numValue) && isFinite(numValue);
                                },
                                message: 'Введите число'
                            }
                        ],
                    },
                    {
                        name: 'HR_FACT_RLC',
                        title: 'Факт сокращения трудозатрат в месяц от HR (чел/часы)',
                        type: 'number',
                        align: 'center',
                        width: 80,
                        editing: editable.HR_FACT_RLC,
                        inserting: editable.HR_FACT_RLC,
                        validate: [
                            /*'required',
                            {
                                validator: 'range',
                                param: [0, aph]
                            },*/
                        ],
                    },

                ]
            });
        }
        $(document).on('keypress',function(e) {
            if($('[data-tab-id="tab_rlc"]').css('display') !== 'none' && e.which == 13){
                var updateButton = $('.jsgrid-update-button'),
                    insertButton = $('.jsgrid-insert-row:visible .jsgrid-insert-button');
                if(insertButton.length > 0 && insertButton.css('display') !== 'none'){
                    insertButton.click();
                }
                if(updateButton.length > 0){
                    updateButton.click();
                }
            }

        });
    });
    function theFocus(obj) {
        <?if($arResult['STATUS']){?>
            // if($('#ReducingLaborCostsComponent input:visible:not(.jsgrid-button)')[0] == obj)
            //     return;
            var tooltip = document.getElementById("tooltip");
            tooltip.innerHTML = 'Сокращение трудозатрат +,<br>увеличение трудозатрат -';
            tooltip.style.display = "block";
            // tooltip.style.top = (obj.offsetParent.offsetParent.offsetTop <=5 ? 26 : obj.offsetParent.offsetParent.offsetTop) + obj.offsetParent.offsetTop  + tooltip.offsetHeight +"px";
            tooltip.style.top = ($(obj).offset().top - $('#ReducingLaborCostsComponent').offset().top) + obj.offsetParent.offsetHeight + document.getElementById("ReducingLaborCostsMessageComponent").offsetHeight +"px";
            tooltip.style.left = $(obj).position().left + "px";
        <?}?>
    }

    function theBlur(obj) {
        var tooltip = document.getElementById("tooltip");
        tooltip.style.display = "none";
        tooltip.style.top = "-9999px";
        tooltip.style.left = "-9999px";
    }
</script>
<?if($arResult['STATUS']){?>
    <style>
        table.jsgrid-table .jsgrid-header-row .jsgrid-button.jsgrid-mode-button.jsgrid-insert-mode-button{
            display: none;
        }
    </style>
<?}?>
