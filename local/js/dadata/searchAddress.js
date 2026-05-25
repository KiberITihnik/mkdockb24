const searchAddress = BX.namespace('searchAddress');

(function (ns, BX, $) {
    'use strict';

    if (!BX || !$) {
        // Bitrix/jQuery environment is required.
        return;
    }

    if (typeof ns.main !== 'undefined') {
        return;
    }

    const EVENT_NS = '.searchAddress';
    const REQUIRED_GROUP_THEME_VALUE = '3520774';
    const ALLOWED_CITIES = new Set(['Челябинск', 'Копейск', 'Златоуст', 'Троицк', 'Миасс', 'Пласт', 'Чебаркуль', 'Южноуральск', 'Долгодеревенское']);
    const REQUIRED_REGION = 'Челябинская';

    const PASSTHROUGH_STREETS = new Set([
        'Шершневские Каменные Карьеры',
        'Уфимские Каменные Карьеры',
        'Мелькомбинат 2 участок 1',
        'Мелькомбинат 2 участок 2',
        'Мелькомбинат 2 участок 3',
        'Мелькомбинат 2 участок 4',
        'Керамзавода',
        'Нефтебаза',
        'Теплично-парниковое хозяйство',
        'Челябэнерго',
        'Мясокомбинат',
        'Аэропорт-2',
        'Лесхоз',
        'Водрем 40',
        'Старосмолинские Каменные Карьеры',
        'ОПМС-42',
        'Развязка',
        'Стройгородок-2',
        'Чуриловские Песочные Карьеры'
    ]);

    const STREET_MAP = {
        'Калинина': 'Калинина СпецГидроСервис',
        'Кирова': 'Кирова СпецГидроСервис',
        'Адлерская': 'Адлерская Профтехком',
        'Береговая': 'Береговая СпецГидроСервис',
        'Веселая': 'Веселая Профтехком',
        'Восьмого Марта': 'Восьмого Марта СпецГидроСервис',
        'Гагарина': 'Гагарина Профтехком',
        'Железнодорожная': 'Железнодорожная Профтехком',
        'Загородная': 'Загородная Профтехком',
        'Клубная': 'Клубная Профтехком',
        'Коммуны': 'Коммуны Профтехком',
        'Комсомольская': 'Комсомольская Профтехком',
        'Лермонтова': 'Лермонтова Профтехком',
        'Лесная': 'Лесная Профтехком',
        'Аптечный': 'Аптечный Профтехком',
        'Первого Мая': 'Первого Мая СпецГидроСервис',
        'Пионерская': 'Пионерская СпецГидроСервис',
        'Светлая': 'Светлая Профтехком',
        'Северная': 'Северная СпецГидроСервис',
        'Тракторозаводский': 'Ленина Профтехком',
        'Центральный': 'Ленина СпецГидроСервис',
        'Калининский-Победы': 'Победы СпецГидроСервис',
        'Курчатовский-Победы': 'Победы СпецГидроСервис',
        'Тракторозаводский-Победы': 'Победы Профтехком',
        'Западный': 'Победы СпецГидроСервис',
        'Пригородный': 'Победы СпецГидроСервис'
    };

    ns.main = function (options) {
        const config = options || {};

        this.ajaxURL = '/local/lib/services/wm.servicesettings/ajax/requestPoveritel.php';
        this.requestToken = 'd1717bc266b80d13f70c91a951b11eb72d98e9b1c7a149126afd0783e6e30004';
        this.suggestionsToken = '1bd003bada3455a55090f69d97d0284bdebeac5e';

        this.groupThemeFieldName = config.groupThemeFieldName || 'UF_CRM_GROUP_THEME';
        this.verifierFieldName = config.verifierFieldName || 'UF_CRM_DEAL_VERIFIER';
        this.addressFieldName = config.addressFieldName || 'UF_CRM_1614588736293';
        this.meteringDevicesNumberFieldName = config.meteringDevicesNumberFieldName || 'UF_NUMBER_OF_METERING_DEVICES';

        this.addressField = null;
        this.meteringDevicesNumberField = null;
        this.verifierField = null;
        this.groupThemeField = null;
        this.currentRequest = null;
        this.layoutHandlerAttached = false;
        this.stylesInjected = false;
    };

    ns.main.prototype = {
        initialize: function (addressField, meteringDevicesNumberField, verifierField) {
            this.injectStyles();
            this.attachLayoutHandler();

            this.setAddressField(addressField || this.findField('input', this.addressFieldName));
            this.setMeteringDevicesNumberField(meteringDevicesNumberField || this.findField('input', this.meteringDevicesNumberFieldName));
            this.setVerifierField(verifierField || this.findField('input', this.verifierFieldName));
            this.setGroupThemeField(this.findField('select', this.groupThemeFieldName));
        },

        attachLayoutHandler: function () {
            if (this.layoutHandlerAttached) {
                return;
            }

            BX.addCustomEvent('BX.UI.EntityEditorField:onLayout', BX.delegate(this.handleFieldLayout, this));
            this.layoutHandlerAttached = true;
        },

        handleFieldLayout: function (editorField) {
            if (!editorField || !editorField._id) {
                return;
            }

            switch (editorField._id) {
                case this.addressFieldName:
                    this.setAddressField(this.findField('input', this.addressFieldName));
                    break;
                case this.meteringDevicesNumberFieldName:
                    this.setMeteringDevicesNumberField(this.findField('input', this.meteringDevicesNumberFieldName));
                    break;
                case this.verifierFieldName:
                    this.setVerifierField(this.findField('input', this.verifierFieldName));
                    break;
                case this.groupThemeFieldName:
                    this.setGroupThemeField(this.findField('select', this.groupThemeFieldName));
                    break;
                default:
                    break;
            }
        },

        findField: function (tagName, fieldName) {
            return $(tagName + '[name="' + fieldName + '"]');
        },

        setAddressField: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            this.addressField = $field;
            this.bindRequiredValidation(this.addressField);
            this.initAddressSuggestions();
        },

        setMeteringDevicesNumberField: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            this.meteringDevicesNumberField = $field;
            this.meteringDevicesNumberField.attr({
                maxlength: 1,
                inputmode: 'numeric',
                autocomplete: 'off'
            });

            this.bindRequiredValidation(this.meteringDevicesNumberField);
            this.bindSingleDigitRestriction(this.meteringDevicesNumberField);
        },

        setVerifierField: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            this.verifierField = $field;
        },

        setGroupThemeField: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            this.groupThemeField = $field;
            this.groupThemeField.off(EVENT_NS);
            this.groupThemeField.on('change' + EVENT_NS, BX.delegate(this.handleGroupThemeChange, this));
            this.handleGroupThemeChange();
        },

        bindRequiredValidation: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            $field.off(EVENT_NS);
            $field.on('input' + EVENT_NS + ' change' + EVENT_NS, () => {
                this.updateFieldState($field);
            });
        },

        bindSingleDigitRestriction: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            $field.off('input' + EVENT_NS + '.digit paste' + EVENT_NS + '.digit');
            $field.on('input' + EVENT_NS + '.digit paste' + EVENT_NS + '.digit', (event) => {
                this.allowOnlySingleDigit(event);
                this.updateFieldState($field);
            });
        },

        allowOnlySingleDigit: function (event) {
            const input = event.target;
            if (!input) {
                return;
            }

            if (event.type === 'paste') {
                event.preventDefault();

                const clipboard = event.originalEvent && event.originalEvent.clipboardData
                    ? event.originalEvent.clipboardData.getData('text')
                    : '';

                input.value = String(clipboard).replace(/[^0-6]/g, '').slice(0, 1);
                return;
            }

            input.value = String(input.value).replace(/[^0-6]/g, '').slice(0, 1);
        },

        handleGroupThemeChange: function () {
            if (!this.isRequiredGroupThemeSelected()) {
                return;
            }

            this.markFieldRequired(this.addressField);
            this.markFieldRequired(this.meteringDevicesNumberField);
        },

        isRequiredGroupThemeSelected: function () {
            return !!(this.groupThemeField && this.groupThemeField.length && this.groupThemeField.val() === REQUIRED_GROUP_THEME_VALUE);
        },

        markFieldRequired: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            this.updateFieldState($field);
        },

        updateFieldState: function ($field) {
            if (!$field || !$field.length) {
                return;
            }

            const hasValue = $.trim($field.val()) !== '';
            $field.toggleClass('search-address-field-valid', hasValue);
            $field.toggleClass('search-address-field-invalid', !hasValue);
        },

        initAddressSuggestions: function () {
            if (!this.addressField || !this.addressField.length) {
                return;
            }

            if (this.addressField.data('searchAddressSuggestionsInitialized')) {
                return;
            }

            if (typeof this.addressField.suggestions !== 'function') {
                console.warn('searchAddress: jQuery suggestions plugin is not available.');
                return;
            }

            if (!this.suggestionsToken) {
                console.warn('searchAddress: suggestionsToken is missing. Pass it from backend config instead of hardcoding in JS.');
                return;
            }

            this.addressField.suggestions({
                token: this.suggestionsToken,
                type: 'ADDRESS',
                constraints: {
                    locations: {
                        region: REQUIRED_REGION
                    }
                },
                onSelect: BX.delegate(this.handleAddressSelect, this)
            });

            this.addressField.data('searchAddressSuggestionsInitialized', true);
        },

        handleAddressSelect: function (suggestion) {
            const suggestionData = suggestion && suggestion.data ? suggestion.data : null;
            if (!suggestionData) {
                return;
            }

            this.updateFieldState(this.addressField);
            if(suggestionData.settlement === 'Долгодеревенское'){
                suggestionData.city = suggestionData.settlement;
            }
            if (!ALLOWED_CITIES.has(suggestionData.city)) {
                return;
            }

            const resolvedStreet = this.resolveStreet(suggestionData);

            const params = {
                sity: suggestionData.city,
                street: resolvedStreet,
                oblast: suggestionData.region,
                village: suggestionData.settlement_with_type,
                derevnya: suggestionData.settlement_with_type,
                district: suggestionData.city_district,
                url: this.ajaxURL,
                tkn: this.requestToken,
                alladres: suggestion.value,
                datapost: 'Y'
            };

            this.sendRequest(params, suggestion);
        },

        resolveStreet: function (data) {
            const rawStreet = data.street || '';
            const settlement = data.settlement || '';
            const district = data.city_district || '';

            if (settlement) {
                const settlementMapped = this.streetCorrect(settlement);
                if (settlementMapped !== null) {
                    return settlementMapped;
                }
            }

            if (district === 'Тракторозаводский' && rawStreet === 'Ленина') {
                return this.streetCorrect('Тракторозаводский') || rawStreet;
            }

            if (district === 'Центральный' && rawStreet === 'Ленина') {
                return this.streetCorrect('Центральный') || rawStreet;
            }

            if (district === 'Калининский' && rawStreet === 'Победы') {
                return this.streetCorrect('Калининский-Победы') || rawStreet;
            }

            if (district === 'Курчатовский' && rawStreet === 'Победы') {
                return this.streetCorrect('Курчатовский-Победы') || rawStreet;
            }

            if (district === 'Тракторозаводский' && rawStreet === 'Победы') {
                return this.streetCorrect('Тракторозаводский-Победы') || rawStreet;
            }

            return this.streetCorrect(rawStreet) || rawStreet;
        },

        streetCorrect: function (street) {
            if (!street) {
                return null;
            }

            if (PASSTHROUGH_STREETS.has(street)) {
                return street;
            }

            return Object.prototype.hasOwnProperty.call(STREET_MAP, street)
                ? STREET_MAP[street]
                : null;
        },

        sendRequest: function (params, suggestion) {
            if (!this.ajaxURL) {
                console.warn('searchAddress: ajaxURL is not configured.');
                return;
            }

            if (this.currentRequest && typeof this.currentRequest.abort === 'function') {
                this.currentRequest.abort();
            }

            this.currentRequest = $.ajax({
                type: 'POST',
                url: this.ajaxURL,
                data: $.extend({}, params, { sugg: suggestion }),
                dataType: 'json',
                timeout: 15000
            })
                .done((response) => {
                    this.applyVerifierResponse(response);
                })
                .fail((jqXHR, textStatus) => {
                    if (textStatus === 'abort') {
                        return;
                    }

                    const fallbackResponse = this.tryParseJson(jqXHR && jqXHR.responseText);
                    if (fallbackResponse !== null) {
                        this.applyVerifierResponse(fallbackResponse);
                        return;
                    }

                    console.error('searchAddress: verifier request failed.', textStatus, jqXHR);
                    this.clearVerifierField();
                })
                .always(() => {
                    this.currentRequest = null;
                });
        },

        applyVerifierResponse: function (response) {
            const normalizedResponse = this.normalizeResponse(response);

            if (normalizedResponse === 'N') {
                this.clearVerifierField();
                return;
            }

            const organisationName = normalizedResponse
            && normalizedResponse.ORGANISATION
            && normalizedResponse.ORGANISATION.NAME
                ? normalizedResponse.ORGANISATION.NAME
                : '';

            if (!organisationName) {
                this.clearVerifierField();
                return;
            }

            if (this.verifierField && this.verifierField.length) {
                this.verifierField.val(organisationName).trigger('change');
            }
        },

        normalizeResponse: function (response) {
            if (typeof response === 'string') {
                return this.tryParseJson(response);
            }

            return response;
        },

        tryParseJson: function (value) {
            if (!value) {
                return null;
            }

            try {
                return JSON.parse(value);
            } catch (error) {
                return null;
            }
        },

        clearVerifierField: function () {
            if (this.verifierField && this.verifierField.length) {
                this.verifierField.val('').trigger('change');
            }
        },

        injectStyles: function () {
            if (this.stylesInjected || document.getElementById('search-address-inline-styles')) {
                this.stylesInjected = true;
                return;
            }

            const styleNode = document.createElement('style');
            styleNode.id = 'search-address-inline-styles';
            styleNode.textContent = [
                '.search-address-field-valid{border:1px solid green !important;}',
                '.search-address-field-invalid{border:1px solid red !important;}'
            ].join('');

            document.head.appendChild(styleNode);
            this.stylesInjected = true;
        }
    };

    ns.main.create = function (addressField, meteringDevicesNumberField, verifierField, options) {
        const instance = new ns.main(options);
        instance.initialize(addressField, meteringDevicesNumberField, verifierField);
        return instance;
    };

    BX.ready(function () {
        ns.main.create();
    });
})(searchAddress, BX, window.jQuery || window.$);