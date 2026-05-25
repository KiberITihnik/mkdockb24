/*
class GridManager {
    constructor(gridId) {
        this.gridId = gridId;
        this.gridInstance = BX.Main.gridManager.getInstanceById(gridId);

        if (!this.gridInstance) {
            throw new Error(`Grid with ID ${gridId} not found.`);
        }
    }

    getFieldNames() {
        const gridData = this.gridInstance.getRows();
        const headCells = Array.from(gridData.getHeadChild()[0].getCells());

        return headCells
            .filter(cell => cell.dataset.name)
            .map(cell => (cell.innerText.trim()));
    }

    getSelectedRowData() {
        const gridData = this.gridInstance.getRows();
        const selectedRows = Array.from(gridData.getSelected());

        return selectedRows.map(row => {
            const cells = Array.from(row.getCells());

            return cells
                .filter(cell => cell.hasAttribute('data-editable'))
                .map(cell => {
                    const cellContent = cell.querySelector("span.main-grid-cell-content");
                    return cellContent ? cellContent.innerText.trim() : '';
                });
        });
    }

    downloadExcel() {
        let loader = this.loaderShow();
        BX.ajax.runComponentAction('ues:face.to.face.service.report.ul', 'downloadAutoInfoExcel', {
            mode: 'class',
            data: {
                data: "export",
                fieldNames: this.getFieldNames(),
            },
            method: 'POST',
        }).then((response) => {
            this.loaderHide(loader);

            let data = response.data;
            let linkFile = BX.create('a', {
                props: {className: "popup-window-button ui-btn ui-btn-success ui-btn-icon-download"},
                attrs: {href: data.URL, target: '_blank', download: data.FILE_NAME},
                style: {'margin-right': '12px'},
                text: 'Скачать файл отчета'
            });
            let modalExcelFile = BX.PopupWindowManager.create('downloadAutoInfoExcel' + Date.now(), null, {
                titleBar: "Скачать отчет",
                closeIcon: true,
                draggable: true,
                width: 650,
                overlay: {backgroundColor: "black", opacity: 500},
                content: linkFile
            });

            modalExcelFile.show();
        });
    }

    loaderShow() {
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

    loaderHide(loader) {
        loader.hide();
    };
}*/
class GridManager {
    constructor(gridId) {
        this.gridId = gridId;
        this.gridInstance = BX.Main.gridManager.getInstanceById(gridId);

        if (!this.gridInstance) {
            throw new Error(`Grid with ID "${gridId}" not found.`);
        }
    }

    getFieldNames() {
        const gridData = this.gridInstance.getRows();
        const headCells = Array.from(gridData.getHeadChild()[0].getCells());

        return headCells
            .filter((cell) => cell.dataset.name)
            .map((cell) => cell.textContent.trim());
    }

    getSelectedRowData() {
        const gridData = this.gridInstance.getRows();
        const selectedRows = Array.from(gridData.getSelected());

        return selectedRows.map((row) => {
            const cells = Array.from(row.getCells());

            return cells
                .filter((cell) => cell.hasAttribute('data-editable'))
                .map((cell) => {
                    const content = cell.querySelector('.main-grid-cell-content');
                    return content ? content.textContent.trim() : '';
                });
        });
    }

    async downloadExcel() {
        const loader = this.showLoader();

        try {
            const response = await BX.ajax.runComponentAction(
                'ues:face.to.face.service.report.ul',
                'downloadAutoInfoExcel',
                {
                    mode: 'class',
                    method: 'POST',
                    data: {
                        data: 'export',
                        fieldNames: this.getFieldNames(),
                    },
                },
            );

            this.hideLoader(loader);

            const data = response.data?.data || response.data;

            if (!data?.URL) {
                console.error('Не получен URL файла:', response);
                BX.UI.Notification.Center.notify({
                    content: 'Ошибка: сервер не вернул ссылку на файл.',
                    autoHideDelay: 5000,
                });
                return;
            }

            const fileUrl = data.URL.startsWith('http')
                ? data.URL
                : `${location.origin}${data.URL}`;
            const fileName = data.FILE_NAME || 'report.xlsx';

            const link = document.createElement('a');
            link.href = fileUrl;
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            link.remove();

        } catch (error) {
            this.hideLoader(loader);
            console.error('Ошибка при загрузке Excel:', error);
            BX.UI.Notification.Center.notify({
                content: 'Ошибка при выгрузке Excel. Попробуйте позже.',
                autoHideDelay: 4000,
            });
        }
    }

    showLoader() {
        const overlay = BX.create('div', {
            style: {
                position: 'fixed',
                top: 0,
                right: 0,
                bottom: 0,
                left: 0,
                zIndex: 3000,
                backgroundColor: 'rgba(0, 0, 0, 0.7)',
            },
        });

        document.body.appendChild(overlay);

        const loader = new BX.Loader({
            target: overlay,
            size: 150,
        });

        loader.show();

        // Возвращаем оба объекта, чтобы потом можно было удалить overlay
        return {loader, overlay};
    }

    hideLoader({loader, overlay}) {
        if (loader) {
            loader.hide();
        }
        if (overlay && overlay.parentNode) {
            overlay.remove();
        }
    }
}
