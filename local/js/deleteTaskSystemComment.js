let DeleteTaskSystemComment = BX.namespace('DeleteTaskSystemComment');

DeleteTaskSystemComment.main = function () {

    BX.addCustomEvent('OnUCCommentWasAdded', function (eventObject, eventName, eventParams, secureParams) {
        BX.ajax.post(
            '/local/lib/ajax/DeleteTaskSystemCommentAjax.php',
            'TASK_ID=' + eventObject,
            function (data) {
            }
        );
    });
}
BX.ready(function () {
    BX.DeleteTaskSystemComment.main();
});