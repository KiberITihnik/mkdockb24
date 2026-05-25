class UrlHandler {
    extractIdAndTypeFromUrl(url) {
        const regex = /\/details\/(\d+)(?:\/|$)/;
        const companyPersonalUserRegex = /\/tasks\/task\/view\/(\d+)(?:\/|$)/;

        if (url.includes('/crm/deal/details/')) {
            const match = url.match(regex);
            return match ? {entityId: parseInt(match[1], 10), typeId: 2} : null;
        } else if (url.includes('/crm/contact/details/')) {
            const match = url.match(regex);
            return match ? {entityId: parseInt(match[1], 10), typeId: 3} : null;
        }
        return null;
    }

    isContactDetailsPage(url) {
        return url.includes('/crm/contact/details/') && !url.includes('/crm/contact/details/0/');
    }

    isDealDetailsPage(url) {
        return url.includes('/crm/deal/details/') &&
            !url.includes('/crm/deal/details/0/?category_id=0') &&
            !url.includes('/crm/deal/details/0/?login=yes&category_id=0') &&
            !url.includes('/crm/deal/details/0/?external_context=details_company_') &&
            !url.includes('/crm/deal/details/0/?login=yes&external_context=details_company_') &&
            !url.includes('/crm/deal/details/0/?category_id=1') &&
            !url.includes('/crm/deal/details/0/?login=yes&category_id=1') &&
            !url.includes('/crm/deal/details/0/?category_id=2') &&
            !url.includes('/crm/deal/details/0/?login=yes&category_id=2') &&
            !url.includes('/crm/deal/details/0/?parentTypeId=') &&
            !url.includes('/crm/deal/details/0/?login=yes&parentTypeId=');
    }
}

class ContactVerifier {
    addVerifyContactsForContact = (data) => {
        let contactPhoneElements;
        let contactEmailElements;

        const contentBlockPhone = document.querySelector('.ui-entity-editor-content-block[data-cid="PHONE"]');
        if (contentBlockPhone) {
            contactPhoneElements = contentBlockPhone.querySelectorAll('[data-cid="PHONE"] .crm-entity-widget-content-block-mutlifield');
        }

        const contentBlockEmail = document.querySelector('.ui-entity-editor-content-block[data-cid="EMAIL"]');
        if (contentBlockEmail) {
            contactEmailElements = contentBlockEmail.querySelectorAll('[data-cid="EMAIL"] .crm-entity-widget-content-block-mutlifield');
        }

        data.forEach((matchingData) => {
            const fieldType = matchingData.UF_TYPE;
            const fieldValue = matchingData.UF_VALUE;
            const isVerified = matchingData.UF_VERIFY === '1';

            if (fieldType === 'PHONE' && contactPhoneElements.length > 0) {
                const phoneElement = Array.from(contactPhoneElements).find(element => {
                    const phoneNumberElement = element.querySelector('.crm-entity-phone-number');
                    const cleanPhoneNumber = phoneNumberElement.innerText.trim().replace(/[^\d+]/g, '');
                    return phoneNumberElement && cleanPhoneNumber === fieldValue;
                });
                if (phoneElement) {
                    this.addVerifyBlockContact(phoneElement, isVerified);
                }
            } else if (fieldType === 'EMAIL' && contactEmailElements.length > 0) {
                const emailElement = Array.from(contactEmailElements).find(element => {
                    const emailElement = element.querySelector('.crm-entity-email');
                    return emailElement && emailElement.innerText.trim() === fieldValue;
                });
                if (emailElement) {
                    this.addVerifyBlockContact(emailElement, isVerified);
                }
            }
        });
    }

    addVerifyBlockContact(contactPhoneElements, isVerified) {
        const container = contactPhoneElements;
        if (!container) {
            return;
        }

        container.style.display = 'block';
        const divBox = document.createElement('div');
        divBox.className = 'box-custom-checkbox';

        const multifieldType = container.querySelector('.crm-entity-widget-content-block-mutlifield-type');
        const entityFieldValue = container.querySelector('.crm-entity-widget-content-block-mutlifield-value');
        divBox.appendChild(multifieldType);
        divBox.appendChild(entityFieldValue);

        container.innerHTML = '';
        container.appendChild(divBox);
        this.addVerifyBlock(contactPhoneElements, isVerified);
    }

