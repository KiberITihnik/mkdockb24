<?php
//В рамках ЗНИ 2497043 нужно загружать за прошлый день Лицевые счета из ЦН ЧИБ за прошлый день
use Local\Integrations\ChIB\ChibIntegration;
use Local\Services\Chib\ChibService;

define("NOT_CHECK_PERMISSIONS", true);
define("NO_KEEP_STATISTIC", true);
define('STOP_STATISTICS', true);
define('NO_AGENT_CHECK', true);
define('NO_AGENT_STATISTIC', true);
define('PUBLIC_AJAX_MODE', true);
define('DisableEventsCheck', true);

$_SERVER['DOCUMENT_ROOT'] = '/home/bitrix/www';
require_once($_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php');

var_dump('файл запустился');

$summaryResult = [
    'created' => [],
    'found' => [],
    'errors' => [],
    'processed' => 0,
    'start_time' => microtime(true)
];

$csvFile = null;

try {
    $chibInteg = new ChibIntegration();
    $token = $chibInteg->postCurlTokenChib();
    var_dump('Получен токен = ' . $token);

    $yesterday = new DateTime('yesterday');
    $today = new DateTime('today');
    $dateFromString = '2025.03.18';
    $dateToString = '2025.03.17';
    $dataLsByPeriod = $chibInteg::getChibLSByPeriod($today, $yesterday, $token);
    var_dump($dataLsByPeriod);

    $chibServ = new ChibService();

    // Инициализация итогового массива результатов
    $summaryResult = [
        'created' => [],
        'found' => [],
        'errors' => [],
        'processed' => 0,
        'start_time' => microtime(true)
    ];

    foreach ($dataLsByPeriod as $key => $el) {
        $summaryResult['processed']++;

        try {
            // 1. Получаем данные из ЧИБ
            $dataLsParams = $chibInteg::postInfoCurlChib($el['accountNumber'], $token);

            if (empty($dataLsParams)) {
                $summaryResult['errors'][] = [
                    'accountNumber' => $el['accountNumber'],
                    'error' => 'Empty response from CHIB API',
                    'step' => 'fetch_data'
                ];
                continue;
            }

            // 2. Обрабатываем компанию
            $chibServ = new ChibService();
            $result = $chibServ::addObjectLsProcess($dataLsParams);

            // 3. Агрегируем результаты
            $summaryResult['created'] = array_merge($summaryResult['created'], $result['created'] ?? []);
            $summaryResult['found'] = array_merge($summaryResult['found'], $result['found'] ?? []);
            $summaryResult['errors'] = array_merge($summaryResult['errors'], $result['errors'] ?? []);

        } catch (Throwable $e) {
            $summaryResult['errors'][] = [
                'accountNumber' => $el['accountNumber'] ?? null,
                'error' => $e->getMessage(),
                'trace' => getenv('BITRIX_DEBUG') ? $e->getTraceAsString() : null,
                'step' => 'process_iteration'
            ];
        }
    }

    // Завершение обработки
    $summaryResult['end_time'] = microtime(true);
    $summaryResult['duration'] = round($summaryResult['end_time'] - $summaryResult['start_time'], 2);

    // 5. Вывод итоговой статистики в консоль
    echo "\n" . str_repeat('=', 50) . "\n";
    echo "📊 ИТОГИ ОБРАБОТКИ ЧИБ ЛС\n";
    echo str_repeat('=', 50) . "\n";
    echo "Всего обработано: {$summaryResult['processed']}\n";
    echo "✅ Создано компаний: " . count($summaryResult['created']) . "\n";
    echo "🔍 Найдено существующих: " . count($summaryResult['found']) . "\n";
    echo "❌ Ошибок: " . count($summaryResult['errors']) . "\n";
    echo "⏱ Время выполнения: {$summaryResult['duration']} сек.\n";
    echo str_repeat('=', 50) . "\n\n";

    // 6. Детальный вывод созданных компаний (опционально)
    if (!empty($summaryResult['created'])) {
        echo "📋 Созданные компании:\n";
        foreach ($summaryResult['created'] as $item) {
            echo "  • ID={$item['id']}, TITLE={$item['title']}\n";
        }
        echo "\n";
    }

    // 7. Вывод ошибок, если есть
    if (!empty($summaryResult['errors'])) {
        echo "⚠️ Ошибки:\n";
        foreach ($summaryResult['errors'] as $err) {
            $acc = $err['accountNumber'] ?? 'N/A';
            $msg = $err['error'] ?? 'Unknown error';
            echo "  • $acc: $msg\n";
        }
        echo "\n";
    }

    // 8. Сохранение полного отчёта в CSV файл (вместо JSON)
    $csvFile = $_SERVER["DOCUMENT_ROOT"] . '/local/log/services/chib/summary_' . date('Y-m-d_H-i-s') . '.csv';
    $handle = fopen($csvFile, 'w');

    if ($handle) {
        // Заголовок CSV (разделитель — точка с запятой для корректного открытия в Excel RU)
        fputcsv($handle, ['ID', 'TITLE', 'RESULT'], ';');

        // Обрабатываем созданные компании
        if (!empty($summaryResult['created'])) {
            foreach ($summaryResult['created'] as $item) {
                fputcsv($handle, [
                    $item['id'] ?? '',
                    $item['title'] ?? '',
                    'created'
                ], ';');
            }
        }

        // Обрабатываем найденные компании
        if (!empty($summaryResult['found'])) {
            foreach ($summaryResult['found'] as $item) {
                fputcsv($handle, [
                    $item['id'] ?? '',
                    $item['title'] ?? '',
                    'found'
                ], ';');
            }
        }

        // Обрабатываем ошибки (адаптируем структуру под CSV)
        if (!empty($summaryResult['errors'])) {
            foreach ($summaryResult['errors'] as $err) {
                fputcsv($handle, [
                    $err['accountNumber'] ?? $err['id'] ?? '',
                    $err['error'] ?? $err['title'] ?? 'Unknown error',
                    'errors'
                ], ';');
            }
        }

        fclose($handle);
        echo "📄 Отчёт сохранён в CSV: $csvFile\n";
    } else {
        echo "⚠️ Не удалось открыть файл для записи: $csvFile\n";
    }

    // Отправка уведомления, если есть found или errors
    if (!empty($summaryResult['found']) || !empty($summaryResult['errors'])) {
        $notifyEmails = [
            'Artem.Lozovskiy@uralsbyt.ru',
        ];

        // Отправка
        $chibServ::sendProcessingNotification($summaryResult, $csvFile, $notifyEmails);

        echo "📧 Notification sent to: " . implode(', ', $notifyEmails) . "\n";
    }

    // 9. Возврат результата (если метод вызывается не в CLI)
    return $summaryResult;

} catch (Throwable $e) {
    $summaryResult['errors'][] = [
        'accountNumber' => 'SYSTEM',
        'error' => 'FATAL: ' . $e->getMessage(),
        'trace' => $e->getTraceAsString(),
        'step' => 'script_level'
    ];

    $summaryResult['duration'] = round(microtime(true) - ($summaryResult['start_time'] ?? time()), 2);

    ChibService::sendErrorNotification($summaryResult, $csvFile, ['Artem.Lozovskiy@uralsbyt.ru']);

    echo "💥 FATAL ERROR: " . $e->getMessage() . "\n";
    exit(1);
}

//каждые сутки в 00:00
//  Cron bitrix start:
//  0 0 * * *    /usr/bin/php -f /home/bitrix/www/local/php_interface/cron/runLoadChibLSByPeriod.php > /home/bitrix/www/local/log/uploads/chib/log/chibToken_$(date +\%Y-\%m-\%d\ \%H-\%M).log
