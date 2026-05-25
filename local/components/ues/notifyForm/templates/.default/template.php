<?php if (!$arResult["HAS_ACCESS"]): ?>
    <div class="container mt-4">
        <div class="alert alert-danger text-center" role="alert">
            <h4 class="alert-heading">Доступ запрещён!</h4>
            <p>У вас недостаточно прав для перехода на эту страницу. 😞</p>
            <hr>
            <p class="mb-0">Пожалуйста, убедитесь, что вы авторизованы и состоите в необходимой группе пользователей.</p>
        </div>
    </div>
    <?php return; ?>
<?php endif; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Форма уведомления</h2>
        <a href="/services/lists/209/view/0/"
           class="btn btn-primary"
           target="_blank"
           title="Перейти к списку уведомлений">
            Список
        </a>
    </div>

    <form method="post" action="" class="needs-validation" novalidate id="notifyForm">
        <?= bitrix_sessid_post() ?>

        <div class="row mb-3">
            <div class="col-md-6 d-none">
                <label class="form-label">Дата создания</label>
                <input type="text" class="form-control" name="DATE_CREATE" value="<?=htmlspecialcharsbx($arResult["DATE"])?>" readonly>
            </div>
            <div class="col-md-6 d-none">
                <label class="form-label">Заявитель</label>
                <input type="text" class="form-control" name="APPLICANT" value="<?=htmlspecialcharsbx($arResult["USER_NAME"])?>" readonly>
                <input type="hidden" name="APPLICANT_ID" value="<?=$arResult["USER_ID"]?>">
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <label class="form-label">Время начала</label>
                <input type="datetime-local" class="form-control" name="START_TIME" required>
                <div class="invalid-feedback">Укажите время начала.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label">Время окончания</label>
                <input type="datetime-local" class="form-control" name="END_TIME">
                <div class="invalid-feedback">Укажите время окончания.</div>
            </div>
        </div>

        <div class="form-check mb-3">
            <input class="form-check-input" type="checkbox" name="NO_LIMIT" id="no_limit">
            <label class="form-check-label" for="no_limit">До уведомления</label>
        </div>

        <div class="mb-3">
            <label class="form-label">Причина</label>
            <input type="text" class="form-control" name="REASON" placeholder="Укажите причину" required>
            <div class="invalid-feedback">Необходимо указать причину.</div>
        </div>

        <!-- === НОВОЕ ПОЛЕ: UID из ШКД === -->
        <div class="mb-3">
            <label class="form-label">UID из ШКД <small class="text-muted">(используется для Разрешения работы)</small></label>
            <input type="text"
                   class="form-control"
                   name="UID_SCHD"
                   id="uid_schd"
                   placeholder="3c045a0d-bade-483c-af80-02b93ca3d66f"
                   maxlength="36"
                   title="Формат: 3c045a0d-bade-483c-af80-02b93ca3d66f">
            <div class="form-text text-muted">Поле взаимоисключающее: если заполнено — остальные поля блокируются.</div>
            <div class="invalid-feedback" id="uid-invalid-feedback">
                Значение UID существующей записи должен быть из списка «История формы уведомления по работе систем БЮЛ» из столбца «UID сообщения из ШКД».
            </div>
        </div>

        <!--<div class="mb-3">
            <label class="form-label">Тип уведомления</label>
            <select class="form-select" name="NOTIFY_TYPE" required>
                <option value="">Выберите...</option>
                <option value="allow">Разрешить работу</option>
                <option value="deny">Запретить работу</option>
            </select>
            <div class="invalid-feedback">Выберите тип уведомления.</div>
        </div>-->

        <div class="mb-3">
            <label class="form-label">Ограничиваемая система</label>
            <select class="form-select" name="SYSTEM" required>
                <option value="">Выберите...</option>
                <option value="byul" selected>БЮЛ</option>
            </select>
            <div class="form-text text-muted">
                Обязательно для всех уведомлений. Даже при указании UID из ШКД необходимо выбрать систему.
            </div>
            <div class="invalid-feedback">Выберите систему.</div>
        </div>

        <button type="submit" class="btn btn-primary">Отправить</button>
    </form>
</div>

<div class="container mt-5">
    <div class="text-end text-muted small">
        Название: создание формы уведомлений о доступности БЮЛ в Битрикс24<br>
        <a href="https://intranet.uralsbyt.ru/crm/deal/details/4536887/" target="_blank">ЗНИ - 4536887</a>
    </div>
</div>

<!-- === JavaScript: Взаимоисключающая логика === -->
<script>
    (function() {
        'use strict';

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('notifyForm');
            if (!form) {
                console.error('Форма #notifyForm не найдена!');
                return;
            }

            // --- Элементы формы ---
            const uidInput = document.getElementById('uid_schd');
            const systemSelect = document.querySelector('select[name="SYSTEM"]');
            const endTimeInput = document.querySelector('input[name="END_TIME"]');
            const noLimitCheckbox = document.getElementById('no_limit');
            const reasonInput = document.querySelector('input[name="REASON"]');
            const startTimeInput = document.querySelector('input[name="START_TIME"]');

            // Поля, которые блокируются при заполнении UID
            const conditionalInputs = [startTimeInput, endTimeInput, reasonInput, noLimitCheckbox];

            // --- Валидация UUID ---
            function isValidUUID(str) {
                return /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(str.trim());
            }

            // --- Блокировка/разблокировка полей ---
            function toggleFields() {
                const uidValue = uidInput.value.trim();

                if (uidValue) {
                    if (!isValidUUID(uidValue)) {
                        uidInput.classList.add('is-invalid');
                        showInvalidFeedback(uidInput, 'Значение UID существующей записи должен быть из списка «История формы уведомления по работе систем БЮЛ» из столбца «UID сообщения из ШКД»');
                    } else {
                        uidInput.classList.remove('is-invalid');
                        hideInvalidFeedback(uidInput);

                        conditionalInputs.forEach(el => {
                            if (!el) return;
                            el.disabled = true;
                            el.classList.remove('is-invalid');
                            hideInvalidFeedback(el);
                            if (el.type === 'checkbox') el.checked = false;
                            else if (el.tagName === 'SELECT') el.selectedIndex = 0;
                            else el.value = '';
                        });
                    }
                } else {
                    uidInput.classList.remove('is-invalid');
                    hideInvalidFeedback(uidInput);

                    conditionalInputs.forEach(el => {
                        if (!el) return;
                        el.disabled = false;
                    });
                }
            }

            // --- Показать ошибку Bootstrap ---
            function showInvalidFeedback(element, message) {
                element.classList.add('is-invalid');
                // Ищем или создаём блок с ошибкой
                let feedback = element.nextElementSibling;
                if (!feedback || !feedback.classList.contains('invalid-feedback')) {
                    feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback d-block';
                    element.parentNode.insertBefore(feedback, element.nextSibling);
                }
                if (message) feedback.textContent = message;
                feedback.style.display = 'block';
            }

            // --- Скрыть ошибку Bootstrap ---
            function hideInvalidFeedback(element) {
                element.classList.remove('is-invalid');
                let feedback = element.nextElementSibling;
                if (feedback && feedback.classList.contains('invalid-feedback')) {
                    feedback.style.display = 'none';
                    feedback.textContent = '';
                }
            }

            // --- Слушатели для UI ---
            uidInput.addEventListener('input', toggleFields);
            uidInput.addEventListener('blur', toggleFields);

            conditionalInputs.forEach(el => {
                if (!el) return;
                el.addEventListener('input', function() {
                    if ((this.type === 'checkbox' && this.checked) ||
                        (this.type !== 'checkbox' && this.value.trim())) {
                        uidInput.value = '';
                        toggleFields();
                    }
                });
            });

            // --- ГЛАВНЫЙ ОБРАБОТЧИК ОТПРАВКИ ---
            form.addEventListener('submit', function(e) {
                // Максимальная блокировка всех обработчиков
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();

                console.log('▶️ Обработчик submit запущен');

                // Сбрасываем старые ошибки
                form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
                form.querySelectorAll('.invalid-feedback').forEach(el => {
                    el.style.display = 'none';
                    el.textContent = '';
                });
                form.classList.remove('was-validated');

                const uidValue = uidInput.value.trim();
                const systemValue = systemSelect.value;
                let hasError = false;

                // 1. Валидация UID
                if (uidValue && !isValidUUID(uidValue)) {
                    showInvalidFeedback(uidInput, 'Значение UID существующей записи должен быть из списка «История формы уведомления по работе систем БЮЛ» из столбца «UID сообщения из ШКД»');
                    uidInput.focus();
                    console.log('❌ Ошибка: неверный формат UID');
                    return false;
                }

                // 2. Система (обязательно всегда)
                if (!systemValue) {
                    showInvalidFeedback(systemSelect, 'Выберите систему');
                    systemSelect.focus();
                    console.log('❌ Ошибка: не выбрана система');
                    return false;
                }

                // 3. Взаимоисключение: UID + обычные поля
                const hasConditionalData = conditionalInputs.some(el => {
                    if (!el) return false;
                    if (el.type === 'checkbox') return el.checked;
                    return el.value.trim() !== '';
                });

                if (uidValue && hasConditionalData) {
                    alert('Нельзя одновременно заполнять UID из ШКД и временные параметры/причину.');
                    console.log('❌ Ошибка: заполнены и UID, и обычные поля');
                    return false;
                }

                // 4. Кастомная валидация: если нет UID → нужно Время ИЛИ галочка
                if (!uidValue) {
                    const startTimeValue = startTimeInput.value.trim();
                    const endTimeValue = endTimeInput.value.trim();
                    const noLimitChecked = noLimitCheckbox.checked;

                    // Проверка времени начала
                    if (!startTimeValue) {
                        showInvalidFeedback(startTimeInput, 'Укажите время начала');
                        startTimeInput.focus();
                        console.log('❌ Ошибка: не указано время начала');
                        return false;
                    }

                    if (!noLimitChecked && !endTimeValue) {
                        showInvalidFeedback(endTimeInput, 'Укажите время окончания или отметьте «До уведомления»');
                        endTimeInput.focus();
                        console.log('❌ Ошибка: не указано время окончания и не стоит галочка');
                        return false; // ⛔ КРИТИЧНО: здесь форма НЕ должна отправляться
                    }

                    // 5. Причина (обязательна, если нет UID)
                    if (!reasonInput.value.trim()) {
                        showInvalidFeedback(reasonInput, 'Необходимо указать причину');
                        reasonInput.focus();
                        console.log('❌ Ошибка: не указана причина');
                        return false;
                    }
                }

                // ✅ Все проверки пройдены — можно отправлять
                console.log('✅ Все валидации пройдены, отправляем форму');

                // Отправка через fetch
                const formData = new FormData(form);

                fetch(window.location.href, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Bitrix-Ajax': 'Y' // Для совместимости с Битриксом
                    }
                })
                    .then(async response => {
                        let result = {};
                        try {
                            result = await response.json();
                        } catch (e) {
                            console.warn('Ответ не JSON:', e);
                        }

                        if (response.ok) {
                            if (typeof BX !== 'undefined' && BX.UI?.Confetti) {
                                BX.UI.Confetti.fire({ particleCount: 200, spread: 120, origin: { y: 0.6 } });
                            }
                            setTimeout(() => {
                                alert(result.message || '✅ Успешно отправлено!');
                                form.reset();
                                toggleFields();
                            }, 100);
                        } else {
                            alert(result.message || `❌ Ошибка ${response.status}: ${response.statusText} создайте заявку на техподдержку servicedesk@uralsbyt.ru`);
                        }
                    })
                    .catch(err => {
                        console.error('Network error:', err);
                        alert('❌ Не удалось отправить форму. Проверьте соединение.');
                    });

                return false; // На всякий случай
            }, true); // useCapture = true для перехвата на ранней стадии

            // Инициализация
            toggleFields();

            // Отладка: проверяем, не висят ли другие обработчики
            console.log('🔍 Форма готова, обработчики навешены');
        });
    })();
</script>