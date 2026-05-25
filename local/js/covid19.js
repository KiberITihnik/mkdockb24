var Covid19 = BX.namespace("Covid19");

Covid19.hi = function () {
    console.log("привет ковид JS");
}

var nums = "";
var nums_procent = "";

Covid19.addSidebarBlock = function () {
    
            /* ------------------------- получаем элементы списка ------------------------ */
    
                    let params = {
                        'IBLOCK_TYPE_ID': 'lists', //Тип инфоблока (группа инфоблоков)
                        'IBLOCK_ID': '56', //код инфоблока, IBLOCK_ID
                    };
                    
                    BX.rest.callMethod(
                        'lists.element.get',
                        params,
                        function(result) { //Вызов метода для получения элементов инфоблока
                            if (result.error())
                            alert(`Error:${result.error()}`); //alert
                            else
                            nums = result.data()[0]["NAME"];
                            nums_procent = Object.values(result.data()[0]["PROPERTY_170"])[0];
                        
                            var sidebar = BX.findChild(BX("sidebar"), {"tag" : "div", "class" : "sidebar-pulse-block"});
                            console.log(sidebar);
                                
                            var covidBlock = BX.create({
                                    tag:'div',
                                        props: {className: "sidebar-pulse-block",
                                                id: "pulse_open_btn",
                                                style: "background-color: red;"},
                                    children: [
                                        BX.create({
                                                tag:'table',
                                                props:{className: "sidebar-pulse-table"},
                                                children: [
                                                    BX.create({
                                                            tag:'tbody',
                                                                children: [
                                                                    BX.create({
                                                                            tag:'tr',
                                                                            children: [
                                                                                BX.create({
                                                                                    tag:'td',
                                                                                    props:{className: "sidebar-pulse-cell-l"},
                                                                                    children: [
                                                                                            BX.create({
                                                                                                    tag:'div',
                                                                                                        props: {className: "sidebar-pulse-text"},
                                                                                                        text:'Иммунизация'
                                                                                                }),
                                                                                            BX.create({
                                                                                                    tag:'div',
                                                                                                        props: {className: "sidebar-pulse-text"},
                                                                                                        text:'персонала'
                                                                                                }),
                                                                                            ]
                                                                                }),
                                                                                BX.create({
                                                                                    tag:'td',
                                                                                    props:{className: "sidebar-pulse-cell-r"},
                                                                                    children: [
                                                                                        BX.create({
                                                                                            tag:'div',
                                                                                            props: {className: "sidebar-pulse-nums"},
                                                                                            children: [
                                                                                                BX.create({
                                                                                                    tag:'div',
                                                                                                    props: {className: "sidebar-pulse-counter",
                                                                                                            style: "color: red;"},
                                                                                                    children: [
                                                                                                        BX.create({
                                                                                                            tag:'span',
                                                                                                            props: {id: "pulse-cnt"},
                                                                                                            text: nums
                                                                                                        }),
                                                                                                        BX.create({
                                                                                                            tag:'div',
                                                                                                            props: {className: "sidebar-pulse-counter-line"},
                                                                                                        }),
                                                                                                    ]
                                                                                                }),
                                                                                                BX.create({
                                                                                                    tag:'div',
                                                                                                    props: {className: "sidebar-pulse-percent",
                                                                                                            style: "color: red;"},
                                                                                                    children: [
                                                                                                        BX.create({
                                                                                                            tag:'span',
                                                                                                            props: {id: "pulse-rate"},
                                                                                                            text: nums_procent
                                                                                                        }),
                                                                                                        BX.create({
                                                                                                            tag:'span',
                                                                                                            props: {className: "sidebar-pulse-percent-icon"},
                                                                                                            text:'%'
                                                                                                        }),
                                                                                                        BX.create({
                                                                                                            tag:'div',
                                                                                                            props: {className: "sidebar-pulse-percent-bg"},
                                                                                                        }),
                                                                                                    ]
                                                                                                }),
                                                                                            ]
                                                                                    }),
                                                                                ]
                                                                            }),
                                                                        ]
                                                                }),
                                                                ]
                                                    }),
                                                ]
                                        }),
                                    ]
                            });    
                            BX.insertAfter(covidBlock, sidebar);
                        
                        }
                    );
}