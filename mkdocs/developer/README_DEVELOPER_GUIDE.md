# 📖 Руководство для разработчика: Куда и какую документацию добавлять

Это руководство поможет вам правильно организовать документацию вашего кода в проекте. Выберите тип вашей задачи и следуйте инструкциям ниже.

---

## 🗂️ Структура папок документации

Вся документация хранится в папке `/mkdocs/`. Для разработчиков предназначена папка `/mkdocs/developer/`, которая разделена на следующие категории:

```
mkdocs/developer/
├── modules/           # Документация модулей Bitrix
├── component/         # Документация компонентов
├── activities/        # Документация активностей бизнес-процессов
├── js/                # Документация JavaScript-скриптов
├── dev-journal/       # Журнал инцидентов и правок техподдержки
├── legacy-hardcode/   # Реестр технического долга и хардкода
├── upgrade-bx/        # Журнал обновлений ядра Bitrix
└── resources/         # Полезные ссылки и ресурсы команды
```

---

## 📦 1. Модули Bitrix (`modules/`)

**Для чего:** Документирование кастомных и модифицированных модулей Bitrix Framework.

### Куда добавлять файлы:

| Тип модуля | Папка | Пример пути |
| :--- | :--- | :--- |
| **Стандартные модули ядра** (которые вы модифицируете) | `modules/bitrix/` | `mkdocs/developer/modules/bitrix/sale_order.md` |
| **Кастомные модули** (ваша разработка) | `modules/custom/` | `mkdocs/developer/modules/custom/my_custom_module.md` |
| **Решения из Маркетплейса** | `modules/marketplace/` | `mkdocs/developer/modules/marketplace/solution_name.md` |

### Какой шаблон использовать:
Используйте шаблон: [`modules/sample/sample_template_documentation.md`](mkdocs/developer/modules/sample/sample_template_documentation.md)

### Что должно быть в документации модуля:
- Идентификация проекта (ЗНИ, команда, ссылки на ТЗ)
- Происхождение модуля (кастомный / модифицированный / сторонний)
- Структура файлов модуля
- API методы, события, агенты
- Зависимости (таблицы БД, инфоблоки, внешние сервисы)
- Инструкция по установке и настройке
- Доступы и ключи безопасности

---

## 🔧 2. Компоненты Bitrix (`component/`)

**Для чего:** Документирование кастомных компонентов и переопределений стандартных компонентов.

### Куда добавлять файлы:

| Тип компонента | Папка | Пример пути |
| :--- | :--- | :--- |
| **Стандартные компоненты ядра** (переопределения) | `component/bitrix/` | `mkdocs/developer/component/bitrix/news_detail.md` |
| **Кастомные компоненты** (ваша разработка) | `component/custom/` | `mkdocs/developer/component/custom/my_component.md` |

### Какой шаблон использовать:
Используйте шаблон: [`component/sample/sample_template_documentation.md`](mkdocs/developer/component/sample/sample_template_documentation.md)

### Что должно быть в документации компонента:
- Название компонента и номер ЗНИ
- Тип компонента (кастомный / модифицированный)
- Структура файлов компонента (`.description.php`, `.parameters.php`, `class.php`)
- Параметры компонента для визуального редактора
- Примеры подключения компонента
- Диаграммы действий (ссылка на `analyst/ZNI/.../diagrams.md`)

---

## ⚙️ 3. Активности бизнес-процессов (`activities/`)

**Для чего:** Документирование кастомных активностей для бизнес-процессов Bitrix24.

### Куда добавлять файлы:

| Тип активности | Папка | Пример пути |
| :--- | :--- | :--- |
| **Стандартные активности ядра** | `activities/bitrix/` | `mkdocs/developer/activities/bitrix/setinfo.md` |
| **Кастомные активности** (ваша разработка) | `activities/custom/` | `mkdocs/developer/activities/custom/my_activity.md` |

### Какой шаблон использовать:
Используйте шаблон: [`activities/sample_template_documentation.md`](mkdocs/developer/activities/sample_template_documentation.md)

