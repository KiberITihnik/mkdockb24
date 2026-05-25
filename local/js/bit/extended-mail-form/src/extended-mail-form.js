import './extended-main-form.css';

export class ExtendedMailForm {
    constructor(options = {name: 'ExtendedMailForm'}) {
        this.name = options.name;
        this.deals = {};
        this._frameDocument = {};
        this._currentDealId = null;
        this._dealCreatedDate = null;
        this.linkDealDialog = null;
        this.init()
    }

    init() {
        this.bindEvents()
    }

    get dealCreatedDate() {
        return this._dealCreatedDate;
    }

    set dealCreatedDate(value) {
        this._dealCreatedDate = value;
    }

    get currentDealId() {
        return this._currentDealId;
    }

    set currentDealId(value) {
        this._currentDealId = value;
    }


    get frameDocument() {
        return this._frameDocument;
    }

    set frameDocument(value) {
        this._frameDocument = value;
    }

    bindEvents() {
        BX.addCustomEvent("SidePanel.Slider:onOpenComplete", this.handleSliderLoad.bind(this));
        BX.addCustomEvent("SidePanel.Slider:onLoad", this.handleSliderLoad.bind(this));
        BX.addCustomEvent("onAjaxSuccess", this.handleAjaxSuccess.bind(this));
        BX.addCustomEvent("MailForm:submit", this.handleMailFormSubmit.bind(this));
    }

    handleMailFormSubmit(mailForm) {
        if (!mailForm?.htmlForm) {
            console.error("Форма не найдена");
            return;
        }

        const mailFormValueItems = mailForm.htmlForm?.querySelectorAll("div.main-mail-form-value-item");

        if (!mailFormValueItems || mailFormValueItems.length === 0) {
            return;
        }

        if (this.dealCreatedDate) {
            const values = Array.from(mailFormValueItems, input => input.textContent);
            const resultText = `Ответ на обращение: №${this.currentDealId} от ${this.dealCreatedDate}, ${values.join(", ")}`;
            const targetInput = mailForm.htmlForm.querySelector("input.main-mail-form-field-value");

            if (targetInput) {
                targetInput.value = resultText;
            }
        }
    }

    getDealCreatedDate(dealId) {
        return new Promise((resolve, reject) => {
            const data = {
                data: {
                    dealId: dealId,
                },
                sessid: BX.bitrix_sessid()
            };

            BX.ajax({
                url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealCreatedDate",
                method: "POST",
                data: data,
                dataType: 'json',
                onsuccess: response => {
                    resolve(response);
                },
                onfailure: error => {
                    reject(error);
                }
            });
        });
    }

    handleAjaxSuccess(params, requestData) {
        const requestUrl = requestData.url;
        const responseData = requestData.data;
        const regex = /\/bitrix\/components\/bitrix\/crm\.activity\.editor\/ajax\.php\?action=save_email&context=deal-\d+/;

        if ((requestUrl && regex.test(requestUrl)) && (responseData && !responseData.ERROR)) {
            const selectedDealsValues = [];
            for (let [key, value] of responseData) {
                if (key.startsWith('selectedDeals[')) {
                    selectedDealsValues.push(value);
                }
            }

            if (selectedDealsValues.length > 0) {
                this.closeDealsAndAddComment(selectedDealsValues).then(response => {
                    if (response.length > 0) {
                        console.log(response)
                    }
                }).catch(error => {
                    console.error('Failed to get deals:', error);
                });
            }
        }
    }

    handleSliderLoad(params) {
        const url = params.getSlider()?.getUrl();
        if (this.isMailFormPage(url)) {
            this.handleMailFormPage(params);
        }
    }

    isMailFormPage(url) {
        const typeId = BX.MailActivityType;
        const regex = new RegExp(`/bitrix/components/bitrix/crm\\.activity\\.planner/slider\\.php.*TYPE_ID=${typeId}`, 'i');
        return regex.test(url);
    }

