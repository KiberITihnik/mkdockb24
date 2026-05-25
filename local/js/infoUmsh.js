const infoIcon = '<svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="14px" y="14px" viewBox="0 0 512 512" style="width:14px; height: 14px;enable-background:new 0 0 512 512;" xml:space="preserve"><g><g><path d="M256,0C114.497,0,0,114.507,0,256c0,141.503,114.507,256,256,256c141.503,0,256-114.507,256-256 C512,114.497,397.492,0,256,0z M256,472c-119.393,0-216-96.615-216-216c0-119.393,96.615-216,216-216 c119.393,0,216,96.615,216,216C472,375.393,375.384,472,256,472z"/></g></g><g><g><path d="M256,214.33c-11.046,0-20,8.954-20,20v128.793c0,11.046,8.954,20,20,20s20-8.955,20-20.001V234.33 C276,223.284,267.046,214.33,256,214.33z"/></g></g><g><g><circle cx="256" cy="162.84" r="27"/></g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g><g></g></svg>';
const urlUmsh = window.location.href.split('/crm/deal/details')[1];
const urlUmshSmart = window.location.href.split('/details')[1];

if (urlUmsh === '/0/?category_id=2' || urlUmsh === '/0/?category_id=2&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER'
    || decodeURIComponent(urlUmshSmart) === '/0/?categoryId=26&st[tool]=crm&st[c_section]=dynamic_section&st[c_sub_section]=kanban&st[c_element]=create_button&st[p1]=crmMode_simple&st[category]=entity_operations&st[event]=entity_add_open&st[type]=dynamic&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER') {
    BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
        setTimeout(() => {
            BX.ajax.get(
                '/local/tools/infoUmsh.php',
                data,
                function (data) {
                    data = JSON.parse(data);
                    let infoTitles = data.TITLES;
                    initInfo(infoTitles);
                }
            )
        }, 2000);
    });
}

function initInfo(infoTitles) {
    const fields = document.querySelectorAll('[data-cid*="UF_CRM_"] > div.ui-entity-editor-content-block');
    const fieldsContainers = document.querySelectorAll('[data-cid*="UF_CRM_"]');

    const visibleFieldsContainers = Array.from(fieldsContainers).filter(container => container.style.display !== 'none');

    visibleFieldsContainers.forEach((container, index) => {
        const cid = container.dataset.cid;

        if (cid && infoTitles[cid]) {
            const popupText = '<div class="popup-text">' + infoTitles[cid] + '</div>';
            const infoContainer = BX.create('div', {
                attrs: {
                    className: "information",
                    style: "position: absolute; left: 101%; top: -20%;"
                },
                dataset: {
                    uf: cid
                },
                html: '<span style="font-size: 1.5em; cursor: pointer; color: #2fc6f8; font-weight: bold" class="show-section-content">' + infoIcon + '</span>' + popupText
            });

            if (!document.querySelector('[data-uf="' + cid + '"]')) {
                const field = fields[index];
                field.appendChild(infoContainer);
                //field.style = "display:flex;justify-content: space-between;";
            }
        }
    });
}