### Что должно быть в документации активности:
- Тип активности (Action / Condition / Wait / EventDriven)
- Входные и выходные параметры
- Методы выполнения (`Execute()`, `OnEvent()`)
- Интеграция с другими активностями и бизнес-процессами
- Требования к правам доступа

---

## 🌐 4. JavaScript-скрипты (`js/`)

**Для чего:** Документирование клиентских скриптов в `local/js/`.

### Куда добавлять файлы:

| Тип скрипта | Папка | Пример пути |
| :--- | :--- | :--- |
| **Документация по конкретным работам** | `js/works/` | `mkdocs/developer/js/works/ecit23432.md` |
| **Шаблоны и примеры** | `js/sample/` | `mkdocs/developer/js/sample/my_script.md` |

### Какой шаблон использовать:
Используйте шаблон: [`js/sample/sample_js_script_documentation.md`](mkdocs/developer/js/sample/sample_js_script_documentation.md)

### Что должно быть в документации JS:
- Используемые Bitrix Extensions (`main.core`, `ui.ajax`, etc.)
- Событийная модель (кастомные события BX)
- Взаимодействие с бэкендом (AJAX endpoints, REST API)
- Зависимости (npm-пакеты, CSS-фреймворки)
- Вопросы безопасности (XSS, CSRF, валидация)

---

## 🐛 5. Журнал инцидентов (`dev-journal/`)

**Для чего:** Фиксация мелких и средних правок, багфиксов, доработок по техподдержке.

### Куда добавлять файлы:
- **Папка:** `dev-journal/works/`
- **Именование файла:** `YYYY-MM-DD_краткое-описание.md`
- **Пример:** `mkdocs/developer/dev-journal/works/2026-02-05_fix-crm-cache.md`

### Какой шаблон использовать:
Используйте шаблон: [`dev-journal/sample/sample_dev-journal_documentation.md`](mkdocs/developer/dev-journal/sample/sample_dev-journal_documentation.md)

### Что должно быть в записи журнала:
- Дата обнаружения и решения
- Приоритет (Critical / High / Medium / Low)
- Описание проблемы и ожидаемое поведение
- Root Cause Analysis (корневая причина)
- Описание решения и изменённые файлы
- Связь с компонентом/модулем (если есть)

---

## ⚠️ 6. Технический долг (`legacy-hardcode/`)

**Для чего:** Фиксация участков кода с нарушениями архитектурных норм, которые невозможно устранить сразу.

### Куда добавлять файлы:
- **Папка:** `legacy-hardcode/`
- **Именование файла:** `[тип]_[краткое-описание].md`
- **Примеры:**
  - `mkdocs/developer/legacy-hardcode/sql_CrmDealHelper_direct_query.md`
  - `mkdocs/developer/legacy-hardcode/hardcode_catalog_prices.md`

### Какой шаблон использовать:
Используйте шаблон: [`legacy-hardcode/sample_legacy-hardcode_documentation.md`](mkdocs/developer/legacy-hardcode/sample_legacy-hardcode_documentation.md)

### Что должно быть в записи:
- Тип проблемы (SQL / Хардкод / Устаревший API / Нарушение архитектуры)
- Критичность (P0-P3)
- Локация кода (файл:строка или класс::метод)
- Почему это проблема (риски безопасности, производительности)
- Почему нельзя исправить прямо сейчас
- План устранения рефакторинга

---

## 🔄 7. Обновления Bitrix (`upgrade-bx/`)

**Для чего:** Документировании обновлений ядра Bitrix24 (Runbook + Post-Mortem).

### Куда добавлять файлы:
- **Папка:** `upgrade-bx/`
- **Именование файла:** `YYYY-MM-DD_v[версия]_[описание].md`
- **Пример:** `mkdocs/developer/upgrade-bx/2026-03-15_v24.200_update_crm.md`

### Какой шаблон использовать:
Используйте шаблон: [`upgrade-bx/sample_upgrade-bx.md`](mkdocs/developer/upgrade-bx/sample_upgrade-bx.md)

### Что должно быть в записи:
- Версия ядра (старая → новая)
- Checklist этапов обновления (Pre/Post-update)
- Список сломанного функционала (ЗНИ, тикеты)
- Несовместимости кастомного кода
- План отката (Rollback Plan)