    handleMailFormPage(params) {
        this.frameDocument = params.getSlider().getFrameWindow().document
        const mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');

        if (mainMailFormFieldValueWrapper) {
            this.currentDealId = this.getCurrentDealId();
            if (!this.currentDealId) {
                this.currentDealId = this.extractCurrentDealIdFromUrl(params);
            }

            this.getDealCreatedDate(this.currentDealId).then(dealCreatedDate => {
                this.dealCreatedDate = dealCreatedDate
            }).catch(error => {
                console.error('Failed to get deal created time:', error);
            });

            const slider = top.BX.SidePanel.Instance.getSliderByWindow(window);

            if (slider) {
                this.getDealAccountValue().then(dealAccountValue => {
                    if (dealAccountValue) {
                        this.loadDeals(this.getDealsByPersonalAccount.bind(this, dealAccountValue));
                    } else {
                        this.getDealAccountValueFromServer().then(alternativeDealAccountValue => {
                            this.loadDeals(this.getDealsByPersonalAccount.bind(this, alternativeDealAccountValue));
                        }).catch(error => {
                            console.error('Failed to get deal account value:', error);
                        });
                    }
                }).catch(error => {
                    console.error('Failed to get deal account value:', error);
                });
            }
        }
    }

    getDealAccountValueFromServer() {
        return new Promise((resolve, reject) => {
            const data = {
                data: {
                    dealId: this.currentDealId,
                },
                sessid: BX.bitrix_sessid()
            };

            BX.ajax({
                url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealAccountValue",
                method: "POST",
                data: data,
                dataType: 'json',
                onsuccess: response => {
                    resolve(response);
                },
                onfailure: error => {
                    reject(error);
                }
            });
        });
    }

    loadDeals(dealsLoader) {
        if (BX.type.isNotEmptyObject(this.deals)) {
            this.createDealSelectElements(this.frameDocument);
        } else {
            dealsLoader()
                .then(deals => {
                    this.deals = deals;
                    this.createDealSelectElements(this.frameDocument);
                })
                .catch(error => {
                    console.error('Failed to get deals:', error);
                });
        }
    }

    getDealAccountValue() {
        return new Promise((resolve, reject) => {
            const dealAccountData = BX.Crm?.EntityEditor?.getDefault()?.getControlById("UF_CRM_1614588720886")?.getValue();
            if (Array.isArray(dealAccountData) || (typeof dealAccountData === 'object' && 'VALUE' in dealAccountData)) {
                resolve(dealAccountData.VALUE);
            } else {
                resolve('');
            }
        });
    }

    getCurrentDealId() {
        return BX.Crm?.EntityEditor?.getDefault()?.getEntityId();
    }

    extractCurrentDealIdFromUrl(params) {
        const url = params.getSlider()?.getUrl();
        const match = url.match(/(?:&|\/)OWNER_ID=(\d+)/);
        return match ? match[1] : null;
    }

    removeAllSelectedDealsInputs() {
        const selectedDealsInputs = this.getSelectedDealsInput();
        selectedDealsInputs.forEach(input => {
            input.remove()
        });
    }

    createDealSelectElements(frameDocument) {
        let tileSelectCustom = frameDocument.querySelector('.ui-tile-selector-select-custom');

        if (!tileSelectCustom) {
            const container = document.createElement('span');
            container.classList.add('ui-tile-selector-select-container');

            const tileSelectCustom = document.createElement('span');
            tileSelectCustom.classList.add('ui-tile-selector-select', 'ui-tile-selector-select-custom');
            tileSelectCustom.textContent = '+ Добавить обращение';
            container.appendChild(tileSelectCustom);

            frameDocument.querySelector('.main-mail-form-field-value-wrapper').appendChild(container);

            const style = frameDocument.createElement('style');
            style.textContent = `
                .ui-tile-selector-select.ui-tile-selector-select-custom {
                    color: red;
                    margin: 0;
                }
                .ui-tile-selector-select.ui-tile-selector-select-custom:before {
                    display: none;
                }
                
                .ui-tile-selector-select:hover {
                    border-bottom-color: red;
                }
            `;
            frameDocument.head.appendChild(style);
        }

        tileSelectCustom = frameDocument.querySelector('.ui-tile-selector-select-custom');

        if (tileSelectCustom) {
            const dialogHeader = '<div class="close-header"><div id="close-button"><span class="close-button">&times;</span></div></div>';

            this.linkDealDialog = new BX.UI.EntitySelector.Dialog({
                targetNode: document.getElementById("divmain_mail_form_crm_act_email_create_form_editor"),
                id: "extended-deal-mail-form",
                multiple: true,
                items: this.deals,
                enableSearch: true,
                dropdownMode: true,
                header: dialogHeader,
                autoHide: true,
                offsetTop: 50,
                offsetLeft: 120,
                hideByEsc: true,
                tabs: [
                    {
                        id: 'deal', title: 'Обращения', itemOrder: {'id': 'desc'}
                    },
                ],
                events: {
                    'Item:onSelect': this.handleItemSelect.bind(this),
                    'Item:onDeselect': this.handleItemDeselect.bind(this)
                }
            });

            tileSelectCustom.addEventListener('click', () => {
                this.linkDealDialog.show();
            });


            this.linkDealDialog.getHeader()?.getContainer()?.querySelector('#close-button')?.addEventListener('click', () => {
                this.linkDealDialog.hide();
            });

            this.removeAllSelectedDealsInputs()
        }
    }

