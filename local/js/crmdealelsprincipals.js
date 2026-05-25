$(document).ready(function(){
    const ELS_ID = 136;

    var parentId = $('input[name="PARENT_TYPE_ID"]').val();
    var hasParent = $('input[name="PARENT_ID"]');
    var parentCompanyId = $('input[name="INITIAL_DATA[COMPANY_ID]"]').val();

    if((parentId==ELS_ID && hasParent.length>0) || parentCompanyId>0) {

    var arThemes = {
        3128947: 3128947,
        3128963: 3128963,
        3128940: 3128940,
    };


        var parent = hasParent.val();

        var realParent = 0;
        var realType = '';

        if(parent>0){
            realParent = parent;
            realType = 'els';
        }else if(parentCompanyId>0){
            realParent = parentCompanyId;
            realType = 'company';
        }

        
        BX.addCustomEvent('onCrmEntityCreateError', BX.delegate(function (data) {
            if (data.error === 'Для создания обращения нужно выбрать Принципалы!') {
                BX.ajax({
                    url: '/local/lib/features/ELS/ajax.php',
                    data: {
                        status: 'get',
                        parent_type: realType,
                        parent: realParent
                    },
                    method: 'POST',
                    dataType: 'json',
                    timeout: 30,
                    async: true,
                    processData: true,
                    scriptsRunFirst: true,
                    emulateOnload: true,
                    start: true,
                    cache: false,
                    onsuccess: function (data) {
                        console.log(data)
                        if(data.error=='1') {
                            createEmptyData();
                        }else{
                            var theme = $('select[name="UF_CRM_THEME_OBRASHCHENIYA"]').val();
                            var isTargetTheme = arThemes[theme] == undefined ? false : true;
                            var windowData = generateHtmlForWindow(data, isTargetTheme);
                            $('#crm-beforesave-window-data').html(windowData);
                            Confirmer.show();
                            addEvent();
                        }

                    },
                    onfailure: function () {
                        console.log('Some Error!');
                        BX.UI.Notification.Center.notify({
                            content: 'Ошибка сохранения. Обратитесь к администратору'
                        });
                    }
                });
            }
        }));

        function addEvent() {
            $('.crm_principals_checkbox').click(function (e) {
                var checked = this.checked;
                var value = this.value;
                $('input[value=' + value + ']').prop("checked", checked);
            });
        }

        function generateHtmlForWindow(data,flag) {
            var htmlForm =
                '<form id="crm_beforesave">';

            var checked = '';
            if(flag){
                checked = 'checked';
            }

            $.each(data, function (index, value) {
                htmlForm += '<div class="popup_container"><label><input class="crm_principals_checkbox" value="' + index + '" type="checkbox" name="checkbox1_1" '+checked+'>' + value + '</label></div>';
            });
            htmlForm += '</form>';

            return htmlForm;
        }

        function startEvent() {

            var data = $('#crm_beforesave').serializeArray();
            if(data.length>0) {
                generateResultData(data)
                $('.ui-entity-section .ui-btn-success').click();
                Confirmer.close();
            }else{
                $('.principals__value').remove();
                BX.UI.Notification.Center.notify({
                    content: 'Необходимо выбрать Приницпалы'
                });
            }
        }
        
        function createEmptyData() {
            var form = $('form[name="deal_0_details_editor_form"]');
            var html = '<input type="hidden" class="principals__count" name="principals_count" value="0"/>';
            form.append(html);

            BX.UI.Notification.Center.notify({
                content: 'Был выполнен поиск Принципалов. Принципалы не найдены. Продолжите работу с Обращением'
            });
            $('.ui-entity-section-control-error-block').fadeOut();
        }


        function generateResultData(data){
            var form = $('form[name="deal_0_details_editor_form"]');
            var data = $('#crm_beforesave').serializeArray();
            var html = '';
            for(var i=0; i < data.length;i++){
                html+='<input type="hidden" class="principals__value" name="principals[]" value="'+data[i].value+'" />';
            }
            html+='<input type="hidden" class="principals__count" name="principals_count" value="'+data.length+'"/>';
            
            $('.principals__value').remove();
            $('.principals__count').remove();
            form.append(html);

            if(data.length==0) {
                BX.UI.Notification.Center.notify({
                    content: 'Был выполнен поиск Принципалов. Принципалы не найдены. Продолжите работу с Обращением'
                });
                $('.ui-entity-section-control-error-block').fadeOut();
            }
        }

        var Confirmer = new BX.PopupWindow("crm-beforesave-window", null, {
            content: "<div id='crm-beforesave-window-data'></div>",
            closeIcon: {right: "20px", top: "10px"},
            titleBar: {
                content: BX.create("h3", {
                    html: 'Необходимо выбрать Принципалы',
                    'props': {'className': 'access-title-bar'}
                })
            },
            zIndex: 0,
            offsetLeft: 0,
            offsetTop: 0,
            draggable: {restrict: false},
            overlay: {backgroundColor: 'black', opacity: '80'},  /* затемнение фона */
            buttons: [
                new BX.PopupWindowButton({
                    text: "Сохранить",
                    className: "popup-window-button-accept",
                    events: {
                        click: function () {
                            startEvent();
                        }
                    }
                }),
                new BX.PopupWindowButton({
                    text: "Отменить",
                    className: "webform-button-link-cancel",
                    events: {
                        click: function () {
                            this.popupWindow.close(); // закрытие окна
                        }
                    }
                })
            ]
        });
    }
});