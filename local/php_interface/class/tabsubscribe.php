<?php
Bitrix\Main\EventManager::getInstance()->addEventHandler(
    'crm',
    'onEntityDetailsTabsInitialized',
    static function(\Bitrix\Main\Event $event) {

        // Проверим является ли страница детальной карточкой CRM через функционал роутинга компонентов
        $engine = new \CComponentEngine();
        $page = $engine->guessComponentPath(
            '/crm/',
            ['detail' => '#entity_type#/details/#entity_id#/'],
            $variables
        );


        // Если страница не является детальной карточкой CRM прервем выполенение
        if ($page !== 'detail') {
            return;
        }

        // Проверим валидность типа сущности
       // $allowTypes = ['lead', 'deal', 'contact', 'company'];
        $allowTypes = ['company'];
        $variables['entity_type'] = strtolower($variables['entity_type']);
        if (!in_array($variables['entity_type'], $allowTypes, true)) {
            return;
        }


        $tabs = $event->getParameter('tabs');
        $companyID = $event->getParameter('entityID');



      /*  $tabs[] = [
            'id' => 'tab_subscribe',  // ID вкладки
            'name' => 'Рассылки', // Наименование вкладки
            'entityID'=>$companyID,
           // 'html' => '<div style="color: green">Загрузка данных...</div>',
            'loader' => [
                'serviceUrl' => '/local/oracle/select.php', // Адрес на который будет делаться запрос при первом показе вкладки
                // Параметры которые будут отправлены в ajax запросе, параметры передаются в массиве PARAMS
                'componentData' => [
                    'template'=>'.default',
                    //'id' => $companyID,
                    'params'=>array(
                        'TAB_ID'=>'tab_subscribe',
                        'ENTITY_ID'=>$companyID,
                        'ENTITY_TYPE_NAME'=>'COMPANY',
                    )
                ],
            ]
        ];

        sendMail($tabs);

        return new \Bitrix\Main\EventResult(\Bitrix\Main\EventResult::SUCCESS, [
            'tabs' => $tabs,
        ]);
*/

        $assetManager = \Bitrix\Main\Page\Asset::getInstance();

        // Подключаем js файл
        $assetManager->addJs('/local/oracle/js/app.js');

        // Подготовим параметры функции
        $jsParams = \Bitrix\Main\Web\Json::encode(
            $variables,
            JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE
        );

        // Инициализируем добавление таба
        $assetManager->addString('
        <script>
        BX.ready(function () {
            if (typeof initialize_foo_crm_detail_tab === "function") {
                initialize_foo_crm_detail_tab('.$jsParams.');
            }
        });
        </script>
    ');

    }
);