---

## 🔗 8. Ресурсы и ссылки (`resources/`)

**Для чего:** Централизованный реестр ссылок, доступов, инструментов команды.

### Куда добавлять файлы:
- **Папка:** `resources/`
- **Пример:** `mkdocs/developer/resources/integrations.md`

### Что можно добавлять:
- Ссылки на внешние API и документацию
- Доступы к стендам и базам данных
- Контакты ответственных лиц
- Инструменты разработчика

---

## 📊 Сводная таблица выбора папки

| Что вы документируете? | Папка назначения | Шаблон |
| :--- | :--- | :--- |
| **Модуль Bitrix** (новый или изменённый) | `modules/custom/` или `modules/bitrix/` | `modules/sample/sample_template_documentation.md` |
| **Компонент Bitrix** | `component/custom/` или `component/bitrix/` | `component/sample/sample_template_documentation.md` |
| **Активность БП** | `activities/custom/` или `activities/bitrix/` | `activities/sample_template_documentation.md` |
| **JavaScript-скрипт** | `js/works/` или `js/sample/` | `js/sample/sample_js_script_documentation.md` |
| **Багфикс / правка техподдержки** | `dev-journal/works/` | `dev-journal/sample/sample_dev-journal_documentation.md` |
| **Технический долг / хардкод** | `legacy-hardcode/` | `legacy-hardcode/sample_legacy-hardcode_documentation.md` |
| **Обновление ядра Bitrix** | `upgrade-bx/` | `upgrade-bx/sample_upgrade-bx.md` |
| **Полезные ссылки / доступы** | `resources/` | `resources/sample_resources.md` |

---

## ✅ Чек-лист перед коммитом

1. [ ] Выбран правильный раздел документации
2. [ ] Использован соответствующий шаблон
3. [ ] Заполнены все обязательные поля шаблона
4. [ ] Добавлены ссылки на связанные документы (ЗНИ, ТЗ, диаграммы)
5. [ ] Проверена орфография и форматирование Markdown
6. [ ] Файл назван по соглашению (если указано в разделе)
7. [ ] Сборка документации проходит успешно:
    ```bash
    docker-compose run docs mkdocs build --strict
    ```

---

## 🔍 Примеры заполнения

### Пример 1: Новый кастомный модуль
```
📁 Путь: mkdocs/developer/modules/custom/crm_integration_1c.md
📋 Шаблон: modules/sample/sample_template_documentation.md
📝 Содержание: Описание интеграции CRM с 1С, API методы, таблицы БД
```

### Пример 2: Багфикс в техподдержке
```
📁 Путь: mkdocs/developer/dev-journal/works/2026-02-05_fix-duplicate-deals.md
📋 Шаблон: dev-journal/sample/sample_dev-journal_documentation.md
📝 Содержание: Описание проблемы дублирования сделок, диагностика, решение
```

### Пример 3: Технический долг
```
📁 Путь: mkdocs/developer/legacy-hardcode/sql_direct_deal_query.md
📋 Шаблон: legacy-hardcode/sample_legacy-hardcode_documentation.md
📝 Содержание: Прямой SQL-запрос в CrmDealHelper, план рефакторинга
```

---

## ❓ Часто задаваемые вопросы

**Q: Что если моя задача не подходит ни под одну категорию?**  
A: Создайте файл в `resources/` или обсудите с Tech Lead создание нового раздела.

**Q: Нужно ли создавать документацию для каждой мелкой правки?**  
A: Для мелких правок используйте `dev-journal/`. Для крупного функционала — соответствующий раздел (модули, компоненты).

**Q: Как связать документацию разработки с ТЗ аналитика?**  
A: В разделе "Идентификация проекта" указывайте ссылку на `mkdocs/analyst/ZNI/[номер_зни]/tz.md`.

**Q: Можно ли хранить несколько документов в одном файле?**  
A: Не рекомендуется. Один файл = одна сущность (модуль, компонент, инцидент).

---

*Документ актуален для команды разработки Битрикс CRM УЭС © 2026*
