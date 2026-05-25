/**
 * zni 1318051
 **
 **
 * 1.1.2
 * UF_CRM_1611753219852
 */

//write your code here
//ui-entity-section ui-entity-section-control-edit-mode



let params = new URLSearchParams(document.location.search);
let geturl = params.get('category_id');


if(geturl ==='1'){

    (function(){
        setTimeout(hintWait, 5000);
    })(jQuery);

}

function loger(name='logger', p) {
    console.log('%c '+name+' > ', 'Background: #f58e0f; color: #fff;', p);
}

function hintWait(){

    loger('3 сек');
    $('.ui-entity-section-control-edit-mode').prepend('<span class="stop_send_zni"></span>');
    let p1 = 'UF_CRM_1611753219852';
    if(document.querySelector("[data-cid='"+p1+"']")){
        console.log(document.querySelector("[data-cid='"+p1+"']"));
        let nameFild_p1 = 'Экономия денежных средств по расчетам инициатора ЗНИ в руб. за месяц';
        let nameLabel_p1 = $("[data-cid='"+p1+"'] .ui-entity-editor-block-title-text");
        nameLabel_p1.text(nameFild_p1);
        let span_p1 = document.createElement('span');
        let span_p1_text = '<span class="info_hint_click">?</span><span class="info_hint_up">Обязательно должен' +
            ' быть' +
            ' заполнен один из эффектов ЗНИ в' +
            ' полях: Экономия/' +
            ' Сокращение трудозатрат/ Риск/ Штраф»</span>';
        span_p1.className = "info_hint";
        span_p1.innerHTML = span_p1_text;
        // window.onload = () => {}
        // document.querySelector("[data-cid='"+p1+"'] .ui-entity-editor-block-title-text").append(span_p1);

        nameLabel_p1.append(span_p1);
        $("[data-cid='"+p1+"'] .info_hint").hover( function () {
                $("[data-cid='"+p1+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p1+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );

    }
    /**
     * 1.13
     * UF_CRM_1611753285416
     */
    let p2 = 'UF_CRM_1611753285416';
    if(document.querySelector("[data-cid='"+p2+"']")){
        let nameLabel_p2 =  $("[data-cid='"+p2+"'] .ui-entity-editor-block-title-text");
        let span_p2 = document.createElement('span');
        let span_p2_text = '<span class="info_hint_click">?</span><span class="info_hint_up">Обязательно должен' +
            ' быть' +
            ' заполнен один из эффектов ЗНИ в' +
            ' полях: Экономия/' +
            ' Сокращение трудозатрат/ Риск/ Штраф»</span>';
        span_p2.className = "info_hint";
        span_p2.innerHTML = span_p2_text;
        nameLabel_p2.append(span_p2);
        $("[data-cid='"+p2+"'] .info_hint").hover( function () {
                $("[data-cid='"+p2+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p2+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.4
     * UF_CRM_1620295295360
     */
    let p3 = 'UF_CRM_1620295295360';
    if(document.querySelector("[data-cid='"+p3+"']")){
        let nameLabel_p3 =  $("[data-cid='"+p3+"'] .ui-entity-editor-block-title-text");
        let span_p3 = document.createElement('span');
        let span_p3_text = '<span class="info_hint_click">?</span><span class="info_hint_up">По мнению инициатора</span>';
        span_p3.className = "info_hint";
        span_p3.innerHTML = span_p3_text;
        nameLabel_p3.append(span_p3);
        $("[data-cid='"+p3+"'] .info_hint").hover( function () {
                $("[data-cid='"+p3+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p3+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.7
     * UF_CRM_1614773192
     */

    let p4 = 'UF_CRM_1614773192';
    if(document.querySelector("[data-cid='"+p4+"']")){
        let nameLabel_p4 =  $("[data-cid='"+p4+"'] .ui-entity-editor-block-title-text");
        let span_p4 = document.createElement('span');
        let span_p4_text = '<span class="info_hint_click">?</span><span class="info_hint_up">Потенциальный риск (не являющийся штрафом) в случае отказа от изменений. Обязательно должен быть заполнен один из эффектов ЗНИ в полях: Экономия/ Сокращение трудозатрат/ Риск/ Штраф</span>';
        span_p4.className = "info_hint";
        span_p4.innerHTML = span_p4_text;
        nameLabel_p4.append(span_p4);
        $("[data-cid='"+p4+"'] .info_hint").hover( function () {
                $("[data-cid='"+p4+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p4+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.8
     * UF_CRM_1611764133038
     */

    let p5 = 'UF_CRM_1611764133038';
    if(document.querySelector("[data-cid='"+p5+"']")){
        let nameLabel_p5 =  $("[data-cid='"+p5+"'] .ui-entity-editor-block-title-text");
        let span_p5 = document.createElement('span');
        let span_p5_text = '<span class="info_hint_click">?</span><span class="info_hint_up">Указывается в случае отсутствия альтернативного решения. Субъективная оценка инициатора, диапазон значения от 0 до 100%</span>';
        span_p5.className = "info_hint";
        span_p5.innerHTML = span_p5_text;
        nameLabel_p5.append(span_p5);
        $("[data-cid='"+p5+"'] .info_hint").hover( function () {
                $("[data-cid='"+p5+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p5+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.9
     * UF_CRM_1611764162692
     */

    let p6 = 'UF_CRM_1611764162692';
    if(document.querySelector("[data-cid='"+p6+"']")){
        let nameFild_p6 = 'Описание риска';
        let nameLabel_p6 =  $("[data-cid='"+p6+"'] .ui-entity-editor-block-title-text");
        nameLabel_p6.text(nameFild_p6);
        let span_p6 = document.createElement('span');
        let span_p6_text = '<span class="info_hint_click">?</span><span class="info_hint_up hint_hignt">-административная ответственность;<br/>' +
            '-получение исковых требований со стороны потребителя;<br/>' +
            '-отказ во взыскании задолженности в судебном порядке;<br/>' +
            '-уголовная ответственность;<br/>' +
            '-прочие риски, указать какие именно<br/></span>';
        span_p6.className = "info_hint";
        span_p6.innerHTML = span_p6_text;
        nameLabel_p6.append(span_p6);
        $("[data-cid='"+p6+"'] .info_hint").hover( function () {
                $("[data-cid='"+p6+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p6+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.10
     * UF_CRM_1614774974
     */
    let p7 = 'UF_CRM_1614774974';
    if(document.querySelector("[data-cid='"+p7+"']")){
        let nameFild_p7 = 'Основание для оформления ЗНИ';
        let nameLabel_p7 =  $("[data-cid='"+p7+"'] .ui-entity-editor-block-title-text");
        nameLabel_p7.text(nameFild_p7);


        //  $('[data-cid="UF_CRM_1614773448"]').hide();
        //  $('[data-cid="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').hide();
        // $('[data-cid="UF_CRM_PROPERTY_PROCHIE_SANKTSII"]').hide();


    }

    /**
     * 1.1.11
     * UF_CRM_1614773448
     */

    let p8 = 'UF_CRM_1614773448';
    if(document.querySelector("[data-cid='"+p8+"']")){
        let nameLabel_p8 =  $("[data-cid='"+p8+"'] .ui-entity-editor-block-title-text");
        let span_p8 = document.createElement('span');
        let span_p8_text = '<span class="info_hint_click">?</span><span class="info_hint_up" style="height: 50px;">Потенциальный риск в виде' +
            ' штрафа в случае отказа от изменений. Обязательно должен быть заполнен один из эффектов ЗНИ в полях: Экономия/ Сокращение трудозатрат/ Риск/ Штраф</span>';
        span_p8.className = "info_hint";
        span_p8.innerHTML = span_p8_text;
        nameLabel_p8.append(span_p8);
        $("[data-cid='"+p8+"'] .info_hint").hover( function () {
                $("[data-cid='"+p8+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p8+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.12
     * UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_
     */

    let p9 = 'UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_';
    if(document.querySelector("[data-cid='"+p9+"']")){
        let nameLabel_p9 =  $("[data-cid='"+p9+"'] .ui-entity-editor-block-title-text");
        let span_p9 = document.createElement('span');
        let span_p9_text = '<span class="info_hint_click">?</span><span class="info_hint_up" style="height:' +
            ' 50px;">Субъективная оценка инициатора, диапазон значения от 0 до 50%</span>';
        span_p9.className = "info_hint";
        span_p9.innerHTML = span_p9_text;
        nameLabel_p9.append(span_p9);
        $("[data-cid='"+p9+"'] .info_hint").hover( function () {
                $("[data-cid='"+p9+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p9+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.13
     * UF_CRM_PROPERTY_PROCHIE_SANKTSII
     */
    let p10 = 'UF_CRM_PROPERTY_PROCHIE_SANKTSII';
    if(document.querySelector("[data-cid='"+p10+"']")){
        let nameLabel_p10 =  $("[data-cid='"+p10+"'] .ui-entity-editor-block-title-text");
        let span_p10 = document.createElement('span');
        let span_p10_text = '<span class="info_hint_click">?</span><span class="info_hint_up" style="height:' +
            ' 30px;">Основание для применения штрафа в случае отказа от изменений.</span>';
        span_p10.className = "info_hint";
        span_p10.innerHTML = span_p10_text;
        nameLabel_p10.append(span_p10);
        $("[data-cid='"+p10+"'] .info_hint").hover( function () {
                $("[data-cid='"+p10+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p10+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }



    /**
     * 1.1.14
     * UF_CRM_1621195564
     */
    let p11 = 'UF_CRM_1621195564';
    if(document.querySelector("[data-cid='"+p11+"']")){

        let nameFild_p11 = 'Важность';
        let nameLabel_p11 = $("[data-cid='"+p11+"'] .ui-entity-editor-block-title-text");
        nameLabel_p11.text(nameFild_p11);

        //  let nameLabel_p1 =  $("[data-cid='"+p11+"'] .ui-entity-editor-block-title-text");
        let span_p11 = document.createElement('span');
        let span_p11_text = '<span class="info_hint_click">?</span><span class="info_hint_up" >Если Иницитором выбрано значение «Критичный» или «Приоритетный», то обязательно должно быть заполнены поля:<br/>' +
            'Обоснование срочности;<br/>' +
            'Срок исполнения – желаемая дата завершения работ.</span>';
        span_p11.className = "info_hint";
        span_p11.innerHTML = span_p11_text;
        nameLabel_p11.append(span_p11);
        $("[data-cid='"+p11+"'] .info_hint").hover( function () {
                $("[data-cid='"+p11+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p11+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * 1.1.15
     * UF_CRM_PROPERTY_OPISANIE_BIZNES_PROTSESSA_
     */

    let p13 = 'UF_CRM_PROPERTY_OPISANIE_BIZNES_PROTSESSA_';
    if(document.querySelector("[data-cid='"+p13+"']")){
        let nameLabel_p13 =  $("[data-cid='"+p13+"'] .ui-entity-editor-block-title-text");
        let span_p13 = document.createElement('span');
        let span_p13_text = '<span class="info_hint_click">?</span><span class="info_hint_up" style="height:' +
            ' 50px;">Детальное описание ЗНИ приложите отдельным файлом в поле «Файлы к ЗНИ»</span>';
        span_p13.className = "info_hint";
        span_p13.innerHTML = span_p13_text;
        nameLabel_p13.append(span_p13);
        $("[data-cid='"+p13+"'] .info_hint").hover( function () {
                $("[data-cid='"+p13+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p13+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }
    /**
     * 1.1.16
     * UF_CRM_1635133842625 Сохранение трудозатрат
     */

    let p14 = 'UF_CRM_1635133842625';
    if(document.querySelector("[data-cid='"+p14+"']")){
        let nameLabel_p14 =  $("[data-cid='"+p14+"'] .ui-entity-editor-block-title-text");
        let span_p14 = document.createElement('span');
        let span_p14_text = '<span class="info_hint_click">?</span><span class="info_hint_up" style="' +
            '">"Да" указывается в случае, если автоматизируемая функция раньше не выполнялась и реализация ЗНИ не приведет к сокращению текущих трудозатрат, но приведет к сокращению увеличения новых трудозатрат. Например, при появлении новых требований законодательства. "Нет" указывается в случае, если сокращение трудозатрат относится к текущей деятельности и приводит к высвобождению свободного времени у сотрудников для выполнения других функций.</span>';
        span_p14.className = "info_hint";
        span_p14.innerHTML = span_p14_text;
        nameLabel_p14.append(span_p14);
        $("[data-cid='"+p14+"'] .info_hint").hover( function () {
                $("[data-cid='"+p14+"'] .info_hint_up").addClass("DisplayInlineTable");
            },
            function () {
                $("[data-cid='"+p14+"'] .info_hint_up").removeClass("DisplayInlineTable");
            }
        );
    }

    /**
     * Прочие
     основания
     */
    let p12 = 'UF_CRM_1689333010077';
    let p12_cid = $('[data-cid="'+p12+'"]');
    if(document.querySelector('[data-cid="'+p12+'"]')){
        p12_cid.hide();
    }
    /************************
     * change
     **
     **
     * p1
     */

    $("[data-cid='"+p1+"'] input[name='"+p1+"']").on('change', function (e) {
        verifyFormFilds(this);
    });

    /**
     * p2
     */

    $("[data-cid='"+p2+"'] input[name='"+p2+"']").on('change', function (e) {
        verifyFormFilds(this);
        verifyEffects();
    });
    /**
     * p4
     */

    $("[data-cid='"+p4+"'] input[name='"+p4+"']").on('change', function (e) {
        verifyFormFilds(this);
        verifyEffects();
        if(this.value.length > 0){
            //  console.log($("[data-cid='"+p5+"'] input[name='"+p5+"']").val().length)
            if($("[data-cid='"+p5+"'] input[name='"+p5+"']").val().length === 0){
                $("[data-cid='"+p5+"'] input[name='"+p5+"']").css('border', '1px solid red');
                $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
            }


        }
        if(this.value.length === 0){
            $("[data-cid='"+p5+"'] input[name='"+p5+"']").css('border', '');
            $('.stop_send_zni').removeClass('zapolny_p5');
        }
    });
    /**
     * p5
     */
    $("[data-cid='"+p5+"'] input[name='"+p5+"']").on('change', function (e) {

        let input_p5_val =  parseInt($(this).val());
        console.log(input_p5_val);
        let input_p5 = $("[data-cid='"+p5+"']").find("input[name='"+p5+"']");
        if(input_p5_val >=0 && input_p5_val <= 100){

            /*   input_p9.css({
                   'border': '1px solid rgb(44 153 9)',
                   'box-shadow': '0px 0px 7px 3px #e0e5ff'
               });*/
            $("[data-cid='"+p5+"'] input[name='"+p5+"']").css('border', '1px solid green');
            $('.stop_send_zni').removeClass('zapolny_p5');
            $('.stop_send_zni').hide();
        }else if(input_p5_val > 100){
            input_p5.css({
                'border': '1px solid rgb(231, 3, 3)',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });

            input_p5.after("<span class='val_p9'>Значение не должно превышать 100</span>");
            $("[data-cid='"+p5+"'] .val_p9").show();
            $('.stop_send_zni').css('display','inline');
            setTimeout(function() {
                $("[data-cid='"+p5+"'] .val_p9").hide();
                $("[data-cid='"+p5+"'] .val_p9").remove();
            }, 5000);

        }
    });

    /**
     * p7
     */
    let select_p7 = $("[data-cid='"+p7+"'] select[name='"+p7+"']");
    let straf = $('[data-cid="UF_CRM_1614773448"]');
    let strafVeroyatnost = $('[data-cid="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]');
    let prochie = $('[data-cid="UF_CRM_PROPERTY_PROCHIE_SANKTSII"]');
    let prochieVal = $('input[name="UF_CRM_PROPERTY_PROCHIE_SANKTSII"]');

    let p12_val = $('[data-cid="'+p12+'"] input[name="'+p12+'"]');// прочие основания

    straf.find('input[name="UF_CRM_1614773448"]').on('change keyup paste', function () {

        $(this).on('keyup', function () {
            console.log(this.value)
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    strafVeroyatnost.find('input[name="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').on('change keyup paste', function () {

        $(this).on('keyup', function () {
            console.log(this.value)
            this.value = this.value.replace(/[^0-9]/g, '');
        });
    });

    select_p7.on('change', function (e) {
        //verifyFormFilds(this);
        verifyEffects();
        var selected_p7 =  $(this).val();

        console.log(selected_p7);
        if(selected_p7 === '234' ){ //законодательство
            $('.stop_send_zni').css('display','inline');
            straf.show();
            strafVeroyatnost.show();
            // prochie.hide();
            straf.find('input[name="UF_CRM_1614773448"]').css({
                'border': '1px solid rgb(239 5 5)',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });

            prochieVal.css({
                'border': '1px solid rgb(239 5 5)', //red
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });

            //UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_
            strafVeroyatnost.find('input[name="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').css({
                // 'border': '1px solid #0f639f',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });
            /**
             * straf change
             */
            straf.find('input[name="UF_CRM_1614773448"]').on('change keyup paste', function () {


                $(this).on('keyup', function(){
                    console.log(this.value)
                    this.value = this.value.replace(/[^0-9]/g, '');
                });

                strafVeroyatnost.find('input[name="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').css({
                    // 'border': '',
                    //  'box-shadow': ''
                });
                $(this).css({
                    'border': '1px solid rgb(44, 153, 9)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff',

                });



                prochieVal.css({
                    'border': '1px solid rgb(44, 153, 9)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff',

                });

                if(prochieVal.val().length < 2 &&  straf.find('input[name="UF_CRM_1614773448"]').val().length < 1){
                    loger('UF_CRM_1614773448', straf.find('input[name="UF_CRM_1614773448"]').val().length)
                    loger('prochieVal', prochieVal.val().length)
                    $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    straf.find('input[name="UF_CRM_1614773448"]').css({
                        'border': '1px solid rgb(239 5 5)',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });

                    prochieVal.css({
                        'border': '1px solid rgb(239 5 5)',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });
                }
            });
            strafVeroyatnost.find('input[name="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').on('change', function () {
                straf.find('input[name="UF_CRM_1614773448"]').css({
                    // 'border': '',
                    // 'box-shadow': ''
                });

            });

            //UF_CRM_PROPERTY_PROCHIE_SANKTSII
            /**
             * prochie osnovaniya change
             */
            prochieVal.on('change keyup paste', function () {
                straf.find('input[name="UF_CRM_1614773448"]').css({
                    'border': '1px solid #c4c7cc',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });

                prochieVal.css({
                    'border': '1px solid rgb(44, 153, 9)', // green
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');

                if(prochieVal.val().length < 2 &&  straf.find('input[name="UF_CRM_1614773448"]').val().length < 1){
                    loger('UF_CRM_1614773448', straf.find('input[name="UF_CRM_1614773448"]').val().length)
                    loger('prochieVal', prochieVal.val().length)
                    $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    straf.find('input[name="UF_CRM_1614773448"]').css({
                        'border': '1px solid rgb(239 5 5)',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });

                    prochieVal.css({
                        'border': '1px solid rgb(239 5 5)', // red
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });
                }
            });

            p12_val.val('');
            p12_cid.hide();

        }
        else if(selected_p7 === '235'){ //прочие
            prochie.show();
            // straf.hide();
            // strafVeroyatnost.hide();
            prochie.find('input[name="UF_CRM_PROPERTY_PROCHIE_SANKTSII"]').css({
                'border': '1px solid #0f639f',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });

            p12_cid.show();
            $('.stop_send_zni').css('display','inline');
            p12_cid.find('input[name="'+p12+'"]').css({
                'border': '1px solid rgb(239 5 5)',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });

            p12_cid.find('input[name="'+p12+'"]').on("change keyup paste", function () {


                if($(this).val().length > 1){
                    console.log($(this).val().length);
                    p12_val.css({
                        'border': '1px solid rgb(15, 99, 159)',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });

                    $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');

                }else{
                    console.log($(this).val().length);
                    p12_val.css({
                        'border': '1px solid #0f639f',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });
                    $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                }
            });


        }
        else{
            //  straf.hide();
            //  strafVeroyatnost.hide();
            // prochie.hide();
            straf.find('input[name="UF_CRM_1614773448"]').css({
                'border': '',
                'box-shadow': ''
            });

            //UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_
            strafVeroyatnost.find('input[name="UF_CRM_PROPERTY_VEROYATNOST_POLUCHIT_SHTRAF_"]').css({
                'border': '',
                'box-shadow': ''
            });
            prochieVal.css({
                'border': '',
                'box-shadow': ''
            });
            prochie.find('input[name="UF_CRM_PROPERTY_PROCHIE_SANKTSII"]').css({
                'border': '',
                'box-shadow': ''
            });
            p12_val.val('');
            p12_cid.hide();

            $('.stop_send_zni').removeClass('zapolny_p5');
            $('.stop_send_zni').css('display','none');
        }

    });



    /**
     * p8
     */

    $("[data-cid='"+p8+"'] input[name='"+p8+"']").on('change', function (e) {

        let input_p8 = $("[data-cid='"+p8+"']").find("input[name='"+p8+"']");

        let input_p9 = $("[data-cid='"+p9+"'] input[name='"+p9+"']");


        if(input_p8.val() !==''){
            if(input_p9.val().length === 0){
                if(input_p8.length > 0){
                    input_p9.css({
                        'border': '1px solid rgb(231 3 3)',
                        'box-shadow': '0px 0px 7px 3px #e0e5ff'
                    });
                    $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                }
            }
            verifyFormFilds(this);
        }else{
            console.log(input_p8.val());
            input_p9.css({
                'border': '1px solid #c4c7cc',
                'box-shadow': 'none'
            });
            input_p9.val('');
            $('.stop_send_zni').removeClass('zapolny_p5');
            $('.stop_send_zni').css('display','none');
            setTimeout( function () {


                    if($("[data-cid='"+p7+"'] select[name='"+p7+"'] option:selected").val() === "629"){

                        $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                        $('input[name="UF_CRM_1614773448"] ').css({
                            'border': 'none',
                        });
                        $('input[name="UF_CRM_1614773448"] ').css({
                            'border': '1px solid rgb(253 43 10)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff',
                            //'background': '#ff6a5b',
                            //'color': '#000'
                        });

                        console.log(p7);
                    }
                }
                , 500);
        }




        //verifyFormFilds(this);
    });

    /**
     * p9
     */

    $("[data-cid='"+p9+"'] input[name='"+p9+"']").on('change', function (e) {
        let input_p9 = $("[data-cid='"+p9+"']").find("input[name='"+p9+"']");
        console.log(input_p9);
        if(input_p9.length > 0){
            let input_p9_val =  parseInt($(this).val());
            console.log(input_p9_val);
            if(input_p9_val >=0 && input_p9_val <= 50){

                input_p9.css({
                    'border': '1px solid rgb(44 153 9)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                $('.stop_send_zni').removeClass('zapolny_p5');
                $('.stop_send_zni').hide();
            }else if(input_p9_val > 50){
                input_p9.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });

                input_p9.after("<span class='val_p9'>Значение не должно превышать 50</span>");
                $("[data-cid='"+p9+"'] .val_p9").show();
                $('.stop_send_zni').css('display','inline');
                setTimeout(function() {
                    $("[data-cid='"+p9+"'] .val_p9").hide();
                    $("[data-cid='"+p9+"'] .val_p9").remove();
                }, 5000);
            }else if(isNaN(input_p9_val) === true){
                input_p9.after("<span class='val_p9'>Это значение должно быть указано от 0 до 50</span>");
                $('.stop_send_zni').css('display','inline');
                input_p9.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                setTimeout(function() {
                    $("[data-cid='"+p9+"'] .val_p9").hide();
                    $("[data-cid='"+p9+"'] .val_p9").remove();
                }, 5000);
            }
        }
    });

    /**
     * p11
     *
     */

    let select_p11 = $("[data-cid='"+p11+"'] select[name='"+p11+"']");
    let select_p11_hint = $("[data-cid='"+p11+"'] .ui-entity-editor-content-block");
    console.log(document.querySelector("[data-cid='"+p11+"'] select[name='"+p11+"']"));
    select_p11.on('change paste keyup', function (e) {
        //  document.querySelector("[data-cid='"+p11+"'] select[name='"+p11+"']").addEventListener('change',(e)=>{
        var selected_p11 = $(this).val();
        console.log(selected_p11);
        var hint_p11_text = '';
        let block_p11_hint = $("[data-cid='"+p11+"'] .ui-entity-editor-content-block .hint_p11_text");
        let text_srochno = $("[data-cid='UF_CRM_1621195609'] textarea[name=UF_CRM_1621195609]");
        let dateTextVibor = $('input[name="UF_CRM_1621195620"]');

        switch (selected_p11) {

            case '214': // критичный
                block_p11_hint.remove();
                hint_p11_text = '<div class="hint_p11_text">Устранение нарушений, приводящих к прерыванию процесса, влекущих за собой риски неисполнения требований законодательства, органов власти и приводящих к искажению целевых результатов процесса. Развитие сервиса, приводящее к исполнению приоритетных, ключевых направлений общества, либо к значительному экономическому эффекту</div>';
                select_p11_hint.append(hint_p11_text);
                /**
                 * UF_CRM_1621195609
                 */
                text_srochno.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                dateTextVibor.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                text_srochno.val('');
                dateTextVibor.val('');
                $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                // verifyFilds(text_srochno);
                text_srochno.on("change keyup paste", function() {
                    loger('text_srochno', text_srochno.val().length)
                    loger('dateTextVibor', dateTextVibor.val().length)

                    if(text_srochno.val().length > 5){
                        setTimeout( function () {
                            text_srochno.css({
                                'border': '1px solid rgb(46 189 20)',
                                'box-shadow': '0px 0px 7px 3px #e0e5ff'
                            });
                        }, 500);

                    }else{
                        text_srochno.css({
                            'border': '1px solid rgb(231, 3, 3)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                        $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    }
                    if( dateTextVibor.val().length > 5 &&  text_srochno.val().length > 5){
                        // verifyFilds(text_srochno);
                        $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');

                    }
                });
                dateTextVibor.on("change keyup paste", function() {

                    if( dateTextVibor.val().length > 5){
                        dateTextVibor.css({
                            'border': '1px solid rgb(46 189 20)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                    }else{
                        dateTextVibor.css({
                            'border': '1px solid rgb(231, 3, 3)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                        $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    }
                    if( dateTextVibor.val().length > 5 &&  text_srochno.val().length > 5){
                        $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');
                        // verifyFilds(dateTextVibor);
                    }
                });

                console.log(selected_p11);
                break;
            case '215': // приоритетный
                block_p11_hint.remove();
                hint_p11_text = '<div class="hint_p11_text" style="height: 100px">Оптимизация бизнес-процессов. Формирование отчетности, устранение нарушений, не приводящих к прерыванию процесса, не влекущих за собой риски неисполнения требований законодательства, органов власти и приводящих к искажению целевых результатов процесса. Развитие сервиса, приводящее к исполнению текущих направлений общества, либо к значительному экономическому эффекту</div>';
                select_p11_hint.append(hint_p11_text);
                /**
                 * UF_CRM_1621195609
                 */
                text_srochno.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                dateTextVibor.css({
                    'border': '1px solid rgb(231, 3, 3)',
                    'box-shadow': '0px 0px 7px 3px #e0e5ff'
                });
                text_srochno.val('');
                dateTextVibor.val('');

                $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');

                text_srochno.on("change keyup paste", function() {
                    loger('text_srochno', text_srochno.val().length)
                    loger('dateTextVibor', dateTextVibor.val().length)

                    if(text_srochno.val().length > 5){
                        setTimeout( function () {
                            text_srochno.css({
                                'border': '1px solid rgb(46 189 20)',
                                'box-shadow': '0px 0px 7px 3px #e0e5ff'
                            });
                        }, 500);

                    }else{
                        text_srochno.css({
                            'border': '1px solid rgb(231, 3, 3)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                        $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    }
                    if( dateTextVibor.val().length > 5 &&  text_srochno.val().length > 5){
                        // verifyFilds(text_srochno);
                        $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');

                    }
                });
                dateTextVibor.on("change keyup paste", function() {

                    if( dateTextVibor.val().length > 5){
                        dateTextVibor.css({
                            'border': '1px solid rgb(46 189 20)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                    }else{
                        dateTextVibor.css({
                            'border': '1px solid rgb(231, 3, 3)',
                            'box-shadow': '0px 0px 7px 3px #e0e5ff'
                        });
                        $('.stop_send_zni').css('display','inline').addClass('zapolny_p5');
                    }
                    if( dateTextVibor.val().length > 5 &&  text_srochno.val().length > 5){
                        $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');
                        // verifyFilds(dateTextVibor);
                    }
                });

                break;
            case '665':
                block_p11_hint.remove();
                hint_p11_text = '<div class="hint_p11_text" style="height: 30px">Общие основания </div>';
                select_p11_hint.append(hint_p11_text);
                text_srochno.removeAttr('style');
                text_srochno.val('Отсутствует');
                dateTextVibor.val('');
                dateTextVibor.removeAttr('style');
                $('.stop_send_zni').removeClass('zapolny_p5').css('display','none');
                break;
            default:
                block_p11_hint.remove();
                text_srochno.removeAttr('style');
                text_srochno.val('Отсутствует');
                console.log(selected_p11);
        }
    });

    const RequredFields = [
        // 'UF_CRM_1614328010',
        'UF_CRM_PROPERTY_TIPY_DOKUMENTA_ZNI',
        'UF_CRM_1613722228802',
        //'UF_CRM_1620297330',
        'UF_CRM_PROPERTY_OPISANIE_BIZNES_PROTSESSA_'
    ];

    $('.crm-detail-page').on("change paste", function() {
        verifyEffects();
        // Добавляем обработчики событий для динамической проверки
        RequredFields.forEach(fieldName => {
            console.log(fieldName);
            const fields = document.querySelectorAll('[name="'+fieldName+'"]');
            fields.forEach(field => {
                // Проверка при изменении
                field.addEventListener('change', function() {
                    console.log(fieldName);
                    validateField(this);
                });
                console.log(field.tagName);
                // Для текстовых полей - проверка при вводе
                if (field.tagName === 'INPUT' || field.tagName === 'TEXTAREA') {
                    field.addEventListener('change', function() {
                        if (this.classList.contains('invalid-field')) {
                            console.log(field);
                            validateField(this);

                        }
                    });
                }
            });
        });
    });

// Проверка при отправке формы
    const form = document.querySelector('form[name="deal_0_details_editor_form"]');
    if (form) {
        form.addEventListener('change', function(e) {
            if (!validateForm(RequredFields)) {
                e.preventDefault();
                $('.stop_send_zni').css('display','inline');
                // Прокрутка к первому ошибочному полю
                const firstError = document.querySelector('.invalid-field');
                if (firstError) {
                    firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstError.focus();
                }
            }
        });
    }

}



// Функция для проверки и подсветки поля
function validateField(field) {
    let isValid = true;

    if (field.tagName === 'SELECT') {
        isValid = field.value !== '' && field.selectedIndex !== 0;
    } else {

        isValid = field.value.trim() !== '';
    }
    console.log('field', field.type);
    if (!isValid) {
        $('.stop_send_zni').css('display','inline');
        if(field.type === 'hidden'){

            field.closest('.ui-entity-editor-content-block').classList.add('invalid-field');
        }else{


            field.classList.add('invalid-field');
        }


        // Добавляем сообщение об ошибке, если его нет
        let errorMsg = field.nextElementSibling;
        if (!errorMsg || !errorMsg.classList.contains('error-message')) {
            errorMsg = document.createElement('div');
            errorMsg.className = 'error-message';
            if(field.type === 'hidden'){
                $('[data-cid="'+field.name+'"] > .ui-entity-editor-content-block').children('.error-message').remove();
                console.log('nextSibling', field.nextSibling);
                field.closest('.ui-entity-editor-content-block').append(errorMsg);
            }else{
                field.parentNode.insertBefore(errorMsg, field.nextSibling);
            }

        }
        errorMsg.textContent = 'Обязательное поле';

    } else {
        $('.stop_send_zni').hide();
        verifyEffects();
        if(field.type === 'hidden'){
            field.closest('.ui-entity-editor-content-block').classList.remove('invalid-field');
        }else{
            field.classList.remove('invalid-field');
        }

        $('[data-cid="'+field.name+'"] > .ui-entity-editor-content-block').children('.error-message').remove();

        // Удаляем сообщение об ошибке
        const errorMsg = field.nextElementSibling;
        if (errorMsg && errorMsg.classList.contains('error-message')) {
            errorMsg.remove();
        }
    }

    return isValid;
}


// Функция проверки всех полей
function validateForm(RequredFields) {
    let isFormValid = true;

    RequredFields.forEach(fieldName => {
        // Ищем по name (может быть несколько элементов с одинаковым name)
        const fields = document.querySelectorAll(`[name="${fieldName}"]`);

        if (fields.length > 0) {
            fields.forEach(field => {
                if (!validateField(field)) {
                    isFormValid = false;
                }
            });
        } else {
            console.error(`Поле с name="${fieldName}" не найдено`);
        }
    });

    return isFormValid;
}

function verifyFilds(elem) {
    console.log(elem.value.length);
    if(elem.length < 1){
        setTimeout( function () {
            elem.css({
                'border': '1px solid rgb(231, 3, 3)',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });
            $('.stop_send_zni').css('display','inline');
        }, 500);

    }else{
        setTimeout( function () {
            elem.css({
                'border': '1px solid rgb(46 189 20)',
                'box-shadow': '0px 0px 7px 3px #e0e5ff'
            });
            // $('.stop_send_zni').hide();
        }, 500);

    }
}



function verifyEffects() {
    var vigoda = $('input[name="UF_CRM_1611753219852"]').val().length;
    var risk = $('input[name="UF_CRM_1614773192"]').val().length;
    var trudZatrat = $('input[name="UF_CRM_1611753285416"]').val().length;
    var straf = $('input[name="UF_CRM_1614773448"]').val().length;

    var vigodaVal = $('input[name="UF_CRM_1611753219852"]').val();
    vigodaVal = parseInt(vigodaVal.replace(/\|.*/, ''));

    var riskVal = $('input[name="UF_CRM_1614773192"]').val()
    riskVal = parseInt(riskVal);

    var trudZatratVal = $('input[name="UF_CRM_1611753285416"]').val();
    trudZatratVal = parseInt(trudZatratVal);

    var strafVal = $('input[name="UF_CRM_1614773448"]').val()
    strafVal = parseInt(strafVal);
    loger(riskVal);
    let textNull = 'Значение должно быть больше ноля';
    let textBlocked = 'одно из полей Экономия денежных средств по расчетам инициатора ЗНИ, Сокращение трудозатрат, Риск или Штраф должно быть заполнено';

    function logIfZero(val, fieldName) {
        if (val === 0) {
            loger(fieldName, val);
        }
    }

    if (vigoda > 0 || risk > 0 || trudZatrat > 0 || straf > 0) {
        if (!(vigodaVal >= 1) && !(riskVal >= 1) && !(trudZatratVal >= 1) && !(strafVal >= 1) ) {
            verifyGoodBlockNuul(textNull);
        } else {
            verifyGoodBlock();
        }

        if (vigodaVal >= 1) {
            verifyGoodBlock();
            loger(vigodaVal);
        }
        if (riskVal >= 1) {
            verifyGoodBlock();
        }
        if (trudZatratVal >= 1) {
            loger('trudZatratVal > 0 ', trudZatratVal);
            verifyGoodBlock();
        }
        if (strafVal >= 1) {
            verifyGoodBlock();
        }

        // Проверка и логирование значений, равных 0
        logIfZero(vigodaVal, 'vigodaVal');
        logIfZero(riskVal, 'riskVal');
        logIfZero(trudZatratVal, 'trudZatratVal');
        logIfZero(strafVal, 'strafVal');

    } else {
        verifyGoodBlockNuul(textBlocked);
    }
}

function verifyGoodBlock (){
    $(".ui-entity-section-control .val_veryfy_effect").hide();
    $(".ui-entity-section-control .val_veryfy_effect").remove();
}

function verifyGoodBlockNuul(text) {
    $('.stop_send_zni').css('display','inline');
    $(".ui-entity-section-control .val_veryfy_effect").remove();
    $('.ui-entity-section-control-edit-mode').after("<span class='val_veryfy_effect'>"+text+"</span>");

    setTimeout(function() {
        $(".ui-entity-section-control .val_veryfy_effect").hide();
        $(".ui-entity-section-control .val_veryfy_effect").remove();
    }, 5000);
}


function verifyFormFilds(elem) {
    if(elem.value.length === 0){
        $('.stop_send_zni').css('display','inline');
    }else{
        $('.stop_send_zni').hide();
    }
}


