if (typeof window.userFieldExtensions === 'undefined') {
    window.userFieldExtensions = function () {
        addImageViewPopup();

        //обьект всех полей сущности
        let fields = {};

        BX.addCustomEvent('bx.crm.entityeditor:oninit', (event, context) => {
            fields = context.model.getData();
        });

        BX.addCustomEvent("BX.UI.EntityEditorField:onLayout", BX.delegate(function (data) {
            addFileEditButtons(fields);
            addImageViewEvents();
        }));

        BX.addCustomEvent("onUploadDone", BX.delegate(function (data) {
            addFileEditButtons(fields);
            addImageViewEvents();
        }));

    };
    BX.ready(() => {
        window.userFieldExtensions();
    });
}

function addFileEditButtons(fields) {
    const ufCrmField = fields['UF_CRM_1615486334735'];

    let fileId_UF_CRM_1615486334735 = null;
    if (ufCrmField && typeof ufCrmField === 'object' && ufCrmField.hasOwnProperty('VALUE')) {
        fileId_UF_CRM_1615486334735 = ufCrmField.VALUE;
    } else if (typeof ufCrmField !== 'object' && ufCrmField !== undefined) {
        // Если поле не объект, а прямое значение
        fileId_UF_CRM_1615486334735 = ufCrmField;
    }

    let container = $('div.ui-entity-editor-content-block-field-custom-file.ui-entity-editor-content-block-edit');

    setTimeout(function () {
        let fileFields = container.find('.ui-tile-uploader-item.ui-tile-uploader-item--complete');

        fileFields.each((index, item) => {
            let itemId = fileId_UF_CRM_1615486334735[index];
            itemObj = $(item);
            if (itemObj.length === 0) {
                console.warn("itemObj.length == 0");
                return;
            }

            if (itemObj.find('.ui-uf-file-edit-icon').length === 0) {

                let itemActions = itemObj.find('.ui-tile-uploader-item-actions');
                if (itemActions.length) {
                    itemActions.css('display', 'block');
                    let iconEditElement = '<span class="ui-uf-file-edit-icon"></span>';

                    itemActions.append(iconEditElement);
                    itemActions.find('.ui-uf-file-edit-icon').click(function (e) {
                        toggleEditBlock(e, itemId);
                    });
                }
            }

            const dialog = new BX.UI.EntitySelector.Dialog({
                id: `userfield-${itemId}`,
                context: `userfield-context-${itemId}`,
                targetNode: BX(`ui-uf-${itemId}`),
                popupOptions:
                    {
                        targetContainer: BX(`ui-uf-${itemId}`),
                    },
                width: 400,
                dropdownMode: true,
                showAvatars: false,
                hideByEsc: true,
                compactView: true,
                multiple: false,
                enableSearch: true,
                preload: true,
                events: {
                    'Item:onSelect': (event) => {
                        let editBlock = $(event.target.targetNode);
                        if (editBlock.length > 0) {
                            let fileField = editBlock.find('.fields.file.field-item > *');

                            if (fileField.length > 0) {
                                fileRename(itemId, event.data.item.title.text, fileField);
                            } else if (fileField.length === 0) {
                                fileRename(itemId, event.data.item.title.text, editBlock);
                            }
                        }
                        const popup = BX.PopupWindowManager.getCurrentPopup();
                        if (popup && popup.uniquePopupId === dialog.id) {
                            popup.close();
                        }

                    },
                    'onFirstShow': (event) => {
                        BX.ajax.runAction('bit:userfieldextensions.Controller.UserFieldNamesController.loadDialogItems', {}).then((response) => {
                            response.data.tabs.forEach((tab) => {
                                dialog.addTab(tab);
                            });

                            let tabsAmount = dialog.getTabs().length;
                            (tabsAmount < 6) ? dialog.setHeight(300) : dialog.setHeight(40 * tabsAmount);

                            dialog.selectFirstTab();

                            response.data.items.forEach((item) => {
                                dialog.addItem(item);
                            });

                        }, (badResponse) => {
                            console.error(badResponse);
                        });
                    }
                },
            });

        });
    }, 1000);
}


function addImageViewEvents(selector = '.ui-tile-uploader-items a') {
    let fileFields = $(selector);

    fileFields.each((index, item) => {
        item = $(item);
        item.mouseenter(fileFieldOnHover);
    });
}

function fileFieldOnHover(e) {
    e.preventDefault();
    e.stopPropagation();
    e.stopImmediatePropagation();

    let target = $(e.currentTarget);
    let popup = getImageViewPopup();
    if (popup.isShown() == false) {
        popup.fileFieldElement = e.currentTarget;
        let fileId = getFileId($(popup.fileFieldElement));
        showPopupFilePreview(fileId, popup);
    }
}


function showPopupFilePreview(fileId, popup) {
    const category = document.querySelector('[name="PARAMS[CATEGORY_ID]"]').value;
    if (category !== 0) {
        return;
    }

    BX.ajax.runAction('bit:userfieldextensions.Controller.FilePreviewController.getFilePreview', {
        data: {
            fileId: fileId,
        }
    }).then((response) => {

        if (response.data.image) {

            return response;
        }
    }, (badResponse) => {
        console.error(badResponse);
        let notify = new BX.UI.Notification.Balloon({
            content: badResponse.errors[0] ? badResponse.errors[0].message : "Не удалось загрузить превью изображения",
            stack: popup.notificationStack,
        });
        notify.show();
    }).then((response) => {

        if ($(popup.fileFieldElement).is(":hover")) {
            popup.close();
            popup.setContent(`<div class="image-view-container">` + `<img src="data:image/png;base64,${response.data.image}"></img>` + `</div>`);
            popup.setWidth(response.data.size.width);
            popup.setHeight(response.data.size.height);
            popup.show();
        }
    });
}

