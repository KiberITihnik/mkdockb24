<?php

namespace ChelBit\Base\Tools;


class MacrosReplacer
{
    /**
     * Заменяет макрос в файле
     * @param string $filePath Путь к файлу
     * @param array $macrosToReplace Массив, где ключ - это макрос, а значение - это замена для макроса
     * @return void
     */
    public static function replaceFile(string $filePath, array $macrosToReplace) : bool {
        if (!$handle = @fopen($filePath, "rb"))
            return false;

        $content = @fread($handle, filesize($filePath));
        @fclose($handle);

        if (!($handle = @fopen($filePath, "wb")))
            return false;

        if (flock($handle, LOCK_EX))
        {
            foreach($macrosToReplace as $macros => $replace) {
                $content = str_replace($macros, $replace, $content);
            }
            @fwrite($handle, $content);
            @flock($handle, LOCK_UN);
        }
        @fclose($handle);

        return true;
    }
}