<?php

namespace Local\Service\RabbitMQ;

use JsonException;

/**
 * Обработчик JSON сообщений
 */
class JsonMessageHandler
{

    /**
     * Кодирование данных в JSON
     * @param array $data
     * @return string
     * @throws JsonException
     */
    public static function encode(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }

    /**
     * Декодирование JSON сообщения
     * @param string $json
     * @return array
     * @throws JsonException
     */
    public static function decode(string $json): array
    {
        return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    }
}
