let UploadCsv = BX.namespace('UploadCsv');

UploadCsv.main = function () { 
    if (window.location.href.indexOf('/crm/type/159/list/category/') < 0) {
        return;
    }
    BX.addCustomEvent('BX.Main.Filter:blur', function (eventObject, eventName, eventParams, secureParams) {
		if (document.querySelector('a.uploadcsv')) {
			UploadCsv.removeButton();
		}	
        
       // if (itemsToolbar.lastElementChild.querySelector('.menu-popup-item-text').textContent !== 'Загрузить задания') {
            //let cloneLastElementMenu = itemsToolbar.lastElementChild.cloneNode(true);
			let toolBarMenuList = document.querySelector('#popup-window-content-crm-toolbar-settings-menu');
            let cloneLastElementMenu = document.createElement('a');
            cloneLastElementMenu.classList.add('menu-popup-item', 'menu-popup-no-icon', 'uploadcsv');
            cloneLastElementMenu.setAttribute('title', 'Загрузить задания');
            cloneLastElementMenu.setAttribute('href', '/crm/type/import/?category_id=4');
            let childIconCloneLastElementMenu = document.createElement('span');
            childIconCloneLastElementMenu.classList.add('menu-popup-item-icon');
            cloneLastElementMenu.appendChild(childIconCloneLastElementMenu);
            let childTextCloneLastElementMenu = document.createElement('span');
            childTextCloneLastElementMenu.classList.add('menu-popup-item-text');			
            childTextCloneLastElementMenu.innerHTML = 'Загрузить задания';
            childTextCloneLastElementMenu.setAttribute('onclick', 'BX.SidePanel.Instance.open("/crm/type/import/?category_id=4")');
            cloneLastElementMenu.appendChild(childTextCloneLastElementMenu);
            toolBarMenuList.querySelector('.menu-popup-items').appendChild(cloneLastElementMenu);
      //  }
    });
};
UploadCsv.removeButton = function() {
	let toolBarMenuList = document.querySelector('#popup-window-content-crm-toolbar-settings-menu');		
    let itemsToolbar = toolBarMenuList.querySelector('.menu-popup-items');		
    let nameNewElement = 'Загрузить задания';
	setTimeout(function(greeting) {
		if (itemsToolbar.querySelector('a.uploadcsv')) {
			itemsToolbar.querySelector('a.uploadcsv').remove();
		}
	}, 50);
	
};

BX.ready( function () { BX.UploadCsv.main(); });