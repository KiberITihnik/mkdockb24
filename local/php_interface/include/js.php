<?php
use Bitrix\Main;

    // Init Bitrix inside extensions
CJSCore::Init(
    [
        'bx',
        'jquery2',
        'popup',
        'sidepanel',
        'window',
    ]);

    // Array of all outside extensions
$extensions =
[
    'sections' =>
        [
            'js'  => '/local/js/tabs.js',
            'css' => '/local/css/style.css',
        ],
    'dealButtons' =>
        [
            'js'  => '/local/js/deal.js',
            'css' => '/local/css/deal.css',
        ],
    'requests' =>
        [
            'js'  => '/local/js/requests.js',
            'css' => '/local/css/requests.css',
        ],
    'datePicker' =>
        [
            'js' =>  '/local/js/datePicker.js',
            'css' => '/local/css/datePicker.css',
        ],
    'covid19' =>
        [
            'js' =>  '/local/js/covid19.js',
            'css' => '/local/css/covid19.css',
        ],
    'theme_fields' =>
        [
            'js' =>  '/local/js/theme_fields.js',
        ],
    'zni1318051' =>
        [
            'js' =>  '/local/js/zni_tabs.js',
            'css'=> '/local/css/zni_tab.css'
        ],
    'cusertypeadditionalthemeslist' =>
        [
            'js' =>  '/local/js/cusertypeadditionalthemeslist.js',
            'css' => '/local/css/cusertypeadditionalthemeslist.css',
        ],
    'cusertypestringwithlist' =>
        [
            'js' =>  '/local/js/cusertypestringwithlist.js',
        ],
    'sendmessagenodocs' =>
        [
            'js' => '/local/js/task-stage.js',
        ],
    'uploadcsv' =>
    [
        'js' => '/local/js/uploadcsv.js'
    ],
    'deletetasksystemcomments' =>
        [
            'js' => '/local/js/deleteTaskSystemComment.js',
        ],
    'histori_deal' =>
        [
            'js' => '/local/lib/services/histori_deal/js/histori_front.js',
            'css' => '/local/lib/services/histori_deal/style.css',
        ],
    'infoUmsh' =>
        [
            'js' => '/local/js/infoUmsh.js',
        ],
    'task_handler' => [
        "js" =>    "/local/js/task_handler.js",
    ],
    'modal_excel' => [
        "js" =>    "/local/js/modal_excel.js",
    ],
    'chelbit_timeline' => [
        'js' => '/local/js/timeline.js'
    ],
    'energouchetservice' => [
        'js' => '/local/js/energouchet.js',
    ],
    'update_appeal' => [
        "js" =>    "/local/js/UpdateAppeal.js",
    ],
   /* 'chibAjax' =>
        [
            'js' => '/local/js/chibAjax.js',
        ],*/
    'interdictClickStageZni' =>
        [
            'js' => '/local/js/interdictClickStageZni.js',
        ],
    'old_deadline'=>
        [
            'js' => '/local/lib/services/task_kray_srok/js/script.js',
        ],
    'dadata'=>
        [
            'js' =>'/local/js/dadata/jquery.suggestions.min.js',
            'css'=>'/local/css/suggestions.min.css'
        ],
    'dadata2'=>
        [
            'js' => '/local/js/dadata/searchAddress.js',
        ],
    'linkForFieldZni' =>
        [
            'js' => '/local/js/linkForFieldZni.js',
        ],
    'supertable' =>
        [
            'js' => '/local/js/supertable.js'
        ],
    'rossetiOutageButton' =>
        [
            'js' => '/local/js/rossetiOutageButton.js'
        ],
    'amcharts4_plugin_sunburst' =>
        [
            'js' => '/bitrix/js/main/amcharts/4.8.5/plugins/sunburst.js',
            'rel' => ['amcharts4']
        ],
    'amcharts4_plugin_forceDirected' =>
        [
            'js' => '/bitrix/js/main/amcharts/4.8.5/plugins/forceDirected.js',
            'rel' => ['amcharts4']
        ],
    'addVerifyDealCard' =>
        [
            'js' => '/local/js/verifyMultiFieldsContact/addVerifyDealCard.js',
            'css' => '/local/css/verifyMultiFieldsContact/addVerifyDealCard.min.css',
        ],
    'verifyContactAndDealCard' =>
        [
            'js' => '/local/js/verifyMultiFieldsContact/verifyContactAndDealCard.js',
            'css' => '/local/css/verifyMultiFieldsContact/verifyContactAndDealCard.min.css',
        ],
    'jstree' =>
        [
            'js' => '/local/php_interface/vendor/vakata/jstree/dist/jstree.min.js',
            'css' => '/local/php_interface/vendor/vakata/jstree/dist/themes/default/style.min.css',
        ],
    'GetMessengers' =>
        [
            'js' => '/local/js/GetMessengers.js',
            'css'=>'/local/lib/services/masengers/css/style.css'

        ],
    'quickphrases', [
            'js' => '/local/js/bit.quickphrases/script.js',
            'css' => '/local/js/bit.quickphrases/style.css'
        ],
    'taskCustomCross', [
            'js' => '/local/js/taskCustomCross.js',
        ],
    'sidePanelOverlay', [
    'css' => '/local/css/sidePanelOverlay.css'
    ]
];

    // Init all outside extensions
foreach ($extensions as $name => $extension)
{
    CJSCore::RegisterExt($name, $extension);
    CJSCore::Init([$name]);
}