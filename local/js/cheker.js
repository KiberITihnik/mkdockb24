$(document).ready(function(){
    let isProcessing = false;
    let timerId = setInterval(emailCheker, 60000);
    function emailCheker(){
        if(isProcessing) {
            console.log('Предыдущий запрос еще выполняется');
            return;
        }
        console.log('Проверка почты...');
        isProcessing = true;

        BX.ajax({
            url: '/local/lib/services/email_reader/in.php',
            method: 'GET',
            dataType: 'json',
            onsuccess: function(data) {

                console.log('Обработка завершена', data.message);
                isProcessing = false;
                return true;
            },
            onfailure: function(error) {
                //  console.error('Ошибка при проверке почты:', error);
                isProcessing = false;
            }
        });
    }
    // Первая проверка при загрузке
    emailCheker();
});