    addVerifyBlock(container, isVerified) {
        let containerElement;

        if (typeof container === 'string') {
            containerElement = document.querySelector(container);
        } else if (container instanceof HTMLDivElement) {
            containerElement = container;
        } else {
            return;
        }

        if (!containerElement) {
            return;
        }

        const verification = document.createElement('div');
        verification.className = 'verification';
        verification.textContent = `Верифицирован: ${isVerified ? 'Да' : 'Нет'}`;
        containerElement.appendChild(verification);
    }

    handleContact(entityId, typeId) {
        const contactPhoneElements = document.querySelectorAll('.crm-entity-phone-number');
        const contactEmailElements = document.querySelectorAll('.crm-entity-email');

        if (!contactPhoneElements) {
            return;
        }
        if (!contactEmailElements) {
            return;
        }

        const phone = [];
        const email = [];

        contactPhoneElements.forEach(element => {
            const phoneNumber = element.textContent;
            const contactId = entityId;
            const cleanedPhoneNumber = phoneNumber.replace(/[^\d+]/g, '');
            phone.push({phone: cleanedPhoneNumber, contactId: contactId});
        });

        contactEmailElements.forEach(element => {
            const emailValue = element.textContent;
            const contactId = entityId;
            email.push({email: emailValue, contactId: contactId});
        });

        const verifyValue = 0;

        return {phone: phone, email: email, entityId: entityId, typeId: typeId, verifyValue: verifyValue};
    }
}

class DealVerifier {
    addVerifyContactsForDeal(data) {
        const elementClient = document.querySelector('[data-cid="CLIENT"]');
        const contentContainers = elementClient.querySelectorAll('.crm-entity-widget-content-block-inner-container');

        contentContainers.forEach(contentContainer => {
            if (!contentContainer.querySelector('[data-field-tag="CONTACT"]')) {
                return;
            }
            const clientBlocks = contentContainer.querySelectorAll('.crm-entity-widget-client-block');
            clientBlocks.forEach(clientBlock => {
                const linkElement = clientBlock.querySelector('a.crm-entity-widget-client-box-name');
                if (!linkElement) {
                    return;
                }
                const linkUrl = linkElement.getAttribute('href');
                const cleanedLinkUrl = parseInt(linkUrl.replace(/\D/g, ''), 10);
                const contactPhone = clientBlock.querySelector('.crm-entity-widget-client-contact-item.crm-entity-widget-client-contact-phone');
                const contactEmail = clientBlock.querySelector('.crm-entity-widget-client-contact-item.crm-entity-widget-client-contact-email');

                data.forEach(item => {
                    const contactId = parseInt(item.UF_CONTACT_ID);
                    const ufVerify = parseInt(item.UF_VERIFY);

                    if (cleanedLinkUrl === contactId) {
                        if (ufVerify === 1) {
                            if (item.UF_TYPE === "PHONE") {
                                contactPhone.style.color = "#0cab0c";
                                contactPhone.style.fontWeight = "bold";
                            } else if (item.UF_TYPE === "EMAIL") {
                                contactEmail.style.color = "#0cab0c";
                                contactEmail.style.fontWeight = "bold";
                            }
                        }
                    }
                });
            });
        });
    }

    handleDeal(entityId, typeId) {
        const elementClient = document.querySelector('[data-cid="CLIENT"]');
        if (elementClient) {
            const contentContainers = elementClient.querySelectorAll('.crm-entity-widget-content-block-inner-container');
            const emailArray = [];
            const phoneArray = [];

            contentContainers.forEach(contentContainer => {
                if (!contentContainer.querySelector('[data-field-tag="CONTACT"]')) {
                    return;
                }

                const clientBlocks = contentContainer.querySelectorAll('.crm-entity-widget-client-block');
                clientBlocks.forEach(clientBlock => {
                    const linkElement = clientBlock.querySelector('a.crm-entity-widget-client-box-name');
                    if (!linkElement) {
                        return;
                    }

                    const linkUrl = linkElement.getAttribute('href');
                    const cleanedLinkUrl = parseInt(linkUrl.replace(/\D/g, ''), 10);
                    const contactPhone = clientBlock.querySelector('.crm-entity-widget-client-contact-item.crm-entity-widget-client-contact-phone');
                    if (contactPhone) {
                        const phoneText = contactPhone.innerText.trim();
                        phoneArray.push({
                            phone: phoneText,
                            contactId: cleanedLinkUrl
                        });
                    }

                    const contactEmail = clientBlock.querySelector('.crm-entity-widget-client-contact-item.crm-entity-widget-client-contact-email');
                    if (contactEmail) {
                        const emailText = contactEmail.innerText.trim();
                        emailArray.push({
                            email: emailText,
                            contactId: cleanedLinkUrl
                        });
                    }
                });
            });

            const verifyValue = 0;

            return {phone: phoneArray, email: emailArray, entityId: entityId, typeId: typeId, verifyValue: verifyValue};
        }
    }
}

