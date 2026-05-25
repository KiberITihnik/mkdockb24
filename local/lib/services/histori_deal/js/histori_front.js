
/**
 * detail DealPanel
 * Creating a history of customer
 * requests in the request card
 */

var url = window.location.href.split('/crm/deal/details/');

if(url.length > 1 ){
    (function(){
        setTimeout(panel_history,  1500);
    })(jQuery);
}

function panel_history(){
    let object = $('.crm-entity-widget-inner > div:nth-child(2) > div.crm-entity-widget-client-block > div > div.crm-entity-widget-client-box-name-container > div > a').attr('href');
    if(object !== undefined){
        let panelFilter = $('#timeline-filter');
        let panelHistori = '<div id="panel_histori" ' +
            'class="crm-entity-stream-section crm-entity-stream-section-history">' +
            '<div class="crm-timeline__card crm-timeline__card-scope --stream-type-history --log-message">\n' +
            '\t\t<div class="crm-timeline__card_icon_container">\n' +
            '\t\t\t<div class="crm-timeline__card_icon --bg-primary --code-relation --muted"><i></i>\n' +
            '\t\t\t\t\t<div class="crm-timeline__card_icon_counter" style="display: none;"></div>\n' +
            '\t\t\t</div>\n' +
            '\t\t</div>\n' +
            '\t<div class="crm-timeline__card-top">\n' +
            '\t\t<div class="crm-timeline__card-top_info">\n' +
            '\t\t\t<div class="crm-timeline__card-top_info_left">\n' +
            '<span class="histori_text_hieder crm-timeline__card-title --light">📖 История обращений <span class="submit-spinner submit-spinner_hide"></span></span> <span' +
            ' class="clikerHistori"></span>' +

            '\t\t\t</div>\n' +
            '\t\t\t<div class="crm-timeline__card-body">\n' +
            '\t\t\t\t<div class="crm-timeline__card-container">\n' +
            '\t\t\t\t\t<div class="crm-timeline__card-container_block">\n' +
            '\t\t\t \n' +
            '\t\t\t\t\t</div>\n' +
            '\t\t\t\t</div>\n' +
            '\t\t\t</div>\n' +
            '\t\t</div>\n' +
            '\t</div>\n' +
            '</div>' +
            '</div>';
        panelFilter.before(panelHistori);
        $('.histori_text_hieder').on('click', function (){
            //  console.log(object);
            let arObject = object.split('/crm/company/details/');
            arObject = arObject[1].split('/');
            arObject = arObject[0]
            console.log(arObject);
            histori_list(arObject);

        });
    }
}

function histori_list(object){
    histori_ajax(object);
}

function histori_ajax(object){
    $('.submit-spinner').removeClass('submit-spinner_hide');
    BX.ajax.get(
        '/local/lib/services/histori_deal/history_request.php?object='+object+'&TOKEN=Y',
        {
            async: false,
        },
        function (data) {
            let jsonHistori = JSON.parse(data);
            console.log('jsonHistori ' +jsonHistori);

            let PanelHistoriList = '<div class="panel_histori_list"><ul>';
            let indicator = '';

            $.each(jsonHistori,function(index,value){
                let theme = value['THEME']['NAME'];
                if(theme === 'N' || theme === undefined){
                    theme = 'Тема не указана';
                }
                console.log(theme);
                let HistoriTask = '';
                if(value['TASK']['ID']){
                    HistoriTask = '<a href="/company/personal/user/'+value['PERSONAL']['ID']+'/tasks/task/view/'+value['TASK']['ID']+'/">Задача №'+value['TASK']['ID']+' '+value['TASK']['TITLE']+'</a><br/><br/>';
                }
                let textBacOffisa = '';
                if(value['UF_CRM_1615535331993']){
                    textBacOffisa = value['UF_CRM_1615535331993'];
                }
                let textBlockBacOffice ='';
                if(textBacOffisa || HistoriTask){
                    textBlockBacOffice = '<div class="textBacoffisBlock">'+HistoriTask+textBacOffisa+'</div>';
                    PanelHistoriList += '<li><a href="/crm/deal/details/'+value['ID']+'/">Номер обращения: №<b>'+value['ID']+'</b>, дата обращения: <b>'+value['DATE_CREATE']+'</b>, Тема: '+theme+' </a> <span class="BacoffisBlock"></span> '+textBlockBacOffice+'</li>';
                }else{
                    PanelHistoriList += '<li><a href="/crm/deal/details/'+value['ID']+'/">Номер обращения: №'+value['ID']+', дата обращения: '+value['DATE_CREATE']+', Тема: '+theme+' </a>  '+textBlockBacOffice+'</li>';
                }

            });
            '</ul>' +
            '</div>';

            $('#panel_histori > div > div.crm-timeline__card-top > div > div.crm-timeline__card-body > div > div').html(PanelHistoriList);
            $('.clikerHistori').css({
                'display': 'block',
            });
            $('.submit-spinner').addClass('submit-spinner_hide');
            $('.BacoffisBlock').on('click', function () {
                console.log("click")
                $(this).next('.textBacoffisBlock').toggle();
            });
            $('.clikerHistori').on('click', function () {
                $('.panel_histori_list').toggle();

            });

        }
    );
}