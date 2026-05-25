function initialize_foo_crm_detail_tab(params) {
    params = params || {};

    localStorage.setItem('company', JSON.stringify(params));
    console.log( params);
    // Убедимся что тип сущности передан
    if  (!params.entity_type) {
        return;
    }

    // Убедимся что идентификатор сущности передан
    if  (!params.entity_id) {
        return;
    }

    var tabTPL = '<div class="main-buttons-item" id="tab_suscribe" data-disabled="false"' +
        ' data-class="" data-onclick=""' +
    ' data-url=""' +
        ' data-text="Рассылки" data-id="tab_suscribe" data-counter="" data-counter-id=""' +
        ' data-item="{}" data-top-menu-id="crm_scope_detail_p_company_0" title="" data-link="item1"><span' +
        ' class="main-buttons-item-link"><span class="main-buttons-item-icon"></span><span class="main-buttons-item-text">' +
        '<span class="main-buttons-item-drag-button" data-slider-ignore-autobinding="true"></span><span' +
        ' class="main-buttons-item-text-title"><span class="main-buttons-item-text-box">' +
        ' Автоинформирование<span class="main-buttons-item-menu-arrow"></span></span></span><span' +
        ' class="main-buttons-item-menu-arrow"></span><span class="main-buttons-item-edit-button" data-slider-ignore-autobinding="true"></span><span class="main-buttons-item-text-marker"></span></span><span class="main-buttons-item-counter"></span></span></div>';

    setTimeout(function() {

        $('#crm_scope_detail_custom_company_1_tab_deal').after(tabTPL);
        /**
         * <div data-tab-id="tab_relation_smart_invoice" class="crm-entity-section crm-entity-section-info crm-entity-section-above-overlay" style="display: none;">
         */
        /**
         * company_1135808_details_tabs
         */
        var tplTabe = '<div id="tab_relation_suscribe" data-tab-id="tab_relation_suscribe" class="crm-entity-section' +
            ' crm-entity-section-info crm-entity-section-above-overlay" style="display: none;"></div>'
        $('#company_'+params.entity_id+'_details_tabs').append(tplTabe);
    }, 100);




}

document.addEventListener("DOMContentLoaded", function(event) {
    $('head').append('<link rel="stylesheet" href="/bitrix/components/bitrix/main.ui.grid/templates/.default/style.min.css" type="text/css" />');
    $('head').append('<link rel="stylesheet" href="/local/oracle/css/subscribewindow.css" type="text/css" />');
    $('head').append('<script type="text/javascript" src="/local/oracle/js/tableManager.js"><script');
    $('head').append('<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" type="text/css" />');


    setTimeout(function() {

        var els = document.querySelector('[data-cid*=UF_CRM_1624979509]');
        if(els){
            if(els.querySelector('.field-item')!= null){
                var elsSend = els.querySelector('.field-item').innerText;
                localStorage.setItem('elsSend', elsSend);
            }
        }
        elsSend = localStorage.getItem('elsSend');
        var company = localStorage.getItem('company');
        company = JSON.parse(company);
 //UF_CRM_1624979509
        $(document).mouseup( function(e){ // событие клика по веб-документу
            var divtab_suscribe = $( "#tab_suscribe" ); // тут указываем ID элемента
            if ( !divtab_suscribe.is(e.target) // если клик был не по нашему блоку
                && divtab_suscribe.has(e.target).length === 0) { // и не по его дочерним элементам
                divtab_suscribe.removeClass('main-buttons-item-active'); // скрываем его

                var divtabContentSubscribe = $('[data-tab-id="tab_relation_suscribe"]');
               /* if(divtabContentSubscrib.click() ){
                    divtabContentSubscribe.show();
                    console.log(e.target);
                }else{
                    $('#company_'+company["entity_id"]+'_details_tabs').find('[data-tab-id="tab_relation_suscribe"]').hide();
                }*/
            }

        });

        $('.main-buttons-item').on('click', function () {
           var idblockTab = $(this).data('id');

           //crm-entity-section
            $('#company_'+company["entity_id"]+'_details_tabs .crm-entity-section').hide();
            $('#company_'+company["entity_id"]+'_details_tabs [data-tab-id="'+idblockTab+'"]').show();

        });

        $('#crm_scope_detail_p_company_0_main').on('click', function () {
            $(this).addClass('main-buttons-item-active');
            $('#company_'+company["entity_id"]+'_details_tabs').find('[data-tab-id="main"]').show();
            $('#company_'+company["entity_id"]+'_details_tabs').find('[data-tab-id="tab_relation_suscribe"]').hide();
        });



    $('#tab_suscribe').on('click', function () {

        $('.main-buttons-inner-container').find('.main-buttons-item-active').removeClass('main-buttons-item-active');
        $(this).addClass('main-buttons-item-active');

       // BX.showWait = function () {};

        preloaderTab(company["entity_id"]);
        $('#company_'+company["entity_id"]+'_details_tabs').find('[data-tab-id]').hide();
        $('#company_'+company["entity_id"]+'_details_tabs').find('[data-tab-id="tab_relation_suscribe"]').show();
        BX.ajax.get(
            '/local/oracle/select.php?elsSend='+elsSend,
            function (data) {

                var caledarFilter = '', calendar='';
                caledarFilter = filterInform(company["entity_id"], calendar);

                table(data, company["entity_id"],null, caledarFilter);

                $('.filterCalendar').on('change', function () {
                    $('.filterSend').show();
                });

            }
        );

    });


    }, 1000);
});

