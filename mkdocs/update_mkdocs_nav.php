<?php

$targetDir = $argv[1] ?? null;
if (!$targetDir || !is_dir($targetDir)) {
    fwrite(STDERR, "Ошибка: Укажите путь к папке.\n");
    exit(1);
}

$indexPath = rtrim($targetDir, '/') . '/index.md';

$files = glob($targetDir . '/*.md');
$files = array_filter($files, function($file) use ($indexPath) {
    return realpath($file) !== realpath($indexPath);
});
sort($files);

function parseMeta(string $filePath): array {
    $content = file_get_contents($filePath);
    $meta = [
        'title' => '',
        'description' => '',
        'updated' => null,
        'created_ts' => filectime($filePath),
    ];

    if (preg_match('/^---\s*\n(.*?)\n---\s*\n/s', $content, $matches)) {
        $yaml = $matches[1];
        if (preg_match('/^title:\s*["\']?(.+?)["\']?\s*$/m', $yaml, $t)) {
            $meta['title'] = trim($t[1]);
        }
        if (preg_match('/^description:\s*["\']?(.+?)["\']?\s*$/m', $yaml, $d)) {
            $meta['description'] = trim($d[1]);
        }
        if (preg_match('/^updated:\s*(\d{4}-\d{2}-\d{2})/m', $yaml, $u)) {
            $meta['updated'] = strtotime($u[1]);
        }
    }

    if (empty($meta['title'])) {
        $meta['title'] = ucwords(str_replace('_', ' ', pathinfo($filePath, PATHINFO_FILENAME)));
    }

    if (empty($meta['updated'])) {
        $meta['updated'] = filemtime($filePath);
    }

    return $meta;
}

function formatDateRU(int $timestamp): string {
    return date('d.m.Y', $timestamp);
}

// 1. Читаем существующий index.md, если он есть
$headerContent = "";
if (file_exists($indexPath)) {
    $existingContent = file_get_contents($indexPath);

    // Ищем начало старого блока с гридом
    // Мы хотим сохранить ВСЁ, что было ДО этого тега
    $pos = strpos($existingContent, '<div class="grid cards grid-full-width" markdown>');

    if ($pos !== false) {
        // Отрезаем всё от начала грида до конца файла
        $headerContent = substr($existingContent, 0, $pos);

        // Опционально: убираем лишние пустые строки в конце хедера для красоты
        $headerContent = rtrim($headerContent);
    } else {
        // Если тега грида нет, значит файл либо новый, либо полностью кастомный.
        // В этом случае можно либо перезаписать всё, либо добавить в конец.
        // Для безопасности при первом запуске создадим дефолтный хедер, если файл пуст или не содержит маркера
        if (trim($existingContent) === '') {
            $headerContent = "# 📚 Документация модулей Bitrix\n\nВыберите модуль для просмотра подробной информации.";
        } else {
            // Если файл есть, но грида нет, просто добавим грид в конец (или можно перезаписать)
            // Давайте лучше сохраним текущий контент как хедер
            $headerContent = $existingContent;
        }
    }
} else {
    // Файла нет, создаем дефолтный заголовок
    $headerContent = "# 📚 Документация модулей Bitrix\n\nВыберите модуль для просмотра подробной информации.";
}

// 2. Генерируем новый список карточек
$gridContent = [];
$gridContent[] = ""; // Пустая строка для отступа от хедера
$gridContent[] = '<div class="grid cards grid-full-width" markdown>';
$gridContent[] = "";

foreach ($files as $filePath) {
    $fileName = basename($filePath);
    $meta = parseMeta($filePath);

    $title = htmlspecialchars($meta['title'], ENT_QUOTES, 'UTF-8');
    $desc = htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8');

    $dateCreated = formatDateRU($meta['created_ts']);
    $dateUpdated = formatDateRU($meta['updated']);

    $gridContent[] = "-   __[{$title}]({$fileName})__";
    $gridContent[] = "    <br>";
    $gridContent[] = "    {$desc}";
    $gridContent[] = "    <br>";
    $gridContent[] = "    <span class='doc-dates'>";
    $gridContent[] = "    :octicons-clock-24: Создан: {$dateCreated} &nbsp;|&nbsp; :octicons-pencil-24: Обновлен: {$dateUpdated}";
    $gridContent[] = "    </span>";
    $gridContent[] = "";
}

$gridContent[] = '</div>';

// 3. Собираем итоговый файл: Хедер + Новый Грид
$finalContent = $headerContent . "\n" . implode("\n", $gridContent) . "\n";

file_put_contents($indexPath, $finalContent);
echo "Готово! Индекс обновлен. Карточек: " . count($files) . "\n";