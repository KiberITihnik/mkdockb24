#!/bin/bash

# Настройки
PYTHON_SCRIPT="mkdocs/update_mkdocs_index.py" # Путь к Python скрипту относительно корня проекта
DOCS_ROOT="mkdocs" # Корневая папка документации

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

# Функция для запуска генерации индекса
generate_index() {
    local folder=$1
    local name=$2
    echo "📝 Генерация оглавления: ${name}..."
    python "$PYTHON_SCRIPT" "${DOCS_ROOT}/${folder}"
    check_error "Ошибка при генерации index.md для ${name}."
}

# 1. Генерация индексов для модулей
generate_index "developer/modules/bitrix" "Bitrix Modules"
generate_index "developer/modules/custom" "Custom Modules"
generate_index "developer/modules/marketplace" "Marketplace Modules"

# 2. Генерация индексов для JS
generate_index "developer/js/works" "JS Works"

# 3. Генерация индексов для компонентов
generate_index "developer/component/bitrix" "Bitrix Components"
generate_index "developer/component/custom" "Custom Components"

echo -e "${GREEN}✅ Предварительная сборка завершена.${NC}"