function filterInform(company, calendar) {

    var caledarFilter = ''
    caledarFilter= '<div class="field-item bitrix24-default-theme" style="width: 250px; float: left;' +
        ' margin-right: 15px;">';
    caledarFilter += '<span class="menu-item-block menu-calendar"><span' +
        ' style="padding-top: 15px;" class="menu-item-icon"></span></span><input class="filterCalendar" type="text" value="'+calendar+'" name="date"' +
        ' onclick="BX.calendar({node: this, field: this, bTime: false});" placeholder="выбрать дату">';

   /* caledarFilter +='<div class="field-item bitrix24-default-theme" style="width: 150px; float: left;' +
        ' margin-right: 15px;">';
    caledarFilter +='<select id="channel" name="channel">';
    caledarFilter +='<option value="" disabled selected>источник</option>';
    caledarFilter +='<option value="мессенджеры">мессенджеры</option>';
    caledarFilter +='<option value="робот">робот</option>';
    caledarFilter +='<option value="фальшиск">фальшиск</option>';
    caledarFilter +='<option value="email">email</option>';
    caledarFilter +='<option value="информписьмо">информписьмо</option>';
    caledarFilter +='<option value="личный кабинет">личный кабинет</option>';
    caledarFilter +='<option value="оператор">оператор</option>';
    caledarFilter +='</select>';
    caledarFilter +='</div>';*/
    caledarFilter +='<button class="filterSend ui-btn ui-btn-success" data-company="'+company+'" >фильтр</button>';
    caledarFilter +='</div>'
    caledarFilter +='<div class="ui-icon ui-icon-file ui-icon-file-xls excel-export-link" style="width: 4%;' +
        ' position:' +
        ' absolute; right: 10%"><i></i><span class="down_exel"></span></div><span id="exportCsv"></span>';
    return  caledarFilter;
}


