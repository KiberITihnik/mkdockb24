<?php

namespace Local\services\smsInfo;

class Base62 {
    private static $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';

    // Кодирование числа в Base62
    public static function encode($number) {
        if ($number == 0) return '0';

        $result = '';
        $base = 62;
        $num = $number;

        while ($num > 0) {
            $remainder = $num % $base;
            $result = self::$chars[$remainder] . $result;
            $num = intval($num / $base);
        }

        return $result;
    }

    // Декодирование Base62 в число
    public static function decode($data) {
        $result = 0;
        $base = 62;
        $length = strlen($data);

        for ($i = 0; $i < $length; $i++) {
            $char = $data[$i];
            $pos = strpos(self::$chars, $char);

            if ($pos === false) {
                return false; // Неверный символ
            }

            $result = $result * $base + $pos;
        }

        return $result;
    }
}