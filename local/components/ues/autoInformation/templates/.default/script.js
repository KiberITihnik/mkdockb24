let DownloadExcelAutoInformation = BX.namespace('DownloadExcelAutoInformation');

// Функция для скачивания файла отчета
DownloadExcelAutoInformation.downloadFile = function(actionType, params) {
    if (!params) return;

    let filter = BX.Main.filterManager.getById('autoInformationZni2240971');
    let values = filter.getFilterFieldsValues();

    // Если нет нужных значений, прекращаем выполнение
    if (!values.DEAL_ID && values.TASK_DATE_CREATE_datesel === "NONE") {
        return true;
    }

    let loader = DownloadExcelAutoInformation.loaderShow();
    let action = (actionType === 'excel') ? 'downloadAutoInfoExcel' : 'downloadAutoInfoCsv';

    // Выполняем запрос для получения данных отчета
    BX.ajax.runComponentAction("ues:autoInformation", action, {
        mode: 'class',
        data: {
            params: values
        }
    }).then(function(response) {
        DownloadExcelAutoInformation.loaderHide(loader);

        let data = response.data;
        let linkFile = BX.create('a', {
            props: { className: "popup-window-button ui-btn ui-btn-success ui-btn-icon-download" },
            attrs: { href: data.URL, target: '_blank', download: data.FILE_NAME },
            style: { 'margin-right': '12px' },
            text: 'Скачать файл отчета'
        });

        let modalExcelFile = BX.PopupWindowManager.create('DownloadExcelAutoInformation_' + Date.now(), null, {
            titleBar: "Скачать отчет",
            closeIcon: true,
            draggable: true,
            width: 650,
            overlay: { backgroundColor: "black", opacity: 500 },
            content: linkFile
        });

        modalExcelFile.show();
    });
};

// Функция для отображения загрузчика
DownloadExcelAutoInformation.loaderShow = function() {
    let overlay = BX.create("div", {
        style: {
            position: 'fixed',
            top: 0,
            right: 0,
            bottom: 0,
            left: 0,
            'z-index': 3000,
            backgroundColor: 'rgba(0, 0, 0, 0.7)',
        }
    });

    let loader = new BX.Loader({
        target: overlay,
        size: 150
    });
    loader.show();

    return loader;
};

// Функция для скрытия загрузчика
DownloadExcelAutoInformation.loaderHide = function(loader) {
    loader.hide();
};

// Базовый URL для текущего домена
const baseDomainUrl = window.location.protocol + '//' + window.location.hostname + '/';

// Если находимся на странице автоинформации, добавляем обработчик события
if (window.location.href.includes('autoInformation')) {
    BX.addCustomEvent("Grid::updated", function() {
        updateLinks();
    });
}

// Функция для обновления ссылок в таблице
function updateLinks() {
    const mainGridRows = document.querySelectorAll('.main-grid-row.main-grid-row-body');
    let previousSpanText = '';

    mainGridRows.forEach(mainGridRow => {
        const mainGridCells = mainGridRow.querySelectorAll('.main-grid-cell.main-grid-cell-left');

        mainGridCells.forEach((mainGridCell, index) => {
            const spanElement = mainGridCell.querySelector('span');

            if (!spanElement) return;

            if (index === 0) {
                previousSpanText = spanElement.textContent;
            } else if (index === 1) {
                const linkElement = document.createElement('a');
                linkElement.textContent = spanElement.textContent;
                linkElement.href = 'javascript:void(0);';
                linkElement.classList.add('main-grid-cell-content');

                // Очищаем ячейку и добавляем ссылку
                mainGridCell.innerHTML = '';
                mainGridCell.appendChild(linkElement);

                // Добавляем обработчик для открытия панели
                linkElement.addEventListener('click', function(event) {
                    event.preventDefault();
                    BX.SidePanel.Instance.open(baseDomainUrl + 'crm/type/136/details/' + previousSpanText + '/', {
                        cacheable: false,
                        allowChangeHistory: false,
                    });
                });
            }
        });
    });
}