function table(data, company, calendar='', caledarFilter) {

    var companyF = localStorage.getItem('company');
    companyF = JSON.parse(companyF);
    console.log(companyF);
    if(company === undefined){
        company = companyF["entity_id"];
    }
   // company = companyF["entity_id"];
   // console.log(company);

    var dataTable = '';

    if(calendar === 'undefined'){
        calendar = '';
    }

    if(data === 'N'){
        dataTable = ' <div class="crm-entity-stream-section-content" style="margin: 20px 0;"><div' +
            ' class="crm-entity-stream-content-event"><div class="crm-entity-stream-content-detail">Нет данных</div></div></div>';
    }else{

        var resData = JSON.parse(data);
        var tplHeadTable = '<div class="main-grid-cell-inner"><span' +
            ' class="main-grid-cell-head-container"><span class="main-grid-head-title">';
        var tplHeadTable2 = '</span></span></div>';

        dataTable = '<div class="tableInformData">' +
            '<table id="table-autoinform" class="main-grid-table table-autoinform">' +
            '<thead class="main-grid-header">' +
            '<tr class="main-grid-row-head">' +
            //'<th class="main-grid-cell-head main-grid-cell-left">' + tplHeadTable+ 'ЛС' +tplHeadTable2+ '</th>' +
            // '<th class="main-grid-cell-head main-grid-cell-left">'+ tplHeadTable+ 'ACC_CODE'
            // +tplHeadTable2+ '</th>'+
            '<th class="main-grid-cell-head main-grid-cell-left ">' + tplHeadTable+ 'Источник' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left ">' + tplHeadTable+ 'Дата' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left disableSort">'+ tplHeadTable+ 'ЕЛС' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left disableSort">' + tplHeadTable+ 'Email' +tplHeadTable2+ '</th>' +
          //  '<th class="main-grid-cell-head main-grid-cell-left">' + tplHeadTable+ 'LS' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left disableSort">' + tplHeadTable+ 'Сообщение' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left ">' + tplHeadTable+ 'Телефон' +tplHeadTable2+ '</th>' +
            '<th class="main-grid-cell-head main-grid-cell-left ">' + tplHeadTable+ 'Результат' +tplHeadTable2+ '</th>' +
            '</tr></thead><tbody>';

        var vblocktpl = '<div class="main-grid-cell-inner"><span class="main-grid-cell-content"><span class="fields string field-wrap"><span class="fields string field-item">';
        var vblocktpl2 ='</span></span></span></div>';
        resData.forEach(function(item, i, arr) {
          //  console.log(item);
            if(item['ACCT_ID']){
                dataTable += '<tr>';
              //  dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl +
                //  (item['ACCT_ID']!==null ?item['ACCT_ID']: '-')+ vblocktpl2+'</td>';
                // dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl
                // +item['ACC_CODE']+ vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['CHANNEL']!==null ? item['CHANNEL']: '-') + vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['DAT']!==null ? item['DAT']: '-')+ vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['ELS_NKR']!==null ? item['ELS_NKR']: '-')+ vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['EMAIL']!==null ?item['EMAIL']: '-')+ vblocktpl2+'</td>';
              //  dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['LS']!==null ?
                //  item['LS'] : '-')+ vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['MESSAGE_TEXT']!==null ? item['MESSAGE_TEXT']: '-') + vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">' +vblocktpl + (item['PHONE']!==null ? item['PHONE']: '-') + vblocktpl2+'</td>';
                dataTable +=   '<td class="main-grid-cell main-grid-cell-left">'+vblocktpl  + (item['RESULT_ROW']!==null ? item['RESULT_ROW']: '-')+ vblocktpl2+'</td>';
                dataTable += '</tr>';
            }

        });
        dataTable += '</tbody></table></table></div>';



        /* if(!resData['deal']['CONTACT_ID']){
             BX.rest.callMethod("crm.deal.update", { id: SECTION_VISIBILITY.dealID, fields: { "CONTACT_ID": resData['contact']['ID'] } });
         }*/
    }

     $('#company_'+company+'_details_tabs div[data-tab-id=tab_relation_suscribe]').html(caledarFilter + dataTable).show();
    $('#company_' + company + '_details_tabs .crm-entity-section').find('.loader').remove();

    $('.table-autoinform').tablemanager({
        firstSort: [[2,1],[6,0],[7,'asc']],
        appendFilterby: true,
        disableFilterBy: [2]

    });

    //excel-export-link
    $('.excel-export-link').on('click', function () {
       // console.log('excel-export-link');
        var tableExport = $('.table-autoinform').clone();
        tableExport.find('tr[style="display: none;"]').remove();

        var htmlBody={};
         htmlBody['htmlBody']= '<table>'+tableExport.html()+'</table>';
       // htmlBody =  window.btoa(unescape(encodeURIComponent(htmlBody)));
        BX.ajax.post(
            '/local/oracle/excel.php',
            htmlBody,
            function (data) {

               // $('.down_exel').html('<a href="'+data+'">скачать</a>');
                window.location.href = data;

            }
        );
    });

    exportCsvTableInform();

    $('.filterSend').on('click', function () {
        var calendar = $('.filterCalendar').val();
        var elsSend =localStorage.getItem('elsSend');
        var channel = $('#channel option:selected').val();
         console.log(elsSend);
        preloaderTab(company );
        BX.ajax.get(
            '/local/oracle/select.php?elsSend='+elsSend+'&dateSend='+calendar, //+'&channel='+channel
            function (data) {

                caledarFilter = filterInform(company, calendar);

                table(data, company, calendar, caledarFilter);
                if(calendar) {
                    $('.filterSend').show();
                }
            });
    });


}

function exportCsvTableInform() {
    const toCsv = function (table) {
        // Query all rows
        const rows = table.querySelectorAll('tr[style="display: table-row;"]');

        return [].slice
            .call(rows)
            .map(function (row) {
                // Query all cells
                const cells = row.querySelectorAll('td,th');
                return [].slice
                    .call(cells)
                    .map(function (cell) {
                        return cell.textContent;
                    })
                    .join(';');
            })
            .join('\n');
    };

    const download = function (text, fileName) {
        const link = document.createElement('a');


        link.setAttribute('href', `data:text/csv;charset=utf-8,${encodeURIComponent(text)}`);
        link.setAttribute('download', fileName);

        link.style.display = 'none';
        document.body.appendChild(link);

        link.click();

        document.body.removeChild(link);
    };

    const table = document.getElementById('table-autoinform');
    const exportBtn = document.getElementById('exportCsv');

    exportBtn.addEventListener('click', function () {
        // Export to csv
        const csv = toCsv(table);
        var datetime = new Date();
        // Download it
        download(csv, datetime.getTime()+'_exportCSV.csv');
    });
}

function preloaderTab(company) {
    var loader = '<div class="loader"><div class="cssload-clock"></div></div>';

    $('#company_'+company+'_details_tabs .crm-entity-section').append(loader);

}