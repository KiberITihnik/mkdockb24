/* eslint-disable */
this.BX = this.BX || {};
(function (exports) {
    'use strict';

    var ProhibitionOfModification = /*#__PURE__*/function () {
      function ProhibitionOfModification() {
        babelHelpers.classCallCheck(this, ProhibitionOfModification);
        this.removeEditingBlock();
        this.bindEvents();
      }
      babelHelpers.createClass(ProhibitionOfModification, [{
        key: "bindEvents",
        value: function bindEvents() {
          BX.addCustomEvent('BX.Crm.EntityEditor:onInit', BX.delegate(function (event) {
            this.makeFieldsNotEditable(event);
          }, this));
        }
      }, {
        key: "removeEditingBlock",
        value: function removeEditingBlock() {
          var block = document.querySelector('span.ui-entity-editor-header-edit-lnk');
          BX.remove(block);
        }
      }, {
        key: "makeFieldsNotEditable",
        value: function makeFieldsNotEditable(event) {
          var scheme = event.getScheme();
          var elementsObjectScheme = scheme.getElements();
          var elementsObject = elementsObjectScheme[0].getElements();
          elementsObject.forEach(function (item) {
            item._elements.forEach(function (elem) {
              elem._isEditable = false;
            });
          });
          BX.remove(document.querySelector('span.ui-entity-editor-block-title-actions'));
          setTimeout(function () {
            document.querySelectorAll('.crm-widget-employee-change').forEach(function (btn) {
              BX.remove(btn);
            });
          }, 2000);
        }
      }]);
      return ProhibitionOfModification;
    }();
    BX.ready(function () {
      return new ProhibitionOfModification();
    });

    exports.ProhibitionOfModification = ProhibitionOfModification;

}((this.BX.Chelbit = this.BX.Chelbit || {})));