    handleItemSelect(event) {
        const selectedItem = event.getData().item;
        const selectedItemId = selectedItem.getId();
        const selectedItemData = `№${selectedItemId} от ${selectedItem.getSupertitle()}`;

        const mainMailFormFieldValue = this.frameDocument.querySelector('.main-mail-form-field-value');
        const mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');

        if (mainMailFormFieldValue && mainMailFormFieldValueWrapper) {
            const mainMailFormFieldValueItem = document.createElement('div');
            mainMailFormFieldValueItem.setAttribute('id', 'deal-' + selectedItemId);
            mainMailFormFieldValueItem.classList.add('main-mail-form-value-item')
            mainMailFormFieldValueItem.textContent = selectedItemData
            mainMailFormFieldValue.insertAdjacentElement('afterend', mainMailFormFieldValueItem);
        }

        this.updateSelectedDeals(selectedItemId, true);
    }

    handleItemDeselect(event) {
        const deselectedItem = event.getData().item;
        const deselectedItemId = deselectedItem.getId();

        const mainMailFormFieldValue = this.frameDocument.querySelector('.main-mail-form-field-value');
        const mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');

        if (mainMailFormFieldValue && mainMailFormFieldValueWrapper) {
            mainMailFormFieldValueWrapper.querySelector('#deal-' + deselectedItemId)?.remove()
        }

        this.updateSelectedDeals(deselectedItemId, false);
    }

    getDealsByPersonalAccount(accountValue) {
        return new Promise((resolve, reject) => {
            const data = {
                data: {
                    accountNumber: accountValue,
                    currentDealId: this.currentDealId,
                },
                sessid: BX.bitrix_sessid()
            };

            BX.ajax({
                url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealsForSelectorByAccountNumber",
                method: "POST",
                data: data,
                dataType: 'json',
                onsuccess: response => {
                    resolve(response || []);
                },
                onfailure: error => {
                    reject(error);
                }
            });
        });
    }

    closeDealsAndAddComment(selectedDealIds) {
        return new Promise((resolve, reject) => {
            const data = {
                data: {
                    dealIds: selectedDealIds,
                    currentDealId: this.currentDealId
                },
                sessid: BX.bitrix_sessid()
            };

            BX.ajax({
                url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.closeDealsAndAddComment",
                data: data,
                method: 'POST',
                dataType: 'json',
                onsuccess: response => {
                    resolve(response);
                },
                onfailure: error => {
                    reject(error);
                }
            });
        });
    }

    getSelectedDealsInput() {
        return this.frameDocument.querySelectorAll('input[name="selectedDeals[]"]');
    }

    updateSelectedDeals(itemId, isSelected) {
        const form = this.frameDocument.getElementById('crm_act_email_create_form');
        if (!form) return;

        if (isSelected) {
            const input = this.frameDocument.createElement('input');
            input.type = 'hidden';
            input.name = 'selectedDeals[]';
            input.value = itemId;
            form.appendChild(input);
        } else {
            const inputToRemove = form.querySelector('input[name="selectedDeals[]"][value="' + itemId + '"]');
            if (inputToRemove) {
                form.removeChild(inputToRemove);
            }
        }
    }
}

new ExtendedMailForm()