function getImageViewPopup() {
    return BX.PopupWindowManager.getPopupById("imageViewPopup");
}

function addImageViewPopup() {
    let popup = new BX.PopupWindow(
        "imageViewPopup",
        window.body,
        {
            closeIcon: {top: 0, right: 0},
            autoHide: true,
            hideByEsc: true,
            zIndex: 0,
            offsetLeft: 0,
            offsetTop: 0,
            draggable: {restrict: false},
            minHeight: 200,
            minWidth: 200,
            maxHeight: 600,
            maxWidth: 600,
            overlay: {
                backgroundColor: 'black', opacity: '95'
            }
        });
    if (typeof BX.UI.Notification == 'undefined') {
        return true;
    }
    popup.notificationStack = new BX.UI.Notification.Stack({
        id: "imagePopupNotifyStack",
        position: "bottom-center",
    });
}

function fileRename(fileId, fileName, element) {
    // если наименование совпадает с текущим, возвращаемся
    if (fileName == getBaseFileName(element.context.innerText))
        return;

    fileName = renameIfFileWithSameNameExists(fileName, element.context.innerText, element);

    let res = BX.ajax.runAction('bit:userfieldextensions.Controller.UserFieldFileController.changeFileName', {
        data: {
            fileId: fileId,
            fileName: fileName,
        }
    }).then((response) => {
        if (response.data[0]) {
            let $titleElement = $(element.context).find('.ui-tile-uploader-item-name-title');
            if ($titleElement.length > 0) {
                $titleElement.text(response.data[0]);
            }
            let $extensionElement = $(element.context).find('.ui-tile-uploader-item-name-extension');
            if ($extensionElement.length > 0) {
                $extensionElement.text('');
            }
        }


    }, (badResponse) => {
        console.error(badResponse);
    });

    return res;
}

function renameIfFileWithSameNameExists(fileName, currentName, element) {
    let fileList = element.parents('.webform-field-upload-list');

    let fileExistsNumber = 0; // при совпадении имён файлов итерируем на 1, потом добавляем к имени файла
    let fileNumbers = [];

    fileList.find('[data-bx-role="file-name"]').each((index, item) => {
        item = $(item);

        let fullFileName = getFullFileName(item.text());
        let baseFileName = getBaseFileName(fullFileName);

        if (fileName == baseFileName) {
            let comparisonFileExistsNumber = isNaN(parseInt(fullFileName.split('_').pop())) == false ? parseInt(fullFileName.split('_').pop()) : 0; // номер файла для сравнения
            fileNumbers[comparisonFileExistsNumber] = comparisonFileExistsNumber;
        }
    });

    for (let i = 0; i < fileNumbers.length + 1; i++) {
        if (i !== fileNumbers[i]) {
            fileExistsNumber = i;
            break;
        }
    }


    if (fileExistsNumber > 0)
        fileName = fileName + '_' + fileExistsNumber;

    return fileName;
}

function getFullFileName(fileName) {
    // вырезаем расширение и оставляем базовое имя вместе с постфиксом номера файла "_1", "_2", ...
    let fullFileName = fileName.split('.');

    if (fullFileName.length > 1)
        fullFileName = fullFileName.slice(0, -1);
    fullFileName = fullFileName.join('.');

    return fullFileName;
}

function getBaseFileName(fileName) {
    let fullFileName = getFullFileName(fileName);
    let baseFileName = fullFileName.split('_');

    if (baseFileName.length > 1)
        baseFileName = baseFileName.slice(0, -1);

    baseFileName = baseFileName.join('_');

    return baseFileName;
}

function toggleEditBlock(e, itemId) {

    let fieldParent = $($(e.currentTarget).parents('.ui-tile-uploader-item.ui-tile-uploader-item--complete')[0]);
    if (!fieldParent) {
        console.warn('fieldParent is empty');
        return false;
    }

    let wrapperBlock = fieldParent.closest('.main-field-file-wrapper');
    if (!wrapperBlock || wrapperBlock.length === 0) {
        console.warn('!wrapperBlock || wrapperBlock.length === 0');
        return false;
    }

    if (wrapperBlock.length > 0) {
        let dialog = BX.UI.EntitySelector.Dialog.getById('userfield-' + itemId);
        dialog.setTargetNode(wrapperBlock);

        if (dialog.isOpen())
            dialog.hide();
        else {
            dialog.show();
        }
    }

    return false;
}

function getFileId(fileFieldElement) {
    let fileId = null;

    if (fileFieldElement.length > 0) {
        let href = fileFieldElement.attr('href');
        if (!href)
            href = fileFieldElement.attr('src');
        let fileIdRegExp = /fileId=([\d]+)/gm;
        let fileIdExpArr = fileIdRegExp.exec(href);

        if (fileIdExpArr && fileIdExpArr[1]) {
            fileId = fileIdExpArr[1];
        } else {
            fileIdRegExp = /fileID=([\d]+)/gm;
            fileIdExpArr = fileIdRegExp.exec(href);
            fileId = fileIdExpArr[1];
        }
    }

    return fileId;
}