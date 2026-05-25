// в разделе Элементы CRM у элемента крестик сделать правее , чтобы медеджеры не удаляли случайно
// добавлена иконка копирования Обращения #45656 с гипер ссылкой
(function () {
    const getBaseUrl = () => window.location.origin;

    // Функция для очистки текста от лишних слов в начале
    function cleanDisplayText(text) {
        const words = text.trim().split(/\s+/);
        // Список слов, которые нужно убрать, если они стоят в начале
        const skipWords = ['Обращение'];

        if (words.length > 1 && skipWords.includes(words[0])) {
            return words.slice(1).join(' ');
        }
        return text.trim();
    }

    function extractIdFromText(text) {
        const hashMatch = text.match(/#(\d+)/);
        if (hashMatch && hashMatch[1]) return hashMatch[1];
        const numberMatch = text.match(/(\d+)(?!.*\d)/);
        if (numberMatch && numberMatch[1]) return numberMatch[1];
        return null;
    }

    async function copyHtmlToClipboard(text, url) {
        const htmlContent = `
            <html>
            <head>
                <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
            </head>
            <body>
                <a href="${url}">${text}</a>
            </body>
            </html>
        `;

        const blobHtml = new Blob([htmlContent], { type: 'text/html' });
        const blobText = new Blob([text], { type: 'text/plain' });

        const data = [
            new ClipboardItem({
                'text/html': blobHtml,
                'text/plain': blobText
            })
        ];

        try {
            await navigator.clipboard.write(data);
            return true;
        } catch (err) {
            console.error('Ошибка копирования HTML:', err);
            await navigator.clipboard.writeText(`${text} ${url}`);
            return false;
        }
    }

    function processCrmItems() {
        const pills = document.querySelectorAll('.b24-hover-pill.--text-only.tasks-field-crm-item');

        pills.forEach(pill => {
            // Проверка на дубликаты кнопок
            if (pill.querySelector('.custom-copy-link-btn')) return;

            const textSpan = pill.querySelector('.tasks-field-crm-item-text');
            if (!textSpan) return;

            let targetUrl = null;
            let rawText = textSpan.textContent.trim();

            // Логика определения ссылки
            const existingLink = textSpan.querySelector('a');

            if (existingLink && existingLink.href) {
                targetUrl = existingLink.href;
                rawText = existingLink.textContent.trim();
            } else {
                const dealId = extractIdFromText(rawText);
                if (dealId) {
                    const baseUrl = getBaseUrl();
                    targetUrl = `${baseUrl}/crm/deal/details/${dealId}/`;
                }
            }

            if (targetUrl) {
                const displayText = cleanDisplayText(rawText);

                // Создаем кнопку с использованием нативного класса Bitrix24
                const copyBtn = document.createElement('span');
                copyBtn.className = 'custom-copy-link-btn ui-icon-set --o-copy tasks-field-created-date-copy-id-icon';
                copyBtn.title = 'Копировать гиперссылку: ' + displayText;

                // Добавляем стили для позиционирования и курсора, так как класс дает только иконку
                Object.assign(copyBtn.style, {
                    cursor: 'pointer',
                    display: 'inline-flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    marginLeft: '6px',
                    marginRight: '6px',
                    opacity: '0.6',
                    transition: 'opacity 0.2s',
                    flexShrink: '0',
                    verticalAlign: 'middle'
                });

                // Эффекты при наведении
                copyBtn.onmouseenter = () => {
                    copyBtn.style.opacity = '1';
                };
                copyBtn.onmouseleave = () => {
                    copyBtn.style.opacity = '0.6';
                };

                copyBtn.addEventListener('click', async (e) => {
                    e.stopPropagation();

                    const originalOpacity = copyBtn.style.opacity;
                    copyBtn.style.opacity = '1';

                    const success = await copyHtmlToClipboard(displayText, targetUrl);

                    // Визуальная обратная связь (легкое мигание или изменение прозрачности)
                    if (success) {
                        copyBtn.style.opacity = '0.3'; // Имитация нажатия
                        setTimeout(() => {
                            copyBtn.style.opacity = '0.6';
                        }, 300);
                    }
                });

                const contentContainer = pill.querySelector('.b24-hover-pill-content');
                if (contentContainer) {
                    contentContainer.appendChild(copyBtn);
                }

                // Стилизация ширины для элементов с "Обращение"
                if (rawText.includes('Обращение')) {
                    pill.style.width = '350px';
                    pill.style.minWidth = '350px';
                    pill.style.maxWidth = '350px';
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', processCrmItems);
    } else {
        processCrmItems();
    }

    const observer = new MutationObserver(() => {
        processCrmItems();
    });

    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
})();