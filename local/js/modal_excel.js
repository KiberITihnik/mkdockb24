window.ModalExcel = function (params) {
    this.show(params.ID);
    this.myProgress;
}
window.ModalExcel.prototype = {
    show:function(id){
        var cur = this;
        var modal = BX.PopupWindowManager.create(id, null, {
            titleBar: "Отчёт на отражение сроков  реализации",
            closeIcon: true,
            draggable: true,
            width: 650,
            overlay: { backgroundColor: "black", opacity: 500 },
            buttons: [
                new BX.PopupWindowButton({
                    text: "Выгрузить",
                    className: "popup-window-button-accept",
                    events: {
                        click: function (e) {
                            e.target.style.pointerEvents = 'none';
                            BX('PROGRESS_'+id).innerHTML = '';
                            cur.startAction(id);
                        }
                    }
                }),
                new BX.PopupWindowButton({
                    text: "Отменить",
                    className: "ui-btn ui-btn-light-border",
                    events: {
                        click: function () {
                            this.popupWindow.close();
                        }
                    }
                })
            ],
            events: {
                onPopupClose: function() {
                    BX('PROGRESS_'+id).innerHTML = '';
                    var buttonAccept = document.querySelector('#'+id+' .popup-window-button-accept');
                    buttonAccept.style.pointerEvents = 'auto';
                    buttonAccept.style.display = 'inline-block';
                    document.querySelector('#'+id+' .bx-stepprocessing-dialog-process-summary.init').style.display = 'block';
                    document.querySelector('#'+id+' .bx-stepprocessing-dialog-process-summary.finish').style.display = 'none';
                    BX.remove(document.querySelector('#'+id+' .popup-window-buttons .popup-window-button.ui-btn-icon-download'));
                },
            },
            content: "<div class=\"bx-stepprocessing-dialog-process-popup\">" +
                "<div class=\"bx-stepprocessing-dialog-process-summary init\">Будет сформирован файл экспорта. Выполнение этой операции может занять продолжительное время при большом количестве данных.</div>" +
                "<div class=\"bx-stepprocessing-dialog-process-summary finish\" style='font-size:14px;'></div>" +
                "<div id='PROGRESS_"+id+"' style='padding-top:20px;'></div>" +
                "</div>"
        });
        modal.show();
    },
    startAction:function(id)
    {
        var cur = this;
        BX.ajax.runComponentAction("bit:history.zni", 'startHistory', {
            mode: 'class',
            data: {id: id}
        }).then(function(response) {
            cur.progressBar(id, response.data.CURRENT, response.data.ROWS_ALL);
            cur.excelAction(response.data);
        });
    },

    progressBar:function(id, value, maxValue)
    {
        let progress_bar = BX('PROGRESS_'+id);
        this.myProgress = new BX.UI.ProgressBar({
            size: BX.UI.ProgressBar.Size.LARGE,
            color: BX.UI.ProgressBar.Color.SUCCESS,
            statusType: BX.UI.ProgressBar.Status.COUNTER,
            maxValue: maxValue,
            value: value
        });
        progress_bar.append(this.myProgress.getContainer());
    },
    excelAction: function(params)
    {
        var cur = this;
        BX.ajax.runComponentAction("bit:history.zni", 'excelHistory', {
            mode: 'class',
            data: {
                params: params
            }
        }).then(function(response) {
            var data = response.data;
            switch (data.STATUS){
                case 'FINISH':
                    document.querySelector('#'+data.ID+' .bx-stepprocessing-dialog-process-summary.init').style.display = 'none';
                    var finishDom = document.querySelector('#'+data.ID+' .bx-stepprocessing-dialog-process-summary.finish');
                    finishDom.innerHTML = 'Формирование файла экспорта завершено.<br>Обработано записей: '+data['ROWS_ALL'] +' из '+data['ROWS_ALL']+'.';
                    finishDom.style.display = 'block';
                    BX('PROGRESS_'+data.ID).innerHTML = '';
                    // cur.myProgress.update(Number(data['ROWS_ALL']));
                    var linkFile = BX.create('a', {
                        props : { className : "popup-window-button ui-btn ui-btn-success ui-btn-icon-download"},
                        attrs : { href: data.URL, target: '_blank', download: data.FILE_NAME},
                        style : {'margin-right' : '12px'},
                        text : 'Скачать файл экспорта'
                    });
                    document.querySelector('#'+data.ID+' .popup-window-button-accept').style.display = 'none';
                    document.querySelector('#'+data.ID+' .popup-window-buttons').prepend(linkFile);

                    break;
                case 'PROGRESS':
                    cur.myProgress.update(data.CURRENT);
                    cur.excelAction(data);
                break;
            }

        });
    }
}

