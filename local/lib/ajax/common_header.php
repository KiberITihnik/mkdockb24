<?php
define('NO_KEEP_STATISTIC', true);
define("STOP_STATISTICS", true);
define("NO_AGENT_STATISTIC", "Y");
define('NOT_CHECK_PERMISSIONS', true);

require_once($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

$trustedDomains = [
    'intranet.uralsbyt',
    'portal.uralsbyt',
    'bitrixc\d+\.uralsbyt',  // Однократное экранирование точки
];

$allowedRegExp = '~^https://(' . implode('|', $trustedDomains) . ')\.ru$~is';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

$trusted = false;

if ($origin) {
    $matches = [];
    $trusted = preg_match($allowedRegExp, $origin, $matches);
}

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true || !$trusted) {
    http_response_code(403);
    return;
}

if (!check_bitrix_sessid() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(403);
    return;
}

$request = \Bitrix\Main\Application::getInstance()->getContext()->getRequest();
$postData = $request->getPostList()->toArray();

if (empty($postData) && empty($_POST)) {
    header('Content-Type: application/json');
    echo json_encode(['error' => 'No data provided']);
    return;
}

function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    } elseif (is_string($data)) {
        return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
    }
    return $data;
}
function detectThreats($data) {
    $threats = [];
    $patterns = [
        '~<script~i', //(XSS).
        '~on\w+\s*=\s*["\']~i', // Обнаружение JavaScript-обработчиков событий (например, onload, onclick) внутри HTML-атрибутов.
        '~javascript:~i', // Обнаружение использования протокола `javascript:` в ссылках (XSS-атака через URL).
        '~<iframe~i', // Обнаружение тегов <iframe>, часто используемых для внедрения вредоносного контента с внешних сайтов.
        '~<img~i', // Обнаружение тегов <img>, которые могут содержать вредоносные атрибуты (например, onerror).
        '~<\?php~i',
        '~<\?=~i',
        '~eval\(|system\(|exec\(~i', // Обнаружение вызова опасных PHP-функций `eval`, `system`, `exec`, используемых для выполнения произвольного кода.
        '~base64_decode\(~i',
    ];

    if (is_array($data)) {
        foreach ($data as $key => $value) {
            $result = detectThreats($value);
            if (!empty($result)) {
                $threats[$key] = $result;
            }
        }
    } elseif (is_string($data)) {
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $data)) {
                $threats[] = $data;
                break;
            }
        }
    }
    return $threats;
}

$postData = sanitizeInput($postData);
$_POST = sanitizeInput($_POST);

$detectedThreats = array_merge(
    detectThreats($postData),
    detectThreats($_POST)
);

if (!empty($detectedThreats)) {
    $logDir = $_SERVER["DOCUMENT_ROOT"] . '/local/log/detectThreats/';
    if (!file_exists($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $logFilePath = $logDir . 'detectThreats.log';
    $logData = [
        'time' => date('Y-m-d H:i:s'),
        'postData' => $_POST,
        'threats' => $detectedThreats,
    ];

    file_put_contents(
        $logFilePath,
        json_encode($logData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL,
        FILE_APPEND | LOCK_EX
    );

    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode([
        'error' => 'Опасность! В данных найдены скрипты или вредоносный код.',
        'logFile' => $logFilePath,
    ]);
    exit;
}