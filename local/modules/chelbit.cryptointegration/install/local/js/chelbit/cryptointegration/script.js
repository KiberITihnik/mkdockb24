BX.ready(function() {
    const observer = new MutationObserver(function(mutations) {
        let taskToolbar = document.querySelector('.tasks-full-card-chips');
        if(taskToolbar) {
            // Проверяем, что кнопка еще не добавлена
            if(!document.querySelector('[data-task-chip-id="document"]')) {
                addTaskSignButton(taskToolbar);
                BX.addCustomEvent('onTaskTagSelect', () => {setTimeout(addTaskSignButton, 100);});

                observer.disconnect(); // Отключаем наблюдение после добавления кнопки
            }
        }
    });

    // Начинаем наблюдение за изменениями в DOM
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });

});

async function addTaskSignButton(allChipsContainers) {
    let ecpButton = BX('task-sign-ecp') ?? null;

    let tagsField = document.querySelector('[data-task-field-id="tags"]');
    let hasEcpTag = false;

    if(tagsField) {
        let tagsValue = tagsField.getAttribute('data-task-field-value');

        if(tagsValue) {
            // Разделяем теги по запятой и проверяем наличие ЭЦП
            let tagsArray = tagsValue.split(',');
            hasEcpTag = tagsArray.some(tag => tag.trim() === 'ЭЦП');
        }
    } else {
        console.log('Пункт 2 - Поле тегов не найдено');
    }

    let matches = window.location.href.match(/\/task\/view\/(\d+)\//);

    if (matches === null || matches[1] <= 0) {
        //showError("Не удалось найти номер задачи");
        return;
    }

    let taskId = matches[1];

    if (hasEcpTag && !ecpButton)
    {
        let newButton = BX.create('div', {
            attrs: {
                'className': 'ui-chip --shadow-no-accent --l --compact',
                'id': 'task-sign-ecp',
                'tabindex': '0',
                'data-task-chip-id': 'sign-ecp'
            },
            children: [
                BX.create('div', {
                    attrs: {
                        'className': 'ui-chip-icon'
                    },
                    children: [
                        BX.create('div', {
                            attrs: {
                                'className': 'ui-icon-set --o-attach'
                            }
                        })
                    ]
                }),
                BX.create('div', {
                    attrs: {
                        'className': 'ui-chip-text'
                    },
                    text: 'Подписать ЭЦП'
                })
            ]
        });

        BX.bind(newButton, 'click', function() {
            openSignModal(taskId);
        });

        allChipsContainers.appendChild(newButton);
    }
    else if(ecpButton) {
        console.log('Кнопка уже существует - удаляем');
        BX.remove(ecpButton);
    }
}

function openSignModal(taskId = null) {
    let popup = BX.PopupWindowManager.getPopupById('chelbit-cryptosign-modal') ?? new BX.PopupWindow('chelbit-cryptosign-modal', window.body, {
        autoHide: false,
        content: `
                <div id="chelbit-cryptosign-modal-content">
                    <div class="ui-form">
                        <div class="ui-form-row">
                            <div class="ui-form-label">
                                <div class="ui-ctl-label-text">Доступные сертификаты</div>
                            </div>
                            <div class="ui-form-content">
                                <div class="ui-ctl ui-ctl-textbox ui-ctl-w100">
                                    <select class="ui-ctl-element" id="chelbit-cryptosign-certificates">
                                        <option>Выберите сертификат</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="ui-form-row">
                            <div class="ui-form-label">
                                <div class="ui-ctl-label-text">Договор</div>
                            </div>
                            <div class="ui-form-content">
                                <div class="ui-ctl ui-ctl-textbox ui-ctl-w100">
                                    <select class="ui-ctl-element" id="chelbit-cryptosign-documents">
                                        <option>Выберите договор</option>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `,
        titleBar: {
            content: BX.create('h3', {
                text: 'Подписать документ ЭЦП'
            })
        },
        closeByEsc: true,
        closeIcon: true,
        minWidth: 400,
        minHeight: 400,
        events: {
            onPopupShow: function () {
                let documentsSelect = document.getElementById('chelbit-cryptosign-documents');
                let certificatesSelect = document.getElementById('chelbit-cryptosign-certificates');
                if(!documentsSelect || !certificatesSelect) {
                    showError("Не удалось открыть окно для подписания");
                    popup.destroy();
                    return;
                }

                addDocumentsToSelect(documentsSelect);
                addSertificatesToSelect(certificatesSelect);
            },
        },
        overlay: {
            backgroundColor: 'rgba(0, 0, 0, 0.6)',
        },
        buttons: [
            new BX.PopupWindowButton({
                text: "Подписать" ,
                className: "popup-window-button-accept" ,
                events: {click: async function(){
                        let className = this.className;
                        let newClasses = String(className).split(' ');
                        newClasses.push('ui-btn-wait ui-btn ui-btn-success');
                        this.setClassName(newClasses.join(' '));

                        let windowContainer = this.popupWindow.contentContainer;
                        let certSerialNumber = windowContainer.querySelector('#chelbit-cryptosign-certificates')?.value ?? '';
                        let docId = parseInt(windowContainer.querySelector('#chelbit-cryptosign-documents')?.value ?? 0);

                        if(!certSerialNumber || certSerialNumber.length <=0 || !docId || docId <= 0) {
                            showError("Выберите сертификат и договор");
                            this.setClassName(className);
                            return;
                        }

                        let documentSigned = await signDocument(certSerialNumber, docId, taskId);
                        if(documentSigned)
                            popup.destroy();

                        this.setClassName(className);
                    }}
            }),
        ],
    });

    popup.show();
}

async function addDocumentsToSelect(selectElement) {
    selectElement.innerHTML = '';

    //узнаем id задачи из URL
    let matches = window.location.href.match(/\/task\/view\/(\d+)\//);
    if (matches[1] <= 0) {
        showError("Не удалось найти номер задачи");
        return;
    }

    let taskId = matches[1];

    let documents = await BX.ajax.runAction('chelbit:taskdoctemplates.documents.get', {
        data: {
            taskId:taskId,
        }
    }).then(function(response) {
        return response.data;
    }, function(badResponse) {
        console.error(badResponse);
        return [];
    }) ?? [];

    for (let i = 0; i < documents.length; i++) {
        selectElement.innerHTML += `<option value="${documents[i].ID}">${documents[i].NAME}</option>`;
    }

    return documents.length > 0;
}

async function addSertificatesToSelect(selectElement) {
    selectElement.innerHTML = '';

    const cadesplugin = window.cadesplugin;
    const oStore = await cadesplugin.CreateObjectAsync("CAdESCOM.Store");
    await oStore.Open();

    const certs = await oStore.Certificates;

    const findCerts = await certs.Find(cadesplugin.CAPICOM_CERTIFICATE_FIND_TIME_VALID)

    const count = await findCerts.Count;

    if (count === 0) {
        showError("Нет доступных сертификатов");
        return;
    }

    let certsList = [];

    for (let index = 0; index < count; index++) {
        const certApi = await findCerts.Item(index + 1)

        let cert = {
            issuerInfo: await certApi.IssuerName,
            privateKey: await certApi.PrivateKey,
            serialNumber: await certApi.SerialNumber,
            subjectInfo: await certApi.SubjectName,
            thumbprint: await certApi.Thumbprint,
            validPeriod: {
                from: await certApi.ValidFromDate,
                to: await certApi.ValidToDate,
            },
        };

        cert['parsedInfo'] = getCertInfo('subjectInfo', cert) ?? {};

        certsList.push(cert);
    }

    for (let i = 0; i < certsList.length; i++) {
        let info = certsList[i].parsedInfo;
        selectElement.innerHTML += `<option value="${certsList[i].serialNumber}">${info?.OWNER??''} ${info?.DEPARTMENT??''} ${info?.LASTNAME??''} ${info?.FIRSTNAME??''}</option>`;
    }

    return certsList.length > 0;
}

async function signDocument(certSerialNumber, docId, taskId) {
    try {
        const cadesplugin = window.cadesplugin;
        const oStore = await cadesplugin.CreateObjectAsync("CAdESCOM.Store");
        await oStore.Open();

        const certs = await oStore.Certificates;
        const certCount = await certs.Count;

        let findedCert = null;
        let certInfo = {};

        for (let index = 0; index < certCount; index++) {
            let cert = await certs.Item(index + 1);
            let serialNumber = await cert.SerialNumber;
            if (serialNumber === certSerialNumber) {
                findedCert = cert;
                certInfo = {
                    issuerInfo: await findedCert.IssuerName,
                    privateKey: await findedCert.PrivateKey,
                    serialNumber: await findedCert.SerialNumber,
                    subjectInfo: await findedCert.SubjectName,
                    thumbprint: await findedCert.Thumbprint,
                    validPeriod: {
                        from: await findedCert.ValidFromDate,
                        to: await findedCert.ValidToDate,
                    },
                };
                certInfo['parsedInfo'] = getCertInfo('subjectInfo', certInfo) ?? {};
                break;
            }
        }

        if (!findedCert) {
            showError("Сертификат не найден");
            return false;
        }

        let fileParams = await BX.ajax.runAction('chelbit:cryptointegration.tasks.getTaskFileToSign', {
            data: {
                fileId:docId,
                certInfo: certInfo,
            }
        }).then(function(response) {
            return response.data;
        }, function(badResponse) {
            console.error(badResponse);
            showError(badResponse?.errors[0]?.message ?? 'Неизвестная ошибка');
            return [];
        }) ?? [];

        if(!fileParams) {
            showError("Не удалось получить параметры договора");
            return false;
        }

        let fileData = fileParams.BLOB;

        const oSigner = await cadesplugin.CreateObjectAsync("CAdESCOM.CPSigner");
        await oSigner.propset_Certificate(findedCert);
        await oSigner.propset_Options(cadesplugin.CAPICOM_CERTIFICATE_INCLUDE_WHOLE_CHAIN);

        const oAtts = await cadesplugin.CreateObjectAsync("CADESCOM.CPAttribute");
        await oAtts.propset_Name(cadesplugin.CAPICOM_AUTHENTICATED_ATTRIBUTE_SIGNING_TIME);
        await oAtts.propset_Value(new Date());
        const authenticatedAttributes2 = await oSigner.AuthenticatedAttributes2;
        await authenticatedAttributes2.Add(oAtts)


        const oSignedData = await cadesplugin.CreateObjectAsync("CAdESCOM.CadesSignedData");
        await oSignedData.propset_ContentEncoding(cadesplugin.CADESCOM_BASE64_TO_BINARY);
        await oSignedData.propset_Content(fileData);

        const signature = await oSignedData.SignCades(oSigner, cadesplugin.CADESCOM_CADES_BES);

        const blobSignature = new Blob([signature], {type: "application/pkcs7-signature"});
        const blobCert = new Blob([await findedCert.Export(cadesplugin.CADESCOM_ENCODE_BASE64)]);
        const blobFileData = new Blob([fileData], {type: fileParams.TYPE});

        return await BX.ajax.runAction('chelbit:cryptointegration.tasks.saveSignedDocument', {
            data: {
                blobSignature: await blobSignature.text(),
                blobCert: await blobCert.text(),
                blobFileData:fileData,
                fileName:fileParams.ORIGINAL_NAME,
                taskId: taskId,
            }
        }).then(function(response) {
            if (response.data) {
                showNotify("Документ подписан, задача будет закрыта");

                // перезагружаем фрейм задачи
                setTimeout(() => {window.location.reload();}, 3000);
                return true;
            }
            return false;
        }, function(badResponse) {
            console.error(badResponse);
            showError(badResponse?.errors[0]?.message ?? 'Неизвестная ошибка');
            return false;
        }) ?? [];
    } catch (err) {
        console.error(err);
        console.error("Ошибка при подписании документа: ", err.message);
        showError("Ошибка при подписании документа");
    }
}

function showError(errorMessage) {
    BX.UI.Notification.Center.notify({
        content: `<div class="error-message">${errorMessage}</div>`,
        position: "top-right",
    });
}

function showNotify(message) {
    BX.UI.Notification.Center.notify({
        content: message,
        position: "top-right",
    });
}

function getCertInfo(subjectIssuer, data) {
    if (!data[subjectIssuer]) {
        throw new Error('Не верно указан аттрибут')
    }

    const subjectIssuerArr = data[subjectIssuer].split(', ')
    const _possibleInfo = possibleInfo(subjectIssuer)

    const formedSubjectIssuerInfo = {}

    subjectIssuerArr.map(tag => {
        const tagArr = tag.split('=');
        tagArr[0] = `${tagArr[0]}=`

        formedSubjectIssuerInfo[_possibleInfo[tagArr[0]]] = tagArr[1]
    })

    return formedSubjectIssuerInfo
}

function possibleInfo(subjectIssuer) {
    const attrs = {
        'UnstructuredName=': 'UNAME',
        'E=': 'EMAIL',
        'C=': 'COUNTRY',
        'S=': 'REGION',
        'L=': 'CITY',
        'STREET=': 'STREET',
        'O=': 'COMPANY',
        'T=': 'POSITION',
        'ОГРНИП=': 'OGRNIP',
        'OGRNIP=': 'OGRNIP',
        'SNILS=': 'SNILS',
        'СНИЛС=': 'SNILS',
        'INN=': 'INN',
        'ИНН=': 'INN',
        'ИНН ЮЛ=': 'INN_YUL',
        'ОГРН=': 'OGRN',
        'OGRN=': 'OGRN',
    };

    switch (subjectIssuer) {
        case 'subjectInfo':
            attrs['SN='] = 'LASTNAME';
            attrs['G='] = 'FIRSTNAME';
            attrs['CN='] = 'OWNER';
            attrs['OU='] = 'DEPARTMENT';

            return attrs;
        case 'issuerInfo':
            attrs['CN='] = 'CERTIFICATE_AUTHORITY';
            attrs['OU='] = 'TYPE';

            return attrs;

        default:
            throw new Error('Не верно указан кейс получаемых данных');
    }
}