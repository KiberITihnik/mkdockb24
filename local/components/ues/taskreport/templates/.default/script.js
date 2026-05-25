let DownloadExcelTaskReport = BX.namespace('DownloadExcelTaskReport');

DownloadExcelTaskReport.main = function (params = '') {
    if (params) {
        console.log(params);
        let filter = BX.Main.filterManager.getById('filterreportzni712663');
        let values = filter.getFilterFieldsValues();
        if (!values.DEAL_ID && values.TASK_DATE_CREATE_datesel == "NONE" && values.OBRASH_BEGINDATE_datesel == "NONE") {
            return true;
        }
        console.log(values);
        let loaderParams = DownloadExcelTaskReport.loaderParams();
        let loader = DownloadExcelTaskReport.loaderShow(loaderParams);
        BX.ajax.runComponentAction("ues:taskreport", 'downloadExcel', {
            mode: 'class',
            data: {
                params: values
            }
        }).then(function(response) {
            let paramsHide = {
                loader: loader, // лоадер который мы получили при отображении
            }
            DownloadExcelTaskReport.loaderHide(paramsHide);
            let data = response.data;
            let linkFile = BX.create('a', {
                props : { className : "popup-window-button ui-btn ui-btn-success ui-btn-icon-download"},
                attrs : { href: data.URL, target: '_blank', download: data.FILE_NAME},
                style : {'margin-right' : '12px'},
                text : 'Скачать файл отчета'
            });
            let modalExcelFile = BX.PopupWindowManager.create('DownloadExcelTaskReport', null, {
                titleBar: "Скачать отчет",
                closeIcon: true,
                draggable: true,
                width: 650,
                overlay: { backgroundColor: "black", opacity: 500 },
                content: linkFile
            });
            modalExcelFile.show();
        });
    } else {
        console.log(35455);
    }
}
DownloadExcelTaskReport.loaderParams = function() {
    let paramsShow = {
        node: BX(document.querySelector('body')), //node внутри которой нужно отобразить прелоадер
        loader: null, //если прелоадер уже существует, то отправляем его в этот параметр
        size: 150, //размер прелоадера (px)
        opacity: .7, //прозрачность затемнения (от 0 до 1)
        color: '#fff', //цвет затемнения
    }
    return paramsShow;
}
DownloadExcelTaskReport.loaderShow = function(params) {
    let overlay = BX.create("div", {
        style: {
            position: 'absolute',
            top: 0,
            right: 0,
            bottom: 0,
            left: 0,
            'z-index': 3000,
            transform: 'translateZ(0)',
            overflow: 'hidden',
            display: 'block',
            'pointer-events': 'auto',
            'background-color': params.color,
            opacity: params.opacity,
        }
    });

    let loader = null;
    if (params.node) {
        if (params.loader === null) {
            loader = new BX.Loader({
                target: overlay,//params.node,
                size: params.hasOwnProperty("size") ? params.size : 40
            });
            BX.append(overlay, params.node)
        } else {
            loader = params.loader;
        }

        loader.show();
    }

    return loader;
}
DownloadExcelTaskReport.loaderHide = function(params) {
    if (params.loader !== null) {
        params.loader.hide();
    }

    if (params.loader.currentTarget) {
        BX.remove(params.loader.currentTarget);
    }

    if (params.loader !== null) {
        params.loader = null;
    }
}
//BX.DownloadExcelTaskReport.main('test');