class AjaxService {
    sendRequest(phone, email, entityId, typeId, verifyValue, valueBeforeChange) {
        return new Promise((resolve, reject) => {
            if (phone.length === 0 && email.length === 0) {
                //reject(new Error("Массивы phone и email не могут быть пустыми."));
                return;
            }
            BX.ajax({
                url: '/local/lib/ajax/verifyMultiFieldsContact/verifyContactAndDealCardAjax.php',
                method: 'POST',
                dataType: 'json',
                data: {
                    phone: phone,
                    email: email,
                    entityId: entityId,
                    typeId: typeId,
                    verifyValue: verifyValue,
                    valueBeforeChange: valueBeforeChange,
                    sessid: BX.bitrix_sessid(),
                },
                onsuccess: function (data) {
                    try {
                        if (data.success) {
                            CRMVerification.resultContacts = [data.smartDzService];
                            resolve(data.smartDzService);
                        }/* else {
                            reject(new Error('Ошибка обработки AJAX-запроса'));
                        }*/
                    } catch (error) {
                        //reject(error);
                    }
                },
                onfailure: function (error) {
                    //reject(error);
                }
            });
        });
    }
}

class CheckboxManager {
    constructor() {
        this.ajaxService = new AjaxService();
    }

    observeChanges(resultArray) {
        const parentBlockPhone = document.querySelector('.ui-entity-editor-content-block[data-cid="PHONE"]');
        const blockMutlifieldsPhones = parentBlockPhone.querySelectorAll('.crm-entity-widget-content-block-mutlifield');
        const parentBlockEmail = document.querySelector('.ui-entity-editor-content-block[data-cid="EMAIL"]');
        const blockMutlifieldsEmails = parentBlockEmail.querySelectorAll('.crm-entity-widget-content-block-mutlifield');

        const verifyPhonesValues = [];
        const verifyEmailsValues = [];

        this.verifyValues(blockMutlifieldsPhones, verifyPhonesValues);
        this.verifyValues(blockMutlifieldsEmails, verifyEmailsValues);

        const targetElementPhones = document.querySelector('.ui-entity-editor-content-block[data-cid="PHONE"]');
        const targetElementEmails = document.querySelector('.ui-entity-editor-content-block[data-cid="EMAIL"]');

        targetElementPhones.style.flexWrap = 'wrap';
        targetElementEmails.style.flexWrap = 'wrap';

        let checkboxFlagPhonesAdded = false;
        let checkboxFlagEmailsAdded = false;
        let checkboxValuesArray = [];

        this.observeCheckboxChanges(targetElementPhones, verifyPhonesValues, checkboxFlagPhonesAdded, checkboxValuesArray, resultArray);
        this.observeCheckboxChanges(targetElementEmails, verifyEmailsValues, checkboxFlagEmailsAdded, checkboxValuesArray, resultArray);
    }

    observeCheckboxChanges(targetElement, verifyValuesArray, checkboxFlagAdded, checkboxValuesArray, resultArray) {
        let dataCid = targetElement.getAttribute('data-cid');

        const observer = new MutationObserver((mutationsList) => {
            for (const mutation of mutationsList) {
                if (mutation.type === 'attributes' && mutation.attributeName === 'class') {
                    const updatedClass = mutation.target.getAttribute('class');
                    if (!checkboxFlagAdded) {
                        const editorElements = targetElement.querySelectorAll('.crm-entity-widget-content-block-field-container.crm-entity-widget-content-block-field-container-double');
                        if (verifyValuesArray.length === editorElements.length) {
                            editorElements.forEach((editorElement, index) => {
                                const checkboxDiv = document.createElement('div');
                                checkboxDiv.classList.add('my-checkbox');
                                checkboxDiv.innerHTML = '<input type="checkbox"> Верифицирован';
                                checkboxDiv.style.marginBottom = '-15px';
                                checkboxDiv.style.top = '-5px';
                                editorElement.appendChild(checkboxDiv);
                                checkboxFlagAdded = true; // Изменить флаг только для текущего блока

                                const verifyValue = verifyValuesArray[index];
                                const checkbox = checkboxDiv.querySelector('input[type="checkbox"]');
                                checkbox.checked = verifyValue;

                                if (dataCid === 'PHONE') {
                                    checkboxValuesArray.push({[`phone${index}`]: verifyValue});
                                } else if (dataCid === 'EMAIL') {
                                    checkboxValuesArray.push({[`email${index}`]: verifyValue});
                                }
                            });
                        }
                        this.updateCheckbox(checkboxValuesArray, resultArray, editorElements);
                    }
                }
            }
        });

        const config = {attributes: true};
        observer.observe(targetElement, config);
    }

