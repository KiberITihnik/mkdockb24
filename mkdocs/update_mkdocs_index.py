import os
import sys
import glob
import re
import time
from datetime import datetime

def parse_meta(file_path):
    """Парсит YAML front matter или берет данные из имени файла/системы."""
    meta = {
        'title': '',
        'description': '',
        'updated': None,
        'created_ts': os.path.getctime(file_path),
    }

    try:
        with open(file_path, 'r', encoding='utf-8') as f:
            content = f.read()

        # Ищем блок --- ... ---
        match = re.search(r'^---\s*\n(.*?)\n---\s*\n', content, re.DOTALL)
        if match:
            yaml_block = match.group(1)

            title_match = re.search(r'^title:\s*["\']?(.+?)["\']?\s*$', yaml_block, re.MULTILINE)
            if title_match:
                meta['title'] = title_match.group(1).strip()

            desc_match = re.search(r'^description:\s*["\']?(.+?)["\']?\s*$', yaml_block, re.MULTILINE)
            if desc_match:
                meta['description'] = desc_match.group(1).strip()

            date_match = re.search(r'^updated:\s*(\d{4}-\d{2}-\d{2})', yaml_block, re.MULTILINE)
            if date_match:
                try:
                    meta['updated'] = time.mktime(datetime.strptime(date_match.group(1), '%Y-%m-%d').timetuple())
                except ValueError:
                    pass

    except Exception as e:
        print(f"Warning: Could not read {file_path}: {e}")

    # Fallback для заголовка
    if not meta['title']:
        file_name = os.path.splitext(os.path.basename(file_path))[0]
        meta['title'] = file_name.replace('_', ' ').title()

    # Fallback для даты обновления
    if not meta['updated']:
        meta['updated'] = os.path.getmtime(file_path)

    return meta

def format_date_ru(timestamp):
    """Форматирует timestamp в ДД.ММ.ГГГГ."""
    return datetime.fromtimestamp(timestamp).strftime('%d.%m.%Y')

def generate_index(target_dir):
    if not os.path.isdir(target_dir):
        print(f"Ошибка: Папка '{target_dir}' не найдена.")
        sys.exit(1)

    index_path = os.path.join(target_dir, 'index.md')

    # Получаем список .md файлов, исключая сам index.md
    all_files = glob.glob(os.path.join(target_dir, '*.md'))
    files = [f for f in all_files if os.path.realpath(f) != os.path.realpath(index_path)]
    files.sort()

    # 1. Читаем существующий header (если есть)
    header_content = "# 📚 Документация\n\nВыберите раздел для просмотра."
    if os.path.exists(index_path):
        with open(index_path, 'r', encoding='utf-8') as f:
            existing_content = f.read()

        # Ищем начало грида
        grid_marker = '<div class="grid cards grid-full-width" markdown>'
        pos = existing_content.find(grid_marker)

        if pos != -1:
            header_content = existing_content[:pos].rstrip()
        else:
            # Если грида нет, но файл не пустой, сохраняем его как есть
            if existing_content.strip():
                header_content = existing_content

    # 2. Генерируем новый грид
    grid_lines = []
    grid_lines.append("")
    grid_lines.append('<div class="grid cards grid-full-width" markdown>')
    grid_lines.append("")

    for file_path in files:
        meta = parse_meta(file_path)
        file_name = os.path.basename(file_path)

        title = meta['title'].replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')
        desc = meta['description'].replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')

        date_created = format_date_ru(meta['created_ts'])
        date_updated = format_date_ru(meta['updated'])

        grid_lines.append(f"-   __[{title}]({file_name})__")
        grid_lines.append(f"    <br>")
        grid_lines.append(f"    {desc}")
        grid_lines.append(f"    <br>")
        grid_lines.append(f"    <span class='doc-dates'>")
        grid_lines.append(f"    :octicons-clock-24: Создан: {date_created} &nbsp;|&nbsp; :octicons-pencil-24: Обновлен: {date_updated}")
        grid_lines.append(f"    </span>")
        grid_lines.append("")

    grid_lines.append('</div>')

    # 3. Собираем итоговый файл
    final_content = header_content + "\n" + "\n".join(grid_lines) + "\n"

    with open(index_path, 'w', encoding='utf-8') as f:
        f.write(final_content)

    print(f"✅ Индекс обновлен в {target_dir}. Карточек: {len(files)}")

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print("Использование: python update_mkdocs_index.py <path_to_folder>")
        sys.exit(1)

    target_dir = sys.argv[1]
    generate_index(target_dir)