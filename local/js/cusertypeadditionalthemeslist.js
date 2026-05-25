var AdditionalThemesList = BX.namespace('AdditionalThemesList');

AdditionalThemesList.ajaxUrl         = '/local/lib/usertypes/cusertypeadditionalthemeslist/ajax.php';
AdditionalThemesList.userFieldName   = 'UF_DEAL_ADDITIONAL_THEMES_LIST';
AdditionalThemesList.themesSeparator = ';';

AdditionalThemesList.targetInput     = null;
AdditionalThemesList.dealModeView    = true;

AdditionalThemesList.main = function () {
    AdditionalThemesList.setCurrentDealMode();

    BX.addCustomEvent('OnIframeBeforeGetValue', function () { // deal Add
        if (!AdditionalThemesList.targetInput) AdditionalThemesList.setTargetInput(null);
    });
    BX.addCustomEvent('onAjaxSuccessFinish', function (eventObject) { // deal Update
        AdditionalThemesList.setTargetInput(eventObject);
    });
}

AdditionalThemesList.setCurrentDealMode = function () {
    const location = document.location.href;
    if (location.includes('crm/deal/details/0/')) {
        AdditionalThemesList.dealModeView = false;
    }
}

AdditionalThemesList.setTargetInput = function (eventObject) {
    if (eventObject) {
        if (AdditionalThemesList.dealModeView) {
            const isNotOurCase = (!eventObject.data || typeof (eventObject.data) !== 'string');
            if (isNotOurCase) return;

            const isGetFieldValue = (eventObject.data.includes('FIELDS[0][FIELD]=' + AdditionalThemesList.userFieldName));
            const isAjaxAction = (eventObject.data.includes('action='));

            if (!isGetFieldValue || isAjaxAction) return;
        }

        AdditionalThemesList.targetInput = AdditionalThemesList.getTargetInput();
        if (!AdditionalThemesList.targetInput) return;

        AdditionalThemesList.targetInput.onclick = AdditionalThemesList.onInputClick;

        AdditionalThemesList.targetInput.setAttribute("readonly", "readonly");

        if (AdditionalThemesList.dealModeView) {
            AdditionalThemesList.targetInput.click();
        }
    }
}

AdditionalThemesList.getTargetInput = function () {
    const selector = 'input.fields.string[name="' + AdditionalThemesList.userFieldName + '"]';
    return document.querySelector(selector);
}

AdditionalThemesList.onInputClick = function () {
    AdditionalThemesList.getListValues();
}

AdditionalThemesList.getListValues = function () {
    BX.ajax.post(
        AdditionalThemesList.ajaxUrl,
        {
            action: 'getList',
            sessid: BX.bitrix_sessid(),
        },
        function (result) {
            const allThemes = Array.from(JSON.parse(result));
            const selectedThemes = AdditionalThemesList.getThemesFromInputValue(AdditionalThemesList.targetInput.value);

            AdditionalThemesList.showPopupSelect(allThemes, selectedThemes);
        }
    );
}

AdditionalThemesList.getThemesFromInputValue = function (value) {
    const res = [];
    const tmp = value.split(AdditionalThemesList.themesSeparator);

    tmp.forEach((themeName) => {
        if (themeName !== '') res.push(themeName);
    });

    return res;
}

