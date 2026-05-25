BX.ready(function() {
    const toolbarButtons = document.getElementsByClassName('ui-toolbar-right-buttons');
    const url = window.location.href;

    if (url.includes("report/rating/export_rating/export_rating_summary/")) {
        addButton("ues:rating", "generateExcelRatingSummary");
    }

    if (url.includes("report/rating/export_rating/") && !url.includes("report/rating/export_rating/export_rating_summary/")) {
        addButton("ues:rating", "generateExcelRating");
    }

    function addButton(component, action) {
        if (toolbarButtons.length > 0) {
            const button = document.createElement('button');
            button.classList.add('ui-btn', 'ui-btn-success');
            button.textContent = 'Экспорт в Excel';

            toolbarButtons[0].appendChild(button);

            button.addEventListener('click', function(e) {
                e.preventDefault();

                // Показать прелоадер
                const loader = document.createElement('div');
                loader.classList.add('loader');
                document.body.appendChild(loader);

                BX.ajax.runComponentAction(component, action, {
                    mode: 'class',
                    data: {
                        userId: 5,
                    }
                }).then((response) => {
                    console.log("ПЕРФЕКТ", response.data);
                    download(response.data.src, response.data.filename);

                    // Скрыть прелоадер
                    document.body.removeChild(loader);
                }, (badResponse) => {
                    console.log("ОШИБКА", badResponse);

                    // Скрыть прелоадер
                    document.body.removeChild(loader);
                });
            });
        }
    }

    async function download(url, filename) {
        const data = await fetch(url);
        const blob = await data.blob();
        const objectUrl = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.setAttribute('href', objectUrl);
        link.setAttribute('download', filename);
        link.style.display = 'none';

        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
});