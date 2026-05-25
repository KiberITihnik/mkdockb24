BX.ready(function(){
    setTimeout(function() {
        BX.bind(document.querySelector('.crm-entity-stream-content-new-comment-btn-container .ui-btn.ui-btn-xs.ui-btn-primary'), "click", BX.delegate(function(e){
            let messageInput = document.querySelector('.crm-entity-stream-section-comment-editor input[name="MESSAGE"]');
            let categoryObj = document.querySelector('[name="PARAMS[CATEGORY_ID]"]');
            let categoryObjSmart = document.querySelector('[name="CATEGORY_ID"]');
            let dealId = document.location.href.match(/\/details\/(\d+)\//)[1];
            if(!!messageInput.value && (categoryObj?.value === '2' || categoryObjSmart?.value === '26') && !!dealId){
                BX.ajax({
                    url: '/local/tools/timelineYmsha.php',
                    data: {
                        message: messageInput.value,
                        category: categoryObj?.value ?? categoryObjSmart?.value,
                        id: dealId
                    },
                    method: 'POST',
                    onfailure: function (data) {
                        console.log(data);
                    }
                });
            }

            }, this))
    }, 1000);
})