AdditionalThemesList.showPopupSelect = function (allThemes, selectedThemes) {
    if (AdditionalThemesList.popupSelect) {
        AdditionalThemesList.popupSelect.close();
        AdditionalThemesList.popupSelect.destroy();
    }

    const hierarchicalData = AdditionalThemesList.buildTree(allThemes, selectedThemes);

    AdditionalThemesList.popupSelect = new BX.PopupWindow(
        'additionalthemeslist_popupselect',
        null,
        {
            width: 800,
            height: window.innerHeight - 40,
            closeByEsc: true,
            closeIcon: true,
            overlay: {
                opacity: 50,
                backgroundColor: '#000'
            },
            titleBar: 'Выберите перечень необходимых тем',

            content: AdditionalThemesList.createThemesList(),

            buttons: [
                new BX.PopupWindowButton({
                    text: 'ВЫБРАТЬ',
                    className: 'popup-window-button-accept',
                    events: {
                        click: AdditionalThemesList.writeResultToInput
                    }
                })
            ],
            events: {
                onPopupShow: function () {
                    document.body.style.overflow = 'hidden';
                    AdditionalThemesList.targetInput.setAttribute("disabled", "disable");

                    $('#themesTree').jstree({
                        'core': {
                            'data': hierarchicalData
                        },
                        'checkbox': {
                            'three_state': false,
                            'cascade': 'up',
                        },
                        'plugins': ['checkbox', 'wholerow', 'search']
                    }).on('loaded.jstree', function () {
                        $('#themesTree').find('.jstree-icon.jstree-themeicon').hide();
                    }).on('changed.jstree', function (e, data) {
                        if (data.selected) {
                            if (data.action === "deselect_node") {
                                const node = data.node;

                                const nodeText = node.text;
                                const parentNodeId = node.parent;
                                const parentLi = $('#themesTree li#' + parentNodeId);
                                const span = parentLi.find('.node-text-container');


                                if (span.length > 0 && span.text() === " (" + nodeText + ")") {
                                    span.text('');
                                }
                            }

                            data.selected.forEach(function (nodeId) {
                                const node = $('#themesTree').jstree(true).get_node(nodeId);

                                if (node.parent !== "#") {

                                    const parentNodeId = node.parent;
                                    const parentLi = $('#themesTree li#' + parentNodeId);
                                    const anchor = parentLi.find('a.jstree-anchor[aria-level="1"]');
                                    let newTextContainer = $('<span class="node-text-container"></span>');
                                    let nodeTexts = [];

                                    data.selected.forEach(function (selectedNodeId) {
                                        const selectedNode = $('#themesTree').jstree(true).get_node(selectedNodeId);
                                        if (selectedNode.parent === node.parent) {
                                            nodeTexts.push(selectedNode.text);
                                        }
                                    });

                                    const count = nodeTexts.length;
                                    const charsToKeep = Math.floor(50 / count);
                                    let newText = nodeTexts.map(text => text.slice(0, charsToKeep)).join("; ");
                                    newText = ' (' + newText + ')';
                                    newTextContainer.text(newText);

                                    parentLi.find('.node-text-container').remove();
                                    anchor.append(newTextContainer);
                                }
                            });
                        }
                    }).on('open_node.jstree', function (e, data) {
                        const liElement = $('#' + data.node.id);
                        const iconElement = liElement.find('i.jstree-icon.jstree-ocl').first();

                        iconElement.replaceWith('<i class="jstree-icon jstree-ocl">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 100 100">' +
                            '<line x1="25" y1="50" x2="75" y2="50" stroke="black" stroke-width="10"/>' +
                            '</svg>' +
                            '</i>');
                    }).on('close_node.jstree', function (e, data) {
                        const liElement = $('#' + data.node.id);
                        const iconElement = liElement.find('i.jstree-icon.jstree-ocl').first();

                        iconElement.replaceWith('<i class="jstree-icon jstree-ocl">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 100 100">' +
                            '<line x1="25" y1="50" x2="75" y2="50" stroke="black" stroke-width="10"/>' +
                            '<line x1="50" y1="25" x2="50" y2="75" stroke="black" stroke-width="10"/>' +
                            '</svg>' +
                            '</i>');
                    });


                    let to = false;
                    $('#themesSearchInput').keyup(function () {
                        if (to) {
                            clearTimeout(to);
                        }
                        to = setTimeout(function () {
                            const v = $('#themesSearchInput').val().trim();
                            const tree = $('#themesTree').jstree(true);
                            tree.search(v);

                            if (v === '') {
                                $('#themesTree li').css('display', 'block');
                            } else {
                                $('#themesTree li').each(function () {
                                    const liElement = $(this);
                                    const isVisible = liElement.find('.jstree-search').length > 0;

                                    if (liElement.hasClass('jstree-node') && liElement.hasClass('jstree-closed')) {
                                        liElement.css('display', isVisible ? 'block' : 'none');
                                    }

                                    if (liElement.hasClass('jstree-node') && liElement.hasClass('jstree-leaf')) {
                                        const parentUl = liElement.closest('ul');
                                        const parentLi = parentUl.closest('li');
                                        const anchorElParent = parentLi.find('a').first();

                                        if (parentLi.hasClass('jstree-node') && parentLi.hasClass('jstree-open')) {
                                            const anchorElement = liElement.find('a');
                                            if (anchorElement.hasClass('jstree-anchor') &&
                                                !anchorElement.hasClass('jstree-search') &&
                                                anchorElement.attr('aria-level') === '2' &&
                                                anchorElParent.hasClass('jstree-anchor') &&
                                                !anchorElParent.hasClass('jstree-search') &&
                                                anchorElParent.attr('aria-level') === '1'
                                            ) {
                                                liElement.css('display', 'none');
                                            } else {
                                                liElement.css('display', 'block');
                                            }

                                        } else {
                                            liElement.css('display', isVisible ? 'block' : 'none');
                                        }
                                    }
                                });
                            }
                        }, 250);
                    });
                },
                onPopupClose: function () {
                    document.body.style.overflow = '';
                    AdditionalThemesList.targetInput.removeAttribute("disabled");
                }
            }
        }
    );

    AdditionalThemesList.popupSelect.show();
}

