if (typeof window.fileDownloads === 'undefined') {
    window.fileDownloads = function () {
        
        BX.addCustomEvent("BX.UI.EntityEditorField:onLayout", BX.delegate(function () {
            let categoryObj = document.querySelector('[name="PARAMS[CATEGORY_ID]"]');
            if (!categoryObj) return;
            let category = categoryObj.value;
            if(category != 0)
                return;
            addFilesDownloadButtons();
        }));

    };
    BX.ready(() => {
        window.fileDownloads();
    });
}

function addFilesDownloadButtons(selector = ".ui-entity-editor-content-block-field-custom-file") {
    let fileFields = $(selector);

    fileFields.each((index, item) => {
        item = $(item);
        let hadFileFields = item.find('.field-item a').length > 0 || item.find('.field-item img').length > 0 || item.find('[data-bx-role="file-name"]').length > 0 || item.find('.ui-tile-uploader-items a').length > 0;

        if (item.find('.ui-uf-download-all').length === 0 && hadFileFields) {
            item.append(`<button class="ui-btn ui-btn-success ui-uf-download-all">Скачать файлы в архиве</button>`);
            item.find('.ui-uf-download-all').click(onFileDownloadButtonClick);
        }
    });
}

function onFileDownloadButtonClick(e) {
    let fileFields = $(e.currentTarget).parents('.ui-entity-editor-content-block-field-custom-file').find('.field-item a, .field-item img, .ui-tile-uploader-items a');

    let filesIds = [];
    fileFields.each((index, item) => {
        filesIds.push(getFileIdArchive($(item)));
    });

    $(e.currentTarget).addClass('ui-btn-wait');
    BX.ajax.runAction('bit:filedownloads.Controller.FilesDownloadController.filesDownload', {
        data: {
            filesIds: filesIds,
            entityId: getId(),
        }
    }).then((response) => {
        $(e.currentTarget).removeClass('ui-btn-wait');
        download(response.data.src, response.data.filename);
    }, (badResponse) => {
        $(e.currentTarget).removeClass('ui-btn-wait');
        console.error(badResponse);
    });
}

function getFileIdArchive(fileFieldElement) {
    let fileId = null;
    let fileIdRegExp = null;
    if (fileFieldElement.length > 0) {
        let href = fileFieldElement.attr('href');
        if (!href)
            href = fileFieldElement.attr('src');
        if (href.indexOf('fileId') > 0) {
            fileIdRegExp = /fileId=(\d+)/gm;
        } else {
            fileIdRegExp = /fileID=(\d+)/gm;
        }

        let fileIdExpArr = fileIdRegExp.exec(href);
        // добавлена проверка на пустоту для переменной fileIdExpArr иначе скрипт падает
        if (fileIdExpArr !== null && fileIdExpArr[1]) {
            fileId = fileIdExpArr[1];
        }
    }
    return fileId;
}

const download = async (url, filename) => {
    // const data = await fetch(url)
    // const blob = await data.blob()
    // const objectUrl = URL.createObjectURL(blob)
    const link = document.createElement('a')

    link.setAttribute('href', url)
    link.setAttribute('download', filename)
    link.style.display = 'none'

    document.body.appendChild(link)

    link.click()

    document.body.removeChild(link)
}

function getId() {
    return $('[data-cid="ID"] .ui-entity-editor-content-block-text').text();
}