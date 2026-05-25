BX.ready(function(){
    let url = window.location.href;
    if (url.includes('/tasks/task/view/')) {
        setTimeout(taskStage, 1000);
    }
})
function taskStage() {
    //idtask=
    const token = 'RXRZFnRB8JyBokCBz5-6hEuqMCB4xds';
    const resp_token = 'phux3dq4mspahra1g2uarq84lwndjzc3';
    let idtask = $('input[name="ENTITY_ID"]').val();
    $('#tasksStages > div[data-stageid="11285"]').on('click', function () {
        document.cookie = "idTask"+idtask+"=Y; path=/; max-age=2629743";
        BX.ajax.get(
            '/local/send-massenger-nodocs/task-result.php?idtask='+idtask+'&step=1&ct='+token+'&resp_token='+resp_token,
            function (data) {
                console.log(data);

            }
        );
    });
}