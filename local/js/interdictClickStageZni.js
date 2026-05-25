class InterdictClickStageZni {
    constructor() {
        this.init();
    }

    init() {
        BX.ready(() => {
            const url = this.extractUrl();

            if (this.isRestrictedUrl(url)) {
                const identificationZni = this.identificationZni();

                if (identificationZni) {
                    const isUserAdminCookie = BX.getCookie('isUserAdmin');
                    if (isUserAdminCookie !== undefined) {
                        if (isUserAdminCookie === 'false') {
                            this.restrictProgressContainer();
                        }
                    } else {
                        const userId = BX.message('USER_ID');
                        this.fetchUserAdminStatus(userId);
                    }
                }
            }
        });
    }

    extractUrl() {
        return window.location.href.split('/crm/deal/details')[1];
    }

    isRestrictedUrl(url) {
        const restrictedUrls = [
            '/0/?category_id=1',
            '/0/?category_id=1&IFRAME=Y&IFRAME_TYPE=SIDE_SLIDER'
        ];
        return !restrictedUrls.includes(url);
    }

    restrictProgressContainer() {
        const progressContainer = document.getElementById('entity_progress_container');
        if (progressContainer) {
            progressContainer.style.pointerEvents = 'none';
            progressContainer.style.opacity = '0.5';
        }
    }

    fetchUserAdminStatus(userId) {
        BX.ajax({
            url: '/local/lib/ajax/interdictClickStageZni.php',
            method: 'POST',
            dataType: 'json',
            data: { userId: userId },
            onsuccess: this.handleAjaxSuccess.bind(this),
            onfailure: this.handleAjaxFailure.bind(this)
        });
    }

    handleAjaxSuccess(data) {
        try {
            if (data.success) {
                console.log(data.message);
                console.log(data);
                if (data.isUserAdmin === false) {
                    this.restrictProgressContainer();
                }
                this.setAdminCookie(data.isUserAdmin);
            } else {
                console.error('Ошибка обработки AJAX-запроса в onsuccess');
            }
        } catch (error) {
            console.error('Ошибка при парсинге JSON:', error);
        }
    }

    handleAjaxFailure(error) {
        console.error('Ошибка AJAX-запроса в onfailure:', error);
    }

    setAdminCookie(isUserAdmin) {
        const date = new Date();
        date.setTime(date.getTime() + (24 * 60 * 60 * 1000)); // 24 hours expiration
        const expires = "expires=" + date.toUTCString();
        BX.setCookie('isUserAdmin', isUserAdmin, { expires: date });
    }

    identificationZni() {
        const container = document.getElementById('entity_progress_container');
        if (!container) {
            return false;
        }
        const elements = container.querySelectorAll('[data-id]');

        for (const element of elements) {
            const dataId = element.getAttribute('data-id');

            if (dataId.includes('C1')) {
                return true;
            }
        }

        return false;
    }
}

BX.ready(function() {
    new InterdictClickStageZni();
});