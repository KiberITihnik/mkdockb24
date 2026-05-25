BX.addCustomEvent("SidePanel.Slider:onLoad", function(event) {
    if (event.getSlider().getUrl().includes('/crm/type/159/details') &&
        event.getSlider().getUrl().includes('/crm/type/159/details/0/') === false) {

        const dealId1 = event.getSlider().getUrl().match(/\/crm\/type\/159\/details\/([^&]*)\//)[1];

        BX.ajax.post(
            '/local/lib/ajax/setSupertableViewed.php',
            'DEAL_ID=' + dealId1,
            function (data) {
            }
    );
    }
});