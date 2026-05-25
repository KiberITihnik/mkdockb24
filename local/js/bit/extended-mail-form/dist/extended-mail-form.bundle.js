/* eslint-disable */
this.BX = this.BX || {};
(function (exports) {
    'use strict';

    function _createForOfIteratorHelper(o, allowArrayLike) { var it = typeof Symbol !== "undefined" && o[Symbol.iterator] || o["@@iterator"]; if (!it) { if (Array.isArray(o) || (it = _unsupportedIterableToArray(o)) || allowArrayLike && o && typeof o.length === "number") { if (it) o = it; var i = 0; var F = function F() {}; return { s: F, n: function n() { if (i >= o.length) return { done: true }; return { done: false, value: o[i++] }; }, e: function e(_e) { throw _e; }, f: F }; } throw new TypeError("Invalid attempt to iterate non-iterable instance.\nIn order to be iterable, non-array objects must have a [Symbol.iterator]() method."); } var normalCompletion = true, didErr = false, err; return { s: function s() { it = it.call(o); }, n: function n() { var step = it.next(); normalCompletion = step.done; return step; }, e: function e(_e2) { didErr = true; err = _e2; }, f: function f() { try { if (!normalCompletion && it["return"] != null) it["return"](); } finally { if (didErr) throw err; } } }; }
    function _unsupportedIterableToArray(o, minLen) { if (!o) return; if (typeof o === "string") return _arrayLikeToArray(o, minLen); var n = Object.prototype.toString.call(o).slice(8, -1); if (n === "Object" && o.constructor) n = o.constructor.name; if (n === "Map" || n === "Set") return Array.from(o); if (n === "Arguments" || /^(?:Ui|I)nt(?:8|16|32)(?:Clamped)?Array$/.test(n)) return _arrayLikeToArray(o, minLen); }
    function _arrayLikeToArray(arr, len) { if (len == null || len > arr.length) len = arr.length; for (var i = 0, arr2 = new Array(len); i < len; i++) arr2[i] = arr[i]; return arr2; }
    var ExtendedMailForm = /*#__PURE__*/function () {
      function ExtendedMailForm() {
        var options = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {
          name: 'ExtendedMailForm'
        };
        babelHelpers.classCallCheck(this, ExtendedMailForm);
        this.name = options.name;
        this.deals = {};
        this._frameDocument = {};
        this._currentDealId = null;
        this._dealCreatedDate = null;
        this.linkDealDialog = null;
        this.init();
      }
      babelHelpers.createClass(ExtendedMailForm, [{
        key: "init",
        value: function init() {
          this.bindEvents();
        }
      }, {
        key: "bindEvents",
        value: function bindEvents() {
          BX.addCustomEvent("SidePanel.Slider:onOpenComplete", this.handleSliderLoad.bind(this));
          BX.addCustomEvent("SidePanel.Slider:onLoad", this.handleSliderLoad.bind(this));
          BX.addCustomEvent("onAjaxSuccess", this.handleAjaxSuccess.bind(this));
          BX.addCustomEvent("MailForm:submit", this.handleMailFormSubmit.bind(this));
        }
      }, {
        key: "handleMailFormSubmit",
        value: function handleMailFormSubmit(mailForm) {
          var _mailForm$htmlForm;
          if (!(mailForm !== null && mailForm !== void 0 && mailForm.htmlForm)) {
            console.error("Форма не найдена");
            return;
          }
          var mailFormValueItems = (_mailForm$htmlForm = mailForm.htmlForm) === null || _mailForm$htmlForm === void 0 ? void 0 : _mailForm$htmlForm.querySelectorAll("div.main-mail-form-value-item");
          if (!mailFormValueItems || mailFormValueItems.length === 0) {
            return;
          }
          if (this.dealCreatedDate) {
            var values = Array.from(mailFormValueItems, function (input) {
              return input.textContent;
            });
            var resultText = "\u041E\u0442\u0432\u0435\u0442 \u043D\u0430 \u043E\u0431\u0440\u0430\u0449\u0435\u043D\u0438\u0435: \u2116".concat(this.currentDealId, " \u043E\u0442 ").concat(this.dealCreatedDate, ", ").concat(values.join(", "));
            var targetInput = mailForm.htmlForm.querySelector("input.main-mail-form-field-value");
            if (targetInput) {
              targetInput.value = resultText;
            }
          }
        }
      }, {
        key: "getDealCreatedDate",
        value: function getDealCreatedDate(dealId) {
          return new Promise(function (resolve, reject) {
            var data = {
              data: {
                dealId: dealId
              },
              sessid: BX.bitrix_sessid()
            };
            BX.ajax({
              url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealCreatedDate",
              method: "POST",
              data: data,
              dataType: 'json',
              onsuccess: function onsuccess(response) {
                resolve(response);
              },
              onfailure: function onfailure(error) {
                reject(error);
              }
            });
          });
        }
      }, {
        key: "handleAjaxSuccess",
        value: function handleAjaxSuccess(params, requestData) {
          var requestUrl = requestData?.url;
          var responseData = requestData?.data;
          var regex = /\/bitrix\/components\/bitrix\/crm\.activity\.editor\/ajax\.php\?action=save_email&context=deal-\d+/;
          if (requestUrl && regex.test(requestUrl) && responseData && !responseData.ERROR) {
            var selectedDealsValues = [];
            var _iterator = _createForOfIteratorHelper(responseData),
              _step;
            try {
              for (_iterator.s(); !(_step = _iterator.n()).done;) {
                var _step$value = babelHelpers.slicedToArray(_step.value, 2),
                  key = _step$value[0],
                  value = _step$value[1];
                if (key.startsWith('selectedDeals[')) {
                  selectedDealsValues.push(value);
                }
              }
            } catch (err) {
              _iterator.e(err);
            } finally {
              _iterator.f();
            }
            if (selectedDealsValues.length > 0) {
              this.closeDealsAndAddComment(selectedDealsValues).then(function (response) {
                if (response.length > 0) {
                  console.log(response);
                }
              })["catch"](function (error) {
                console.error('Failed to get deals:', error);
              });
            }
          }
        }
      }, {
        key: "handleSliderLoad",
        value: function handleSliderLoad(params) {
          var _params$getSlider;
          var url = (_params$getSlider = params.getSlider()) === null || _params$getSlider === void 0 ? void 0 : _params$getSlider.getUrl();
          if (this.isMailFormPage(url)) {
            this.handleMailFormPage(params);
          }
        }
      }, {
        key: "isMailFormPage",
        value: function isMailFormPage(url) {
          var typeId = BX.MailActivityType;
          var regex = new RegExp("/bitrix/components/bitrix/crm\\.activity\\.planner/slider\\.php.*TYPE_ID=".concat(typeId), 'i');
          return regex.test(url);
        }
      }, {
        key: "handleMailFormPage",
        value: function handleMailFormPage(params) {
          var _this = this;
          this.frameDocument = params.getSlider().getFrameWindow().document;
          var mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');
          if (mainMailFormFieldValueWrapper) {
            this.currentDealId = this.getCurrentDealId();
            if (!this.currentDealId) {
              this.currentDealId = this.extractCurrentDealIdFromUrl(params);
            }
            this.getDealCreatedDate(this.currentDealId).then(function (dealCreatedDate) {
              _this.dealCreatedDate = dealCreatedDate;
            })["catch"](function (error) {
              console.error('Failed to get deal created time:', error);
            });
            var slider = top.BX.SidePanel.Instance.getSliderByWindow(window);
            if (slider) {
              this.getDealAccountValue().then(function (dealAccountValue) {
                if (dealAccountValue) {
                  _this.loadDeals(_this.getDealsByPersonalAccount.bind(_this, dealAccountValue));
                } else {
                  _this.getDealAccountValueFromServer().then(function (alternativeDealAccountValue) {
                    _this.loadDeals(_this.getDealsByPersonalAccount.bind(_this, alternativeDealAccountValue));
                  })["catch"](function (error) {
                    console.error('Failed to get deal account value:', error);
                  });
                }
              })["catch"](function (error) {
                console.error('Failed to get deal account value:', error);
              });
            }
          }
        }
      }, {
        key: "getDealAccountValueFromServer",
        value: function getDealAccountValueFromServer() {
          var _this2 = this;
          return new Promise(function (resolve, reject) {
            var data = {
              data: {
                dealId: _this2.currentDealId
              },
              sessid: BX.bitrix_sessid()
            };
            BX.ajax({
              url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealAccountValue",
              method: "POST",
              data: data,
              dataType: 'json',
              onsuccess: function onsuccess(response) {
                resolve(response);
              },
              onfailure: function onfailure(error) {
                reject(error);
              }
            });
          });
        }
      }, {
        key: "loadDeals",
        value: function loadDeals(dealsLoader) {
          var _this3 = this;
          if (BX.type.isNotEmptyObject(this.deals)) {
            this.createDealSelectElements(this.frameDocument);
          } else {
            dealsLoader().then(function (deals) {
              _this3.deals = deals;
              _this3.createDealSelectElements(_this3.frameDocument);
            })["catch"](function (error) {
              console.error('Failed to get deals:', error);
            });
          }
        }
      }, {
        key: "getDealAccountValue",
        value: function getDealAccountValue() {
          return new Promise(function (resolve, reject) {
            var _BX$Crm, _BX$Crm$EntityEditor, _BX$Crm$EntityEditor$, _BX$Crm$EntityEditor$2;
            var dealAccountData = (_BX$Crm = BX.Crm) === null || _BX$Crm === void 0 ? void 0 : (_BX$Crm$EntityEditor = _BX$Crm.EntityEditor) === null || _BX$Crm$EntityEditor === void 0 ? void 0 : (_BX$Crm$EntityEditor$ = _BX$Crm$EntityEditor.getDefault()) === null || _BX$Crm$EntityEditor$ === void 0 ? void 0 : (_BX$Crm$EntityEditor$2 = _BX$Crm$EntityEditor$.getControlById("UF_CRM_1614588720886")) === null || _BX$Crm$EntityEditor$2 === void 0 ? void 0 : _BX$Crm$EntityEditor$2.getValue();
            if (Array.isArray(dealAccountData) || babelHelpers["typeof"](dealAccountData) === 'object' && 'VALUE' in dealAccountData) {
              resolve(dealAccountData.VALUE);
            } else {
              resolve('');
            }
          });
        }
      }, {
        key: "getCurrentDealId",
        value: function getCurrentDealId() {
          var _BX$Crm2, _BX$Crm2$EntityEditor, _BX$Crm2$EntityEditor2;
          return (_BX$Crm2 = BX.Crm) === null || _BX$Crm2 === void 0 ? void 0 : (_BX$Crm2$EntityEditor = _BX$Crm2.EntityEditor) === null || _BX$Crm2$EntityEditor === void 0 ? void 0 : (_BX$Crm2$EntityEditor2 = _BX$Crm2$EntityEditor.getDefault()) === null || _BX$Crm2$EntityEditor2 === void 0 ? void 0 : _BX$Crm2$EntityEditor2.getEntityId();
        }
      }, {
        key: "extractCurrentDealIdFromUrl",
        value: function extractCurrentDealIdFromUrl(params) {
          var _params$getSlider2;
          var url = (_params$getSlider2 = params.getSlider()) === null || _params$getSlider2 === void 0 ? void 0 : _params$getSlider2.getUrl();
          var match = url.match(/(?:&|\/)OWNER_ID=(\d+)/);
          return match ? match[1] : null;
        }
      }, {
        key: "removeAllSelectedDealsInputs",
        value: function removeAllSelectedDealsInputs() {
          var selectedDealsInputs = this.getSelectedDealsInput();
          selectedDealsInputs.forEach(function (input) {
            input.remove();
          });
        }
      }, {
        key: "createDealSelectElements",
        value: function createDealSelectElements(frameDocument) {
          var _this4 = this;
          var tileSelectCustom = frameDocument.querySelector('.ui-tile-selector-select-custom');
          if (!tileSelectCustom) {
            var container = document.createElement('span');
            container.classList.add('ui-tile-selector-select-container');
            var _tileSelectCustom = document.createElement('span');
            _tileSelectCustom.classList.add('ui-tile-selector-select', 'ui-tile-selector-select-custom');
            _tileSelectCustom.textContent = '+ Добавить обращение';
            container.appendChild(_tileSelectCustom);
            frameDocument.querySelector('.main-mail-form-field-value-wrapper').appendChild(container);
            var style = frameDocument.createElement('style');
            style.textContent = "\n                .ui-tile-selector-select.ui-tile-selector-select-custom {\n                    color: red;\n                    margin: 0;\n                }\n                .ui-tile-selector-select.ui-tile-selector-select-custom:before {\n                    display: none;\n                }\n                \n                .ui-tile-selector-select:hover {\n                    border-bottom-color: red;\n                }\n            ";
            frameDocument.head.appendChild(style);
          }
          tileSelectCustom = frameDocument.querySelector('.ui-tile-selector-select-custom');
          if (tileSelectCustom) {
            var _this$linkDealDialog$, _this$linkDealDialog$2, _this$linkDealDialog$3;
            var dialogHeader = '<div class="close-header"><div id="close-button"><span class="close-button">&times;</span></div></div>';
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
              tabs: [{
                id: 'deal',
                title: 'Обращения',
                itemOrder: {
                  'id': 'desc'
                }
              }],
              events: {
                'Item:onSelect': this.handleItemSelect.bind(this),
                'Item:onDeselect': this.handleItemDeselect.bind(this)
              }
            });
            tileSelectCustom.addEventListener('click', function () {
              _this4.linkDealDialog.show();
            });
            (_this$linkDealDialog$ = this.linkDealDialog.getHeader()) === null || _this$linkDealDialog$ === void 0 ? void 0 : (_this$linkDealDialog$2 = _this$linkDealDialog$.getContainer()) === null || _this$linkDealDialog$2 === void 0 ? void 0 : (_this$linkDealDialog$3 = _this$linkDealDialog$2.querySelector('#close-button')) === null || _this$linkDealDialog$3 === void 0 ? void 0 : _this$linkDealDialog$3.addEventListener('click', function () {
              _this4.linkDealDialog.hide();
            });
            this.removeAllSelectedDealsInputs();
          }
        }
      }, {
        key: "handleItemSelect",
        value: function handleItemSelect(event) {
          var selectedItem = event.getData().item;
          var selectedItemId = selectedItem.getId();
          var selectedItemData = "\u2116".concat(selectedItemId, " \u043E\u0442 ").concat(selectedItem.getSupertitle());
          var mainMailFormFieldValue = this.frameDocument.querySelector('.main-mail-form-field-value');
          var mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');
          if (mainMailFormFieldValue && mainMailFormFieldValueWrapper) {
            var mainMailFormFieldValueItem = document.createElement('div');
            mainMailFormFieldValueItem.setAttribute('id', 'deal-' + selectedItemId);
            mainMailFormFieldValueItem.classList.add('main-mail-form-value-item');
            mainMailFormFieldValueItem.textContent = selectedItemData;
            mainMailFormFieldValue.insertAdjacentElement('afterend', mainMailFormFieldValueItem);
          }
          this.updateSelectedDeals(selectedItemId, true);
        }
      }, {
        key: "handleItemDeselect",
        value: function handleItemDeselect(event) {
          var deselectedItem = event.getData().item;
          var deselectedItemId = deselectedItem.getId();
          var mainMailFormFieldValue = this.frameDocument.querySelector('.main-mail-form-field-value');
          var mainMailFormFieldValueWrapper = this.frameDocument.querySelector('.main-mail-form-field-value-wrapper');
          if (mainMailFormFieldValue && mainMailFormFieldValueWrapper) {
            var _mainMailFormFieldVal;
            (_mainMailFormFieldVal = mainMailFormFieldValueWrapper.querySelector('#deal-' + deselectedItemId)) === null || _mainMailFormFieldVal === void 0 ? void 0 : _mainMailFormFieldVal.remove();
          }
          this.updateSelectedDeals(deselectedItemId, false);
        }
      }, {
        key: "getDealsByPersonalAccount",
        value: function getDealsByPersonalAccount(accountValue) {
          var _this5 = this;
          return new Promise(function (resolve, reject) {
            var data = {
              data: {
                accountNumber: accountValue,
                currentDealId: _this5.currentDealId
              },
              sessid: BX.bitrix_sessid()
            };
            BX.ajax({
              url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.getDealsForSelectorByAccountNumber",
              method: "POST",
              data: data,
              dataType: 'json',
              onsuccess: function onsuccess(response) {
                resolve(response || []);
              },
              onfailure: function onfailure(error) {
                reject(error);
              }
            });
          });
        }
      }, {
        key: "closeDealsAndAddComment",
        value: function closeDealsAndAddComment(selectedDealIds) {
          var _this6 = this;
          return new Promise(function (resolve, reject) {
            var data = {
              data: {
                dealIds: selectedDealIds,
                currentDealId: _this6.currentDealId
              },
              sessid: BX.bitrix_sessid()
            };
            BX.ajax({
              url: "/local/services/ajax.php?action=Lib.Crm.Deal.DealController.closeDealsAndAddComment",
              data: data,
              method: 'POST',
              dataType: 'json',
              onsuccess: function onsuccess(response) {
                resolve(response);
              },
              onfailure: function onfailure(error) {
                reject(error);
              }
            });
          });
        }
      }, {
        key: "getSelectedDealsInput",
        value: function getSelectedDealsInput() {
          return this.frameDocument.querySelectorAll('input[name="selectedDeals[]"]');
        }
      }, {
        key: "updateSelectedDeals",
        value: function updateSelectedDeals(itemId, isSelected) {
          var form = this.frameDocument.getElementById('crm_act_email_create_form');
          if (!form) return;
          if (isSelected) {
            var input = this.frameDocument.createElement('input');
            input.type = 'hidden';
            input.name = 'selectedDeals[]';
            input.value = itemId;
            form.appendChild(input);
          } else {
            var inputToRemove = form.querySelector('input[name="selectedDeals[]"][value="' + itemId + '"]');
            if (inputToRemove) {
              form.removeChild(inputToRemove);
            }
          }
        }
      }, {
        key: "dealCreatedDate",
        get: function get() {
          return this._dealCreatedDate;
        },
        set: function set(value) {
          this._dealCreatedDate = value;
        }
      }, {
        key: "currentDealId",
        get: function get() {
          return this._currentDealId;
        },
        set: function set(value) {
          this._currentDealId = value;
        }
      }, {
        key: "frameDocument",
        get: function get() {
          return this._frameDocument;
        },
        set: function set(value) {
          this._frameDocument = value;
        }
      }]);
      return ExtendedMailForm;
    }();
    new ExtendedMailForm();

    exports.ExtendedMailForm = ExtendedMailForm;

}((this.BX.Bit = this.BX.Bit || {})));
