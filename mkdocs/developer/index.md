---
title: Центр разработки
description: Главная страница технического раздела документации Bitrix24
hide:
  - navigation # Скрываем левое меню для чистоты восприятия главной страницы раздела
  - toc        # Скрываем правое оглавление
---

# 💻 Центр разработки UES Bitrix

Добро пожаловать в техническую документацию команды разработки. Здесь собраны стандарты, шаблоны и описание архитектуры проектов на базе **Bitrix Framework**.

!!! info "📖 Новым разработчикам"
    Начните с **[Руководства по документации](README_DEVELOPER_GUIDE.md)** — там описано, в какие папки добавлять файлы и какой шаблон использовать для вашего типа задачи.

<div class="grid cards" markdown>

-   :material-package-variant:{ .lg .middle } __Модули__
    ---
    Описание кастомных модулей (`bitrix/modules`), их API, событий и агентов.

    *   [Структура модуля](modules/bitrix/)
    *   [Шаблон документации](modules/custom/template.md)

    [:octicons-arrow-right-24: Перейти к модулям](modules/)

-   :material-code-tags:{ .lg .middle } __Компоненты__
    ---
    Разработка и переопределение компонентов (`bitrix/components`).

    *   [Кастомные компоненты](component/custom/)
    *   [Переопределения ядра](component/bitrix/)

    [:octicons-arrow-right-24: Перейти к компонентам](component/)

-   :material-language-javascript:{ .lg .middle } __JS и Frontend__
    ---
    Клиентская логика, Vue.js интеграции, работа с BX.ajax и REST API.

    [:octicons-arrow-right-24: Перейти к JS](js/)

-   :material-robot-happy:{ .lg .middle } __Активности BP__
    ---
    Кастомные активности для бизнес-процессов Bitrix24.

    [:octicons-arrow-right-24: Перейти к активностям](activities/)

-   :material-bug:{ .lg .middle } __Журнал инцидентов__
    ---
    Post-mortem анализ багов, решения сложных кейсов и техподдержка.

    [:octicons-arrow-right-24: Открыть журнал](dev-journal/)

-   :material-history:{ .lg .middle } __Legacy-код__
    ---
    Реестр технического долга, "костылей" и план по рефакторингу.

    [:octicons-arrow-right-24: Смотреть legacy](legacy-hardcode/)

</div>

---

## 🚀 Возможности нашей документации

Мы используем **Material for MkDocs** для создания удобной базы знаний. Ниже примеры того, как оформлять контент.

### 1. Вкладки кода (Tabs)
Идеально для показа примеров на разных языках или сравнения "Было / Стало".

=== "PHP (D7)"
```
=== "PHP (D7)"
    ```php
    use Bitrix\Main\Context;

    $request = Context::getCurrent()->getRequest();
    $id = $request->get('ID');
    
    if ($id) {
        // Логика получения данных
    }
    ```

=== "JavaScript (Vue 3)"
    ```javascript
    import { ref } from 'vue';

    const taskId = ref(null);

    const fetchTask = async () => {
        const response = await fetch(`/rest/task.item.get.json?id=${taskId.value}`);
        return await response.json();
    };
    ```

=== "SQL (MySQL)"
    ```sql
    SELECT ID, TITLE
    FROM b_task_item
    WHERE CREATED_BY = 1
    AND ACTIVE = 'Y';
    ```
```

### 2. Сворачиваемые блоки (Admonitions)
Используй их для заметок, предупреждений или скрытия деталей реализации.

!!! note "Стандарты кодирования"
Мы придерживаемся PSR-12 для PHP и ESLint Standard для JavaScript.
Все новые модули должны иметь покрытие тестами не менее 80%.

!!! warning "Внимание: Legacy"
При работе со старыми компонентами (`component.php`) избегайте использования глобальных переменных `$USER` и `$APPLICATION` напрямую. Используйте контекст запроса.

??? tip "Как добавить новый раздел?"
1. Создайте папку в `mkdocs/developer/`.
2. Добавьте файл `index.md`.
3. Обновите навигацию в `mkdocs.yml`.
4. Готово! Сайт обновится автоматически.

### 3. Диаграммы (Mermaid & PlantUML)
Мы поддерживаем рендеринг диаграмм прямо из кода.

#### Пример C4 Component Diagram (Mermaid)
```mermaid
C4Component
    title Component Diagram: Интеграция с 1C

    Container_Boundary(c1, "Bitrix24") {
        Component(comp1, "Custom Module", "PHP", "Обработка заказов")
        ComponentDb(db1, "MySQL", "Database", "Хранение транзакций")
    }

    Container_Boundary(c2, "External") {
        System_Ext(1c, "1C:Enterprise", "Учетная система")
    }

    Rel(comp1, db1, "Reads/Writes", "SQL")
    Rel_Back(1c, comp1, "REST API", "JSON/XML")
```

### 4. Карточки с иконками
Используем эмодзи или Material Icons для визуальной навигации (как в меню выше).

<div class="grid cards" markdown>
-   :material-database: __База данных__
    — Схемы таблиц, ORM D7, миграции.
-   :material-server: __Сервер__
    — Настройки Nginx, PHP-FPM, очереди.
</div>

### 5. Подсветка изменений в коде
Можно показывать диффы прямо в документации.

```diff
public function executeComponent()
{
-   $this->arResult['ITEMS'] = CIBlockElement::GetList([], ['IBLOCK_ID' => $this->arParams['IBLOCK_ID']]);
+   $items = IblockElementTable::getList([
+       'filter' => ['IBLOCK_ID' => $this->arParams['IBLOCK_ID']],
+       'select' => ['ID', 'NAME', 'PREVIEW_TEXT']
+   ])->fetchAll();
+   $this->arResult['ITEMS'] = $items;
}
```

---

## 📚 Полезные ссылки

*   [Официальная документация Bitrix D7](https://dev.1c-bitrix.ru/api_d7/)
*   [Документация Material for MkDocs](https://squidfunk.github.io/mkdocs-material/)
*   [GitLab Repository](https://gitlab.uralsbyt.ru/ues-bitrix/bitrix24/crm)

!!! success "Готов начать?"
Выберите раздел выше или воспользуйтесь поиском (:material-search:), чтобы найти нужную информацию.