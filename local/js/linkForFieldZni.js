BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
    // 1. Сразу ищем элемент с id="pagetitle"
    const pageTitleElement = document.getElementById('pagetitle');

    // Если элемент не найден, прекращаем выполнение
    if (!pageTitleElement) {
        return;
    }

    // 2. Получаем текст заголовка
    const pageTitleText = pageTitleElement.innerText || pageTitleElement.textContent;

    // 3. Проверяем, содержит ли текст слова "Документ ЗНИ"
    if (!pageTitleText.includes('Документ ЗНИ')) {
        return;
    }

    // Если проверка прошла успешно, выполняем основную логику
    BX.ajax({
        url: '/local/lib/ajax/getLinkForFieldCompany.php',
        method: 'POST',
        dataType: 'json',
        data: {
            nameFile: 'Типовая форма описания ЗНИ.docx',
            nameFolder: 'Шаблоны для ЗНИ',
            diskEntityType: 'shared_files_s1',
        },
        onsuccess: function(result) {
            const FilesForZni = 'UF_CRM_1618224114978';
            const parentElement = BX.findChild(document, {attr: {'data-cid': FilesForZni}}, true);

            if (parentElement) {
                const titleElement = BX.findChild(parentElement, {className: 'ui-entity-editor-block-title'}, true);
                if (titleElement) {
                    // Проверяем, чтобы не добавить ссылку повторно при повторных срабатываниях события
                    const existingLink = BX.findChild(titleElement, {attr: {'href': result.link}}, true);
                    if (!existingLink) {
                        const link = BX.create('a', {
                            attrs: {
                                href: result.link,
                                target: '_blank',
                            },
                            text: 'Типовая форма описания ЗНИ',
                            style: {
                                marginLeft: '6px'
                            }
                        });

                        BX.append(link, titleElement);
                    }
                }
            }
        },
        onfailure: function(error) {
            console.error(error);
        }
    });
});