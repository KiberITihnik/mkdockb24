#!/bin/bash

# Настройки
PHP_SCRIPT="/home/bitrix/www/mkdocs/update_mkdocs_nav.php" # Путь к вашему PHP скрипту
DOCS_ROOT="mkdocs" # Корневая папка документации (относительно места запуска или абсолютный путь)

# Цвета для вывода
GREEN='\033[0;32m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${GREEN}🚀 Начало процесса сборки документации...${NC}"

# Функция для проверки ошибок
check_error() {
    if [ $? -ne 0 ]; then
        echo -e "${RED}❌ $1${NC}"
        exit 1
    fi
}

# 1. Генерация index.md для Bitrix модулей
echo "📝 Генерация оглавления: Bitrix Modules..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/modules/bitrix"
check_error "Ошибка при генерации index.md для Bitrix. Проверьте права доступа и наличие PHP."

# 1. Генерация index.md для Bitrix модулей
echo "📝 Генерация оглавления: Bitrix Modules..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/modules/custom"
check_error "Ошибка при генерации index.md для custom. Проверьте права доступа и наличие PHP."

# 1. Генерация index.md для Bitrix модулей
echo "📝 Генерация оглавления: Bitrix Modules..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/modules/marketplace"
check_error "Ошибка при генерации index.md для marketplace. Проверьте права доступа и наличие PHP."

# 1. Генерация index.md для Bitrix модулей
echo "📝 Генерация оглавления: Bitrix Modules..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/modules/bitrix"
check_error "Ошибка при генерации index.md для Bitrix. Проверьте права доступа и наличие PHP."

# 2. Генерация index.md для JS Works
echo "📝 Генерация оглавления: JS Works..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/js/works"
check_error "Ошибка при генерации index.md для JS Works."

# 3. Генерация index.md для Компонентов
echo "📝 Генерация оглавления: Компонентов..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/component/bitrix"
check_error "Ошибка при генерации index.md для bitrix component."

# 3. Генерация index.md для Компонентов
echo "📝 Генерация оглавления: Компонентов..."
php "$PHP_SCRIPT" "${DOCS_ROOT}/developer/component/custom"
check_error "Ошибка при генерации index.md для custom component."

# . Сборка MkDocs
echo "🏗️  Запуск mkdocs build..."
mkdocs build
check_error "Ошибка при сборке MkDocs."

echo -e "${GREEN}✅ Сборка успешно завершена! Сайт находится в папке site/.${NC}"