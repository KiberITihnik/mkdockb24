// var DEAL_BUTTONS = BX.namespace("DEAL_BUTTONS");
// DEAL_BUTTONS.init = function (){
//     //console.log(DEAL_BUTTONS.bizproc)
//     var timeLine = document.querySelector('.crm-entity-stream-container-list');
//     DEAL_BUTTONS.bizproc.forEach((el)=>{
//
//     if(el.WORKFLOW_STATUS === '3' && el.TASKS.length !== 0){
//
//
//             var buttonsContainer = BX.create('div',{
//                 props: {
//                     className: 'crm-entity-stream-section'
//                 },
//                 children: [
//                     BX.create({
//                         tag: 'div',
//                         props:{
//                             className : 'crm-entity-stream-section-content buttons-submit-process-container'
//                         },
//                         children: [
//                             BX.create({
//                                 tag: 'div',
//                                 props:{
//                                     className : 'title'
//                                 },
//                                 text: 'Вам нужно согласовать процесс'
//                             }),
//                             BX.create('br',{}),
//                             BX.create({
//                                 tag: 'a',
//                                 props:{
//                                     className : 'bizproc-link',
//                                     href: 'javascript:void(0)',
//
//                                 },
//                                 dataset:{
//                                     task: el.TASKS[0].ID
//                                 },
//                                 text: 'Перейти'
//                             }),
//
//                         ]
//                     })
//                 ],
//             });
//             timeLine.children[0].insertAdjacentHTML('afterEnd', buttonsContainer.outerHTML)
//         }
//     })
//
//     BX.bind(document.querySelector('.bizproc-link'),'click',function (){
//         //console.log(this.dataset.task)
//         BX.Bizproc.showTaskPopup(this.dataset.task)
//     });
//     // BX.bind(document.querySelector('.cancel-btn'),'click',function (){
//     //     console.log(4444)
//     // });
//
// }
// var urlParts = document.location.href.split('/crm/deal/details/');
// var dealId = parseInt(urlParts[1]);
// //var comment = document.querySelector('.comment').value;
// BX.ajax.post(
//     '/local/tools/getBizprocActions.php',
//     'dealId='+dealId,
//     function (data) {
//         //console.log(data)
//         DEAL_BUTTONS.bizproc = JSON.parse(data);
//         DEAL_BUTTONS.init();
//     }
// );
//
//
//
// ;BX.namespace('BX.Bizproc');
// BX.Bizproc.showTaskPopup = function (taskId, callback, userId, scope, useIframe)
// {
//     if (scope)
//     {
//         if (scope.__waiting)
//             return false;
//         scope.__waiting = true;
//         if (BX.hasClass(scope, 'bp-button'))
//             BX.addClass(scope, 'bp-button-wait');
//     }
//     BX.Bizproc.taskPopupInstance = null;
//     BX.Bizproc.taskPopupCallback = null;
//     BX.ajax({
//         method: 'GET',
//         dataType: 'html',
//         url: '/bitrix/components/bitrix/bizproc.task/popup.php?site_id='+BX.message('SITE_ID')+'&TASK_ID='
//             + taskId + (userId ? '&USER_ID=' + userId : '')
//             + (useIframe ? '&IFRAME=Y' : ''),
//         onsuccess: function (HTML)
//         {
//             if (scope)
//             {
//                 scope.__waiting = false;
//                 BX.removeClass(scope, 'bp-button-wait');
//             }
//             var wrapper = BX.create('div', {
//                 style: {width: '800px'}
//             });
//             wrapper.innerHTML = HTML;
//
//             var title = '', titleNode = BX.findChild(wrapper, {className: 'bp-popup-title'}, true);
//             if (titleNode)
//             {
//                 title = titleNode.textContent;
//                 BX.remove(titleNode);
//             }
//
//             BX.Bizproc.taskPopupInstance = new BX.PopupWindow("bp-task-popup-" + taskId + Math.round(Math.random() * 100000), null, {
//                 content: wrapper,
//                 closeIcon: true,
//                 titleBar: title,
//                 contentColor: 'white',
//                 contentNoPaddings : true,
//                 zIndex: -100,
//                 offsetLeft: 0,
//                 offsetTop: 0,
//                 closeByEsc: true,
//                 draggable: {restrict: false},
//                 overlay: {backgroundColor: 'black', opacity: 30},
//                 events: {
//                     onPopupClose: function (popup)
//                     {
//                         popup.destroy();
//                         if (BX.Bizproc.delegationPopup)
//                             BX.Bizproc.delegationPopup.destroy();
//                         BX.Bizproc.delegationPopup = null;
//                     }
//                 }
//
//             });
//             // BX.Bizproc.taskPopupInstance.show();
//             BX.Bizproc.taskPopupCallback = callback;
//
//             BX.load(['/bitrix/components/bitrix/bizproc.task/templates/.default/style.css'], function()
//             {
//                 BX.Bizproc.taskPopupInstance.show();
//             });
//         }
//     });
//
//     return false;
// };