    verifyValues(blockMultifields, verifyValuesArray) {
        blockMultifields.forEach((blockMultifield) => {
            const verifyElement = blockMultifield.querySelector('.verification');
            if (!verifyElement) {
                return;
            }
            let verifyValue = verifyElement.textContent.includes('Да') ? true : verifyElement.textContent.includes('Нет') ? false : undefined;
            verifyValuesArray.push(verifyValue);
        });
    }

    updateCheckbox(checkboxValues, resultArray, editorElements) {
        const backElement = document.querySelector('.ui-entity-section-control-edit-mode');
        const successButton = backElement.querySelector('.ui-btn.ui-btn-success');
        const checkboxes = document.querySelectorAll('.my-checkbox input[type="checkbox"]');

        successButton.addEventListener('click', () => {
            let phoneValues = [];
            let emailValues = [];
            const resultEdited = this.editedPhoneAndEmailValues(editorElements);
            const updatedCheckboxValues = Array.from(checkboxes).map(checkbox => checkbox.checked ? 1 : 0);
            this.processContactCheckbox(updatedCheckboxValues, checkboxValues, resultArray, resultEdited);
        });
    }

    //получение отредактирвоанного значения телефона/емейла в момент сохраения контакта при редактировании.
    editedPhoneAndEmailValues(editorElements) {
        let phones = [];
        let emails = [];

        editorElements.forEach((editorElement) => {
            const phoneRegex = /^PHONE\[(\d+)\]\[VALUE\]$/;
            const emailRegex = /^EMAIL\[(\d+)\]\[VALUE\]$/;
            const input = editorElement.querySelector('input[name]');

            if (input) {
                const inputName = input.name;

                const phoneMatch = inputName.match(phoneRegex);
                const emailMatch = inputName.match(emailRegex);

                if (phoneMatch) {
                    const phoneIndex = phoneMatch[1];
                    const phoneValue = input.value;
                    phones.push({valueId: phoneIndex, value: phoneValue});
                } else if (emailMatch) {
                    const emailIndex = emailMatch[1];
                    const emailValue = input.value;
                    emails.push({valueId: emailIndex, value: emailValue});
                }
            }
        });

        return {phones, emails};
    }

    processContactCheckbox(updatedCheckboxValues, checkboxValues, resultArray, resultEdited) {
        let targetArray = [];
        if (resultArray.phone && checkboxValues.some(obj => obj.hasOwnProperty('phone0'))) {
            targetArray.push(...resultArray.phone);
        }
        if (resultArray.email && checkboxValues.some(obj => obj.hasOwnProperty('email0'))) {
            targetArray.push(...resultArray.email);
        }

        if (targetArray.length > 0 && updatedCheckboxValues.length === targetArray.length) {
            targetArray.forEach((item, index) => {
                item.verify = updatedCheckboxValues[index];
            });
        }

        CRMVerification.resultContacts[0].forEach(contact => {
            if (contact.UF_TYPE === 'PHONE') {
                resultArray.phone.forEach(phone => {
                    if (phone.phone === contact.UF_VALUE && phone.contactId.toString() === contact.UF_CONTACT_ID) {
                        phone.valueId = contact.UF_VALUE_ID;
                    }
                });
            }
            if (contact.UF_TYPE === 'EMAIL') {
                resultArray.email.forEach(email => {
                    if (email.email === contact.UF_VALUE && email.contactId.toString() === contact.UF_CONTACT_ID) {
                        email.valueId = contact.UF_VALUE_ID;
                    }
                });
            }
        });
        const newArray = CRMVerification.resultContacts.filter(contact => {
            if (contact.UF_TYPE === 'PHONE') {
                return !targetArray.some(target => target.phone === contact.UF_VALUE);
            } else if (contact.UF_TYPE === 'EMAIL') {
                return !targetArray.some(target => target.email === contact.UF_VALUE);
            }
            return true;
        });
        const updatedArray = newArray.map(contact => {
            let updatedContact = {...contact};
            updatedContact.verify = contact.UF_VERIFY;
            delete updatedContact.UF_VERIFY;

            if (contact.UF_TYPE === 'PHONE') {
                updatedContact.phone = contact.UF_VALUE;
                delete updatedContact.UF_VALUE;
            } else if (contact.UF_TYPE === 'EMAIL') {
                updatedContact.email = contact.UF_VALUE;
                delete updatedContact.UF_VALUE;
            }
            updatedContact.contactId = contact.UF_CONTACT_ID;
            delete updatedContact.UF_CONTACT_ID;

            delete updatedContact.ID;
            delete updatedContact.UF_TYPE;

            return updatedContact;
        });

        if (updatedArray.length > 0) {
            if (updatedArray.some(item => item.hasOwnProperty('phone'))) {
                resultArray.phone = updatedArray.filter(item => item.hasOwnProperty('phone'));
            }
            if (updatedArray.some(item => item.hasOwnProperty('email'))) {
                resultArray.email = updatedArray.filter(item => item.hasOwnProperty('email'));
            }
        }

        const updatedResultArray = this.updateResultArray(resultEdited, resultArray);
        let valueBeforeChange = 2;
        this.ajaxService.sendRequest(updatedResultArray.phone, updatedResultArray.email, updatedResultArray.entityId, updatedResultArray.typeId, updatedResultArray.verifyValue, valueBeforeChange);
    }

