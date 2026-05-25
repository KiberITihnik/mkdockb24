import './prohibitionOfModification.css'

export class ProhibitionOfModification {
	constructor() {
		this.removeEditingBlock()
		this.bindEvents()
	}

	bindEvents() {
		BX.addCustomEvent('BX.Crm.EntityEditor:onInit',
			BX.delegate(function (event) {
				this.makeFieldsNotEditable(event);
			}, this));
	}

	removeEditingBlock() {
		const block = document.querySelector('span.ui-entity-editor-header-edit-lnk');
		BX.remove(block)
	}

	makeFieldsNotEditable(event) {
		let scheme = event.getScheme();
		let elementsObjectScheme = scheme.getElements();
		let elementsObject = elementsObjectScheme[0].getElements();
		elementsObject.forEach(item => {
			item._elements.forEach(elem => {
				elem._isEditable = false;
			});
		});
		BX.remove(document.querySelector('span.ui-entity-editor-block-title-actions'));
		setTimeout(() => {
			document.querySelectorAll('.crm-widget-employee-change').forEach(btn => {
				BX.remove(btn);
			});
		}, 2000);

	}
}

BX.ready(() => new ProhibitionOfModification());
