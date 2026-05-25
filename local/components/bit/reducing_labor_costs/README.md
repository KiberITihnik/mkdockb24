# Создать инфоблок "Список подразделений"

Название: Список подразделений

Свойства:
- Название: П/П | Число | Обязательный | Код: P_P
- Название: Родитель | Число | Обязательный | Код: PARENT_ID

# Создать инфоблок "Сокращение трудозатрат"

Название: Сокращение трудозатрат

Символьный код API: RLC

Свойства:
- Название: Подразделение | Привязка к разделам(Списки->Список подразделений) | Обязательный | Код: DIVISION
- Название: Плановое сокращение трудозатрат в месяц (чел/часы) | Число | Обязательный | Код: PLAN_RLC
- Название: Факт сокращения трудозатрат в месяц от инициатора (чел/часы) | Число | Не обязательный | Код: FACT_RLC
- Название: Факт сокращения трудозатрат в месяц от HR (чел/часы) | Число | Не обязательный | Код: HR_FACT_RLC
- Название: ЗНИ (Сделка) | Привязка к элементам CRM(Доступная сущность: Сделка) | Обязательный | Код: DEAL

# Заполнение данными

Список подразделений:

Добавляем раздел с нужным именем.

Пример:
- Управление по коммуникациям
- Управление бизнес-планирования и тарифообразования
- Управление финансовых операций


Указываем параметры в файле \local\components\bit\reducing_labor_costs\class.php в функции getOptions();


Добавить в файл \local\php_interface\init.php
```
\Bitrix\Main\EventManager::getInstance()->addEventHandler(
    'crm',
    'onEntityDetailsTabsInitialized',
    static function (\Bitrix\Main\Event $event) {
        $tabs = $event->getParameter('tabs');
        $entityTypeID = $event->getParameter('entityTypeID');
        if ($entityTypeID == \CCrmOwnerType::Deal) {
            $tabs[] = [
                'id' => 'tab_rlc',
                'name' => 'Сокращение трудозатрат',
                'html' => 'Загрузка...',
                'loader' => [
                    'serviceUrl' => '/local/components/bit/reducing_labor_costs/lazyload.ajax.php?site=' . SITE_ID . '&sessid=' . bitrix_sessid(),
                    'componentData' => [
                        'ENTITY_ID' => $event->getParameter('entityID'),
                    ],
                ]
            ];
        }
        return new \Bitrix\Main\EventResult(\Bitrix\Main\EventResult::SUCCESS, [
            'tabs' => $tabs,
        ]);
    }
);
```

Создать скрытое поле для флага выставления заполнения сокращение трудозатрат.
Создать поле ID задания для закрытия автоматически.
Создать поле проверки для заполнения Фактического времени инициатором.
Создать поле UF_HR_FACT "Распределение HR"