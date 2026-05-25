# Документация ChibService
## Обзор
___
`ChibService`  это PHP-класс, предназначенный для обработки входящих POST-запросов и взаимодействия с 
внешним API в CRM-системе. Он обрабатывает различные типы сущностей, такие как объекты, контакты, 
сделки и задачи, и выполняет определенные действия в зависимости от типа сущности. Сервис также включает
функции ведения журнала и интегрируется с платформой Bitrix Framework.
## Использование
___
```
$postData = $_POST; // Replace with actual POST data
$chibService = new \Local\services\chib\ChibService($postData);
```
## Основные функции
___
* Обрабатывать входящие запросы: Сервис автоматически обрабатывает входящие запросы POST, содержащие идентификаторы сущностей и идентификаторы типов.
* Взаимодействие с сущностями: В зависимости от типа сущности (объект, контакт, сделка, задача) сервис взаимодействует с ними по-разному, извлекая и обновляя соответствующую информацию.
* Интеграция с внешним API: Для определенных типов объектов сервис взаимодействует с внешним API (демонстрируется `ChibIntegration` классом).
* Ведение журнала: Все операции и ошибки регистрируются в файле в `/local/log/services/chib/` каталоге для целей отладки и ведения записей.
## Описание метода
___
* `processRequest($postData)`: Основной метод обработки входящих данных из `local/lib/ajax/chipController.php`.
* `processObject($entityId)`: Обрабатывает объекты.
* `processContactsAndDeals($typeId, $entityId)`: Обрабатывает контакты и сделки.
* `processTask($entityId)`: Обрабатывает задачи.
* `postCurlJson($response, $objectId, $valueLS)`: Обрабатывает ответ JSON от внешнего API из `local/lib/Integrations/ChIB/ChibIntegration.php`.
* `postEmailOrPhoneByObject($contactValue, $objectId, $type, $valueLS)`: Обновляет контакты с помощью электронной почты или информации о телефоне.
* `processContactsWithoutAddress($objectId)`: Обрабатывает контакты без если пришел ответ от ЧИБ без реквизтов контакта.
* `updateContactFields($contactId)`: Обновляет поля email/phone контакта.
* `handleUpdateResult($updateResult, $contactId)`: Обрабатывает результат операции обновления контакта.
* `createContactIfNotExists($objectId, $contactValue)`: Создает новый контакт, если он не существует.

## Дерево выполнение методов

``` tree
processRequest($postData)
│
├── processObject($entityId)
│   │
│   └── (new ChibIntegration)->postCurlChib($valueLS, $objectId);
│          │
│          └── (new ChibService)->postCurlJson($response);
│                ├── postEmailOrPhoneByObject($emails, $phones, $objectId, $valueLS);
│                │     ├── updateLsField($valueLS, $foundContactIds);
│                │     └── createContactIfNotExists($emails, $cleanedPhones, $objectId, $valueLS);
│                │
│                └── processContactsWithoutAddress($objectId);
│                     │
│                     └──updateContactEmailField($contactId);
│
├── processContactsAndDeals($typeId, $entityId)  аналогично processObject
│   
└── processTask($entityId) аналогично processObject
    
```
___
## Константы
___

Класс определяет несколько констант, используемых для идентификации типа сущности (объект, контакт, сделка, задача) и других конкретных значений, необходимых для обработки.

КОНСТАНТА | ТИП | ОПИСАНИЕ
------------ |----| -------------
TYPE_OBJECT | INT | Тип Обьект
TYPE_CONTACT | INT | Тип Контакт
TYPE_DEAL | INT| Тип Обращение
TYPE_TASK | INT | Тип Задача
PHONE | STRING | 'PHONE'
EMAIL | STRING | 'EMAIL'
COMPANY_FIELD_CODE_YSLUGI | STRING | Значениее Поля "Код услуги" в карточке Обьекта
CONTACT_FIELD_ID_CN | STRING | Поле "ID ЦН" в карточке Контакта