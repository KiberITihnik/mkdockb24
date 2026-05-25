//Добавление кнопки "ВЕРИФИКАЦИЯ КОНТАКТОВ"
class ContactFieldVerifier {
    constructor(selector, maxAttempts = 10, interval = 100) {
        this.selector = selector;       // Селектор для поиска элемента
        this.maxAttempts = maxAttempts; // Максимальное количество попыток
        this.interval = interval;       // Интервал для проверки в миллисекундах
        this.attempts = 0;              // Счетчик попыток
        this.checkInterval = null;      // Интервал проверки
    }

    init() {
        if (this.shouldStart()) {
            BX.addCustomEvent("SidePanel.Slider:onLoad", this.start.bind(this));
        }
    }

    shouldStart() {
        return (
            window.location.href.includes('/crm/deal/details/0/?company_id=') ||
            window.location.href.includes('/crm/deal/details/0/?login=yes&company_id=') ||
            window.location.href.includes('/crm/deal/details/0/?external_context=details_company') ||
            window.location.href.includes('/crm/deal/details/0/?login=yes&external_context=details_company_') ||
            window.location.href.includes('/crm/deal/details/0/?parentTypeId=136&parentId=') ||
            window.location.href.includes('/crm/deal/details/0/?login=yes&parentTypeId=136&parentId=')
        );
    }

    start() {
        this.attempts = 0;
        this.checkInterval = setInterval(this.checkElement.bind(this), this.interval);
    }

    checkElement() {
        const fieldElement = document.querySelector(this.selector);

        if (fieldElement) {
            this.addSkeletonAndButton(fieldElement);
            clearInterval(this.checkInterval);
        } else {
            this.attempts++;
            if (this.attempts >= this.maxAttempts) {
                clearInterval(this.checkInterval);
            }
        }
    }

    addSkeletonAndButton(fieldElement) {
        const skeleton = document.createElement('div');
        skeleton.className = 'skeleton skeleton-phone';
        skeleton.style.height = '40px';
        skeleton.style.width = '216px';
        skeleton.style.backgroundColor = '#f0f0f0';
        skeleton.style.borderRadius = '4px';
        skeleton.style.marginBottom = '10px';

        fieldElement.insertBefore(skeleton, fieldElement.firstChild);

        setTimeout(() => {
            fieldElement.removeChild(skeleton);

            const link = document.createElement('a');
            link.textContent = 'Верификация контактов';
            link.className = 'ui-btn ui-btn-primary';
            link.id = 'btnContactsField';
            link.href = '#';
            link.setAttribute('role', 'button');

            fieldElement.insertBefore(link, fieldElement.firstChild);
        }, 1000);
    }
}

const verifier = new ContactFieldVerifier('.ui-entity-editor-content-block[data-cid="UF_CRM_ADDITIONAL_PHONES"]');
verifier.init();