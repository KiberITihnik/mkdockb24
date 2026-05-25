<?php

namespace Local\Integrations\Tools\CsvFiles;

class CsvFileService
{
    const DELIMITER = ';';
    const ENCLOSURE = '"';
    const ESCAPE = '^';

    //  Убираем возможный символ экранирования '\' в конце строк перед записью в базу.
    //  Иначе - ошибка SQL!!!   "\\" - именно в двойных кавычках, в одинарных '\\' = ''
    const AR_BAD_CHARS = [
        "\\" => '/',
        "'" => '',
    ];

    public function __construct()
    {

    }


    public static function clearBadCharsInString($text)
    {
        $res = $text;
        foreach (self::AR_BAD_CHARS as $badChar => $goodChar)
        {
            $res = str_replace($badChar, $goodChar, $res);
        }
        return $res;
    }

    public static function clearBadCharsInArray($arClear)
    {
        $arResult = [];
        foreach ($arClear as $value)
        {
            $item = self::clearBadCharsInString($value);
            $arResult[] = $item;
        }
        return $arResult;
    }

    private static function checkCsvFileEncode($file, $encode)
    {
        $arAllEncodes = ['UTF-8', 'UTF-7', 'ASCII', 'EUC-JP', 'SJIS', 'eucJP-win', 'SJIS-win', 'JIS', 'ISO-2022-JP'];
        if (!in_array($encode, $arAllEncodes, true)) $encode = 'UTF-8';

        $hl = fopen($file, 'r');
        if (!$hl) return false;

        $i = 0;
        $isEncodeOk = true;
        $isCheckAll = false;
        while (($line = fgets($hl)) !== false) {
            $i++;
            if ($i > 2) {
                $isCheckAll = true;
                break;  //  Проверяем заголовок и первую строку данных
            }

            $lineUTF8 = iconv($encode, $encode, $line);

            $lineLength1 = mb_strlen($line, $encode);
            $lineLength2 = mb_strlen($lineUTF8, $encode);

            $resEncodeType = mb_detect_encoding($line, $encode, true);
            if (($lineLength1 !== $lineLength2) || ($resEncodeType !== $encode)) $isEncodeOk = false;
        }
        fclose($hl);

        $result = ($isEncodeOk && $isCheckAll);
        return $result;
    }

    public static function checkPoolCsvFilesEncode($files = [], $baseDirectory = '') : bool
    {
        if (!is_array($files) || count($files) === 0) return false;
        if (!is_dir($baseDirectory)) return false;

        $isGoodEncode = true;
        foreach ($files as $file)
        {
            $fullFileName = $baseDirectory.$file;
            $res = self::checkCsvFileEncode($fullFileName, 'UTF-8');
            if ($res === false) {
                echo 'Bad file encode: '.$fullFileName.PHP_EOL;
                $isGoodEncode = false;
            }
        }
        return $isGoodEncode;
    }

    private static function checkHeaderCsvFile($filePath, $arKeys)
    {
        $file = fopen($filePath, 'r');
        if (!$file) return false;

        $arCsvHeader = fgetcsv($file, 2000, self::DELIMITER, self::ENCLOSURE, self::ESCAPE);
        fclose($file);

        if (!$arCsvHeader) return false;
        if (count($arKeys) !== count($arCsvHeader)) {
            echo 'Csv file header keys count are different!'.PHP_EOL;
            return false;
        }

        $res = true;
        foreach ($arKeys as $key => $value)
        {
            if ($arKeys[$key] !== $arCsvHeader[$key]) {
                echo 'Different csv keys! Wait for:|'.$arKeys[$key].'|  Read:|'.$arCsvHeader[$key].'|'.PHP_EOL;
                $res = false;
                break;
            }
        }
        return $res;
    }

    public static function checkPoolCsvFileHeaders($files = [], $baseDirectory = '', $csvKeys = [], $unique = true) : bool
    {
        if (!is_array($files) || !is_array($csvKeys)) return false;
        if (count($files) === 0 || count($csvKeys) === 0) return false;
        if ((count($files) !== count($csvKeys)) && $unique) return false;
        if (!is_dir($baseDirectory)) return false;

        $isGoodHeaders = true;
        foreach ($files as $key => $file)
        {
            $fullFileName = $baseDirectory.$file;
            if ($unique) {
                $headers = $csvKeys[$key];
            } else {
                $headers = $csvKeys[0];
            }

            $res = self::checkHeaderCsvFile($fullFileName, $headers);
            if ($res === false) {
                echo 'Bad csv file header: '.$fullFileName.PHP_EOL;
                $isGoodHeaders = false;
            }
        }
        return $isGoodHeaders;
    }

    public function readCsvFileYield($filePath, $buffer = 2000)
    {
        $file = fopen($filePath, 'r');
        if (!$file) return false;

        $buffer = intval($buffer);
        $realBuffer = (($buffer > 99) && ($buffer < 8193)) ? $buffer : 2000;

        while (!feof($file)) {
            $row = fgetcsv($file, $realBuffer, self::DELIMITER, self::ENCLOSURE, self::ESCAPE);
           // var_dump($row);
            if ($row) {
                $isEndOfCsvFile = ((count($row) === 1) && ($row[0] === null));
                if (!$isEndOfCsvFile) yield $row;
            }
        }
        fclose($file);
    }

    public function splitCsvFileToParts($srcFile, $maskDestFile, $hasSrcFileHeader = false, $partsCount = 50)
    {
        if (!file_exists($srcFile)) return false;

        $parts = intval($partsCount);
        $realPartsCount = (($parts > 0) && ($parts < 101)) ? $parts : 50;

        clearstatcache();
        $partSize = intval(filesize($srcFile) / $realPartsCount) + 1;

        $hlSource = fopen($srcFile, 'r');
        if (!$hlSource) return false;

        $i = 1;
        $part = 1;
        while (($line = fgets($hlSource)) !== false)
        {
            if (($i === 1) && ($hasSrcFileHeader)) {
                $i++;
                continue;
            }

            $destFile = $maskDestFile.$part.'.csv';

            $hlDestFile = fopen($destFile, 'a');
            if (!$hlDestFile) return false;

            $res = fwrite($hlDestFile, $line);
            fclose($hlDestFile);
            if (!$res) return false;

            clearstatcache();
            $size = filesize($destFile);

            if ($size > $partSize) {
                $part++;
            }
        }

        fclose($hlSource);
        return $part;
    }


}