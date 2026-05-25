(() => {
    'use strict';
    const form = document.getElementById('notifyForm');

    if (!form) {
        console.warn("Форма с ID 'notifyForm' не найдена.");
        return;
    }

    form.addEventListener('submit', async event => {
        event.preventDefault();

        if (!form.checkValidity()) {
            event.stopPropagation();
            form.classList.add('was-validated');
            return;
        }

        const formData = new FormData(form);

        try {
            let response = await fetch(window.location.href, {
                method: "POST",
                body: formData
            });

            // Пытаемся распарсить JSON даже при ошибке
            let result = {};
            try {
                result = await response.json();
            } catch (e) {
                console.warn("Не удалось распарсить ответ как JSON:", e);
            }

            if (response.ok) {
                BX.UI.Confetti.fire({
                    particleCount: 200,
                    spread: 120,
                    origin: { y: 0.6 }
                });

                setTimeout(() => {
                    console.log(result.message)
                    alert(result.message);
                    form.reset();
                    form.classList.remove('was-validated');
                }, 100);
            } else {
                // Ошибка 400 или любая другая
                console.log(result.message)
                const msg = result.message || `Ошибка ${response.status}: Не удалось обработать форму.`;
                alert(msg);
            }

        } catch (err) {
            console.error("Ошибка при отправке запроса:", err);
            alert("Не удалось отправить форму. Проверьте соединение с сервером.");
        }
    }, false);
})();
