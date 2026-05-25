/* eslint-disable */
this.BX = this.BX || {};
(function (exports) {
    'use strict';

    var Dealredactrestriction = /*#__PURE__*/function () {
      function Dealredactrestriction() {
        var options = arguments.length > 0 && arguments[0] !== undefined ? arguments[0] : {
          name: 'Dealredactrestriction'
        };
        babelHelpers.classCallCheck(this, Dealredactrestriction);
        this.name = options.name;
        this.removeEditingBlock();
        this.bindEvents();
      }
      babelHelpers.createClass(Dealredactrestriction, [{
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
        }
      }]);
      return Dealredactrestriction;
    }();
    BX.ready(function () {
      return new Dealredactrestriction();
    });

    exports.Dealredactrestriction = Dealredactrestriction;

}((this.BX.Bit = this.BX.Bit || {})));
