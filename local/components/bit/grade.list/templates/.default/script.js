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
        BX.ajax.runComponentAction('bit:grade.list', 'export', {
            mode: 'class',
            data: {
                data: "export",
                fieldNames: this.getFieldNames(),
                //fieldData: this.getSelectedRowData(),
            },
            method: 'POST',
        });
        // Генерируем уникальный ID
        const popupId = 'customPopup_' + Math.floor(Math.random() * 1000);

        // Проверяем существование попапа
        if(BX.PopupWindowManager.getCurrentPopup()) {
            BX.PopupWindowManager.getCurrentPopup().close();
        }

        // Создаем новый экземпляр
        const popup = new BX.PopupWindow(popupId, null, {
            content: BX.create('div', {
                props: {className: 'custom-popup-content'},
                html: '<p>Отчёт формируется. Ожидайте письма с ссылкой для скачивания.</p>'
            }),
            width: 400,
            autoHide: true,
            closeByEsc: true,
            buttons: [
                new BX.PopupWindowButton({
                    text: "Закрыть",
                    events: {
                        click: function() {
                            popup.close();
                        }
                    }
                })
            ]
        });

        popup.show();
    }
}