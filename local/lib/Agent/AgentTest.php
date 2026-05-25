<?php

namespace Local\Agent;

class AgentTest
{
    public static function run()
    {
        $logFile = '/home/bitrix/www/local/log/exceptions_agents.log';

        // Создаем папку, если нет
        if (!is_dir(dirname($logFile))) {
            mkdir(dirname($logFile), 0755, true);
        }

        // Пишем строку
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - TEST AGENT OK\n", FILE_APPEND | LOCK_EX);

        return ''; // Одноразовый агент
    }
}