AdditionalThemesList.buildTree = function (data, selectedThemes) {
    const tree = [];
    const parentMap = new Map();

    data.forEach(item => {
        const isSelected = selectedThemes.includes(item.VALUE);

        if (item.PARENT === "Y") {
            parentMap.set(item.ID, {
                id: item.ID,
                text: item.VALUE,
                children: [],
                state: {"selected": isSelected}
            });
        } else if (item.CHILD === "Y" && item.PARENT_VALUE) {
            const parent = parentMap.get(item.PARENT_VALUE);
            if (parent) {
                parent.children.push({
                    id: item.ID,
                    text: item.VALUE,
                    state: {"selected": isSelected}
                });
            }
        } else {
            tree.push({
                id: item.ID,
                text: item.VALUE,
                state: {"selected": isSelected}
            });
        }
    });

    parentMap.forEach((value) => {
        tree.push(value);
    });

    tree.sort((a, b) => a.text.toLowerCase().localeCompare(b.text.toLowerCase()));

    return tree;
}

AdditionalThemesList.createThemesList = function () {
    return `
        <div>
            <input type="text" id="themesSearchInput" placeholder="Поиск..." style="width: 100%; margin-bottom: 10px;">
            <div id="themesTree"></div>
        </div>
    `;
};

AdditionalThemesList.getThemesFromInputValue = function (value) {
    const res = [];
    const tmp = value.split(AdditionalThemesList.themesSeparator);

    tmp.forEach((themeName) => {
        if (themeName !== '') res.push(themeName);
    });

    return res;
}

AdditionalThemesList.writeResultToInput = function () {
    const selectedThemes = $('#themesTree').jstree('get_checked', true);
    const selectedValues = selectedThemes.map(function (theme) {
        return theme.text;
    });

    const reversedSelectedValues = selectedValues.reverse();
    const selectedThemesString = reversedSelectedValues.join(AdditionalThemesList.themesSeparator);

    const targetInput = AdditionalThemesList.getTargetInput();
    if (targetInput) {
        targetInput.value = selectedThemesString;
    }

    AdditionalThemesList.popupSelect.close();
    AdditionalThemesList.popupSelect.destroy();
}