    updateResultArray(resultEdited, resultArray) {
        resultEdited.emails.forEach(emailItem => {
            let correspondingEmail = resultArray.email.find(item => item.valueId === emailItem.valueId);

            if (correspondingEmail) {
                correspondingEmail.email = emailItem.value;
            }
        });

        resultEdited.phones.forEach(phoneItem => {
            let correspondingPhone = resultArray.phone.find(item => item.valueId === phoneItem.valueId);

            if (correspondingPhone) {
                correspondingPhone.phone = phoneItem.value;
            }
        });

        return resultArray;
    }

}

class CRMVerification {
    static resultContacts = [];

    constructor() {
        this.urlHandler = new UrlHandler();
        this.contactVerifier = new ContactVerifier();
        this.dealVerifier = new DealVerifier();
        this.ajaxService = new AjaxService();
        this.checkboxManager = new CheckboxManager(this.typeContact);

        this.typeContact = 3;
        this.typeDeal = 2;
        this.valueBeforeChange = 1;

        this.init();
    }

    init() {
        BX.ready(() => {
            BX.addCustomEvent("SidePanel.Slider:onLoad", (event) => {
                const url = window.location.href;
                this.handleUrlChange(url);
            });
        });
    }

    handleUrlChange(url) {
        setTimeout(() => {
            if (this.urlHandler.isContactDetailsPage(url)) {
                this.handlePage(url, "Чтение или редактирование карточки контакта", this.contactVerifier.addVerifyContactsForContact, true);
            } else if (this.urlHandler.isDealDetailsPage(url)) {
                this.handlePage(url, "Чтение карточки Обращения", this.dealVerifier.addVerifyContactsForDeal, false);
            }
        }, 300);
    }

    handlePage(url, logMessage, addVerifyMethod, shouldObserveChanges) {
        const resultArray = this.controlValueCheckbox(url);
        if (resultArray !== undefined) {
            this.ajaxService.sendRequest(resultArray.phone, resultArray.email, resultArray.entityId, resultArray.typeId, resultArray.verifyValue, this.valueBeforeChange)
                .then(data => {
                    addVerifyMethod.call(this, data);
                    if (shouldObserveChanges) {
                        this.checkboxManager.observeChanges(resultArray);
                    }
                })
                .catch(error => {
                    console.error('Произошла ошибка при выполнении AJAX-запроса:', error);
                });
        }
    }

    controlValueCheckbox(url) {
        const resultExtractIdAndTypeFromUrl = this.urlHandler.extractIdAndTypeFromUrl(url);
        const entityId = resultExtractIdAndTypeFromUrl.entityId;
        const typeId = resultExtractIdAndTypeFromUrl.typeId;

        if (typeId === this.typeDeal) {
            return this.dealVerifier.handleDeal(entityId, typeId);
        } else if (typeId === this.typeContact) {
            return this.contactVerifier.handleContact(entityId, typeId);
        }
    }

}

new CRMVerification();