if (typeof window.fileDownloads === 'undefined') {
    function findAndProcessFileContainers(parentElement = document.body) {
        const contentBlocks = parentElement.querySelectorAll('.ui-entity-editor-content-block[data-cid="UF_CRM_1615486334735"]');

        contentBlocks.forEach((contentBlock, index) => {
            const fileContainer = contentBlock.querySelector('[id*="file_container__"]');

            if (fileContainer) {
                const selectableView = fileContainer.querySelector('.main-file-field-selectable-view');

                if (selectableView) {
                    const fileLinks = selectableView.querySelectorAll('.main-file-field-selectable-view__viewer-decorator[href]');

                    const existingButton = contentBlock.querySelector('.ui-uf-download-all');
                    if (!existingButton && fileLinks.length > 0) {

                        const button = document.createElement('button');
                        button.className = 'ui-btn ui-btn-success ui-uf-download-all';
                        button.textContent = `Скачать файлы в архиве`;
                        button.addEventListener('click', function(event) {
                            onFileDownloadButtonClick(event, fileLinks);
                        });

                        const buttonContainer = document.createElement('div');
                        buttonContainer.style.marginTop = '10px';
                        buttonContainer.appendChild(button);
                        contentBlock.appendChild(buttonContainer);
                    }

                }/* else {
                    console.log('selectableView не найден в file_container');
                }*/
            }/* else {
                console.log(`file_container не найден в блоке ${index}`);
            }*/
        });
    }

    function observeFileContainers() {
        let categoryObj = document.querySelector('[name="PARAMS[CATEGORY_ID]"]');
        if (!categoryObj) return;
        let category = categoryObj.value;
        if(category != 0)
            return;

        const observer = new MutationObserver(function(mutations) {
            let shouldProcess = false;

            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList') {
                    // Проверяем, были ли добавлены новые узлы
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === Node.ELEMENT_NODE) {
                            // Проверяем, содержит ли добавленный узел нужные классы
                            if (node.classList &&
                                (node.classList.contains('ui-entity-editor-content-block') ||
                                    node.querySelector('.ui-entity-editor-content-block') ||
                                    node.querySelector('[id*="file_container__"]'))) {
                                shouldProcess = true;
                            }

                            // Также проверяем дочерние элементы
                            const descendantContentBlocks = node.querySelectorAll && node.querySelectorAll('.ui-entity-editor-content-block');
                            if (descendantContentBlocks && descendantContentBlocks.length > 0) {
                                shouldProcess = true;
                            }

                            const descendantFileContainers = node.querySelectorAll && node.querySelectorAll('[id*="file_container__"]');
                            if (descendantFileContainers && descendantFileContainers.length > 0) {
                                shouldProcess = true;
                            }
                        }
                    });
                }
            });

            if (shouldProcess) {
                setTimeout(() => {
                    findAndProcessFileContainers();
                }, 100);
            }
        });

        observer.observe(document.body, {
            childList: true,
            subtree: true
        });

    }

// Запускаем обработку сразу при загрузке
    document.addEventListener('DOMContentLoaded', function() {
        findAndProcessFileContainers();
        observeFileContainers();
    });

// Также запускаем сразу на случай, если DOM уже загружен
    if (document.readyState === 'loading') {
        // Страница еще загружается
    } else {
        // Страница уже загружена
        setTimeout(() => {
            findAndProcessFileContainers();
            observeFileContainers();
        }, 500);
    }
}

function onFileDownloadButtonClick(event, fileLinks) {
    let targetButton = event.currentTarget;

    let filesIds = [];
    fileLinks.forEach((link) => {
        filesIds.push(getFileIdArchive(link));
    });

    targetButton.classList.add('ui-btn-wait');

    const filesArray = Array.from(fileLinks);
    const fileIds = filesArray.map(link => {
        const href = link.href;
        const match = href.match(/fileId=(\d+)/);
        return match ? parseInt(match[1]) : null;
    }).filter(id => id !== null);

    BX.ajax.runAction('bit:filedownloads.Controller.FilesDownloadController.filesDownload', {
        data: {
            filesIds: fileIds,
            entityId: getId(),
        }
    }).then((response) => {
        targetButton.classList.remove('ui-btn-wait');
        download(response.data.src, response.data.filename);
    }, (badResponse) => {
        targetButton.classList.remove('ui-btn-wait');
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