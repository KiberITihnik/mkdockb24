<?php

final class SingleWindowRegistrationFormLogger
{
    private const BASE_DIR = '/home/bitrix/www/local/log/single_window';
    private const MAX_STRING_LENGTH = 1000;
    private const SENSITIVE_KEYS = [
        'sessid',
        'token',
        'accessToken',
        'access_token',
        'authorization',
        'password',
        'passwd',
        'content',
    ];

    private static ?string $requestId = null;

    public static function debug(string $channel, string $message, array $context = []): void
    {
        self::write('DEBUG', $channel, $message, $context);
    }

    public static function info(string $channel, string $message, array $context = []): void
    {
        self::write('INFO', $channel, $message, $context);
    }

    public static function warning(string $channel, string $message, array $context = []): void
    {
        self::write('WARNING', $channel, $message, $context);
    }

    public static function error(string $channel, string $message, array $context = []): void
    {
        self::write('ERROR', $channel, $message, $context, true);
    }

    public static function exception(string $channel, \Throwable $e, array $context = []): void
    {
        $context['exception'] = [
            'class' => get_class($e),
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ];

        self::write('ERROR', $channel, 'Unhandled exception', $context, true);
    }

    private static function write(
        string $level,
        string $channel,
        string $message,
        array $context = [],
        bool $writeEventLog = false
    ): void {
        $channel = trim($channel, '/');
        $dir = self::BASE_DIR . '/' . $channel;

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }

        $record = [
            'timestamp' => date('c'),
            'level' => $level,
            'request_id' => self::getRequestId(),
            'uri' => ($_SERVER['REQUEST_METHOD'] ?? 'CLI') . ' ' . ($_SERVER['REQUEST_URI'] ?? ''),
            'user_id' => self::getUserId(),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '',
            'message' => $message,
            'context' => self::sanitize($context),
        ];

        $line = json_encode(
                $record,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR
            ) . PHP_EOL;

        $filePath = $dir . '/' . date('Y-m-d') . '.log';
        $fp = @fopen($filePath, 'ab');
        if (!$fp) {
            return;
        }

        try {
            if (flock($fp, LOCK_EX)) {
                fwrite($fp, $line);
                fflush($fp);
                flock($fp, LOCK_UN);
            }
        } finally {
            fclose($fp);
        }

        if ($writeEventLog && class_exists('CEventLog')) {
            \CEventLog::Add([
                'SEVERITY' => 'ERROR',
                'AUDIT_TYPE_ID' => 'SINGLE_WINDOW_' . $channel,
                'MODULE_ID' => 'main',
                'ITEM_ID' => self::getRequestId(),
                'DESCRIPTION' => $message,
            ]);
        }
    }

    private static function getRequestId(): string
    {
        if (self::$requestId === null) {
            try {
                self::$requestId = bin2hex(random_bytes(8));
            } catch (\Throwable) {
                self::$requestId = uniqid('req_', true);
            }
        }

        return self::$requestId;
    }

    private static function getUserId(): int
    {
        global $USER;

        return ($USER instanceof \CUser && $USER->IsAuthorized())
            ? (int)$USER->GetID()
            : 0;
    }

    private static function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($depth > 5) {
            return '[depth_exceeded]';
        }

        if (is_array($value)) {
            $result = [];

            foreach ($value as $key => $item) {
                $normalizedKey = is_string($key) ? mb_strtolower($key) : $key;

                if (is_string($normalizedKey) && in_array($normalizedKey, array_map('mb_strtolower', self::SENSITIVE_KEYS), true)) {
                    $result[$key] = '[masked]';
                    continue;
                }

                if ($key === 'FILES' && is_array($item)) {
                    $result[$key] = self::summarizeFiles($item);
                    continue;
                }

                $result[$key] = self::sanitize($item, $depth + 1);
            }

            return $result;
        }

        if (is_string($value)) {
            $value = trim($value);

            if (mb_strlen($value) > self::MAX_STRING_LENGTH) {
                return mb_substr($value, 0, self::MAX_STRING_LENGTH) . '...[truncated]';
            }

            return $value;
        }

        if (is_object($value)) {
            return '[object:' . get_class($value) . ']';
        }

        return $value;
    }

    private static function summarizeFiles(array $files): array
    {
        $items = [];

        foreach ($files as $key => $file) {
            if (is_array($file)) {
                $items[] = [
                    'key' => $key,
                    'name' => $file['name'] ?? null,
                    'tmp_name' => isset($file['tmp_name']) ? basename((string)$file['tmp_name']) : null,
                    'size' => $file['size'] ?? null,
                ];
            } else {
                $items[] = [
                    'key' => $key,
                    'file_id' => $file,
                ];
            }
        }

        return [
            'count' => count($items),
            'items' => $items,
        ];
    }
}