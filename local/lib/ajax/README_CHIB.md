# Документация по интеграции с ЧИБ
## Обзор
___
В интеграции используются два POST запроса, сначала раз в сутки отрабатывает cron получая по запросу к ЧИБ
токен авторизации, далее отправляется запрос при открытии карточки: задача, контакт, обьект, сделка.
Полученные данные обрабатываюся.

___
Подробное описание ТЗ находится на диске битрикс. Файл: ЗНИ ЧИБ №1866457

## Запросы
___
### Тестовый https://bitrixc91.uralsbyt.ru/

* `https://test-lkextended.billing74.ru:8443/Account`
* `https://test-lkextended.billing74.ru:8443/Account/contacts`

#### логин : LK_UES        пароль : 1234

### Прод https://intranet.uralsbyt.ru/
* `https://lkextended.billing74.ru/Account`
* `https://lkextended.billing74.ru/Account/contacts`
#### логин : LK_UES        пароль : djil1#k_1k!

## Основные файлы
___
* `local/js/chibAjax.js`
* `local/lib/ajax/chipController.php`
* `local/lib/Integrations/Chib/ChibIntegration.php`
* `local/lib/services/chib/ChibService.php`
* `local/php_interface/include/js.php`
* `local/php_interface/include/autoloadclass.php`
* `local/php_interface/cron/runChibIntegration.php`

## Лицевые Счета для тестового битрикс91
___
- 7004066621
- 7004066622
- 7004066623
- 7004066624
- 7004093020
- 7004093110
- 7004093230
- 7004066625
- 7004066627
- 7004066628
- 7004066630
- 7004066631
- 7004066632
- 7004066633
- 7004066634