<?php

define('DELIMITER', ';');
define('ENCLOSURE', '"');
define('ESCAPE', '^');

//  Убираем возможный символ экранирования '\' в конце строк перед записью в базу.
//  Иначе - ошибка SQL!!!   "\\" - именно в двойных кавычках, в одинарных '\\' = ''
define('AR_BAD_CHARS', 
[
    "\\" => '/',
    "'" => '',
]);

function Logs($text)
{
    echo Date('d-m-Y H:i:s').'  |  '.$text.PHP_EOL;
}

function LogsErrorToFile($text, $file, $arData = [])
{
    $f = fopen($file, 'ab');
    if ($f) {
        $text = Date('d-m-Y H:i:s').'  |  '.$text.PHP_EOL;
        fwrite($f, $text);
        if (count($arData) !== 0) fwrite($f, print_r(array($arData),1));
        fwrite($f, "--------------------------------------------------\n\n");
        fclose($f);
    }
}

function isCsvHeaderOk($filePath, $arKeys)
{
    $file = fopen($filePath, 'r');
    if (!$file) {
        Logs("Ошибка обработки Csv заголовка: файл $filePath не найден!");
        return false;
    }
    
    $arCsvHeader = fgetcsv($file, 2000, DELIMITER, ENCLOSURE, ESCAPE);
    if (!$arCsvHeader) {
        Logs("Ошибка обработки Csv заголовка в файле: $filePath!");
        fclose($file);
        return false;
    }
    fclose($file);

    $res = true;
    if (count($arKeys) === count($arCsvHeader)) {
        foreach ($arKeys as $key => $value)
        {
            if ($arKeys[$key] !== $arCsvHeader[$key]) {
                echo "Key = $key,  idealValue = '$arKeys[$key]', importValue = '$arCsvHeader[$key]'".PHP_EOL;
                $res = false;
            }
        } 
    } else $res = false;

    if (!$res) {
        echo 'Структура заданного массива:'.PHP_EOL;
        var_dump($arKeys);
        echo 'Структура массива из Csv файла:'.PHP_EOL;
        var_dump($arCsvHeader);
    }
    return $res;
}

function clearBadCharsInString($text) 
{
    $res = $text;
    foreach (AR_BAD_CHARS as $badChar => $goodChar)
    {
        $res = str_replace($badChar, $goodChar, $res);
    }
    unset($goodChar);
    return $res;
};

function clearBadCharsInArray($arClear) 
{
    $arResult = [];
    foreach ($arClear as $value) 
    {
        $item = clearBadCharsInString($value);
        $arResult[] = $item;
    }
    unset($value);
    return $arResult;
};

function readCsvFileYield($filePath, $buffer = 2000)
{
    $file = fopen($filePath, 'r');
    if (!$file) {
        Logs('---- Ошибка: Файл '.$filePath.' не найден !!!');
        return false;
    }

    $buffer = intval($buffer);
    $realBuffer = (($buffer > 99) && ($buffer < 8193)) ? $buffer : 2000; 

    while (!feof($file)) {
        $row = fgetcsv($file, $realBuffer, DELIMITER, ENCLOSURE, ESCAPE);
        if (!is_array($row)) {
            $row = [];
        }
        $isEndOfCsvFile = ((!$row) && (count($row) === 1) && ($row[0] === null));
        if ( !$isEndOfCsvFile ) yield $row;
    }
    fclose($file);
}

function splitCsvFileToParts($srcFile, $maskDestFile, $hasSrcFileHeader = false, $partsCount = 50) 
{
    if (!file_exists($srcFile)) {
        Logs('Не найден файл с исходными данными: '.$srcFile);
        return false;
    }
    
    $parts = intval($partsCount);
    $realPartsCount = (($parts > 0) && ($parts < 101)) ? $parts : 50; 

    clearstatcache();
    $partSize = intval(filesize($srcFile) / $realPartsCount) + 1;
    Logs("Файл с исходными данными будет разбит на $realPartsCount частей по $partSize байт...");
    
    $hlSource = fopen($srcFile, 'r');
    if (!$hlSource) {
        Logs('Нет доступа к файлу с данными: '.$srcFile);
        return false;
    }

    $i = 1;
    $part = 1;
    while (($line = fgets($hlSource)) !== FALSE)
    {
        if (($i === 1) && ($hasSrcFileHeader)) {
            $i++;
            continue;
        }
    
        $destFile = $maskDestFile.$part.'.csv';
        $hlDestFile = fopen($destFile, 'a');
        if (!$hlDestFile) {
            Logs('Нет доступа к файлу для записи данных: '.$destFile);
            return false;
        }
    
        if (!fwrite($hlDestFile, $line)) {
            Logs('Не могу записать данные в файл: '.$destFile);
            return false;
        };
        fclose($hlDestFile);

        clearstatcache();
        $size = filesize($destFile);

        if ($size > $partSize) {
            $part++;
        }
        $i++;
    }
    
    fclose($hlSource);
    return $part;
}

function CheckCsvFileEncode($file, $encode) 
{
    $arAllEncodes = ['UTF-8', 'UTF-7', 'ASCII', 'EUC-JP', 'SJIS', 'eucJP-win', 'SJIS-win', 'JIS', 'ISO-2022-JP'];
    if (!in_array($encode, $arAllEncodes, true)) $encode = 'UTF-8';
    //echo "Check '$file' on encode at '$encode'...     ";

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
    //$resText = $result ? 'true' : 'false';
    //echo "Result: '$resText'".PHP_EOL;
    return $result;
}

function FindUserByMaskFIO($fio, $mask)
{
    $arOkMasks = ['FIO','FOI','IOF','IFO','OFI','OIF'];
    if (!in_array($mask, $arOkMasks, true)) $mask = 'IOF';

    $arFio = explode(' ', $fio);
    if (count($arFio) !== 3) return '';

    $specName = str_replace('.', '', $arFio[strpos($mask, 'I')]);
    $specSurName = str_replace('.', '', $arFio[strpos($mask, 'O')]);
    $specFamily = str_replace('.', '', $arFio[strpos($mask, 'F')]);

    echo "$specName $specSurName $specFamily ";

    $arUsers = [];
    $arFields = ['ID','NAME','SECOND_NAME'];
    $dbRes = CUser::GetList(($by="id"), ($order="asc"), ['NAME' => $specFamily], ['FIELDS' => $arFields]);
    while ($res = $dbRes->Fetch()) $arUsers[] = $res;

    $isFindUser = false;
    $resUserID = '';
    //  Есть полные Имя и Отчество сотрудника
    foreach($arUsers as $cUser) {
        if ($isFindUser) continue;
        $isMatch = (mb_strtolower($specName) === mb_strtolower($cUser['NAME'])
                && mb_strtolower($specSurName) === mb_strtolower($cUser['SECOND_NAME'])); 
        if ($isMatch) {
            $isFindUser = true;
            $resUserID = $cUser['ID'];
            echo ' 1 ', mb_strtolower($cUser['NAME']),' ', mb_strtolower($cUser['SECOND_NAME']); 
        }
    }
    unset($cUser);

    //  Есть только полное Имя сотрудника
    if (!$isFindUser) {
        foreach($arUsers as $cUser) {
            if ($isFindUser) continue;
            $isMatch = (mb_strtolower($specName) === mb_strtolower($cUser['NAME'])); 
            if ($isMatch) {
                $isFindUser = true;
                $resUserID = $cUser['ID'];
                echo '2';
            }
        }
        unset($cUser);
    }

    //  Есть только инициалы сотрудника
    if (!$isFindUser) {
        foreach($arUsers as $cUser) {
            if ($isFindUser) continue;
            $isMatch = (mb_substr(mb_strtolower($specName),0,1) === mb_substr(mb_strtolower($cUser['NAME']),0,1)
                    && mb_substr(mb_strtolower($specSurName),0,1) === mb_substr(mb_strtolower($cUser['SECOND_NAME']),0,1)); 
            if ($isMatch) {
                $isFindUser = true;
                $resUserID = $cUser['ID'];
                echo '3 ', mb_substr(mb_strtolower($cUser['NAME']),0,1), ' ', mb_substr(mb_strtolower($cUser['SECOND_NAME']),0,1);
            }
        }
        unset($cUser);
    }

    echo '   '.$resUserID.PHP_EOL;
    return $resUserID;
}

function GetUserFieldTypeListByName($fieldName, $entityName = 'DEAL')
{
    $entityName = mb_strtoupper(trim($entityName));
    if (!$fieldName || !CModule::IncludeModule("crm")) return false;
    
    switch ($entityName) {
        case 'LEAD':
            $arAllUserFields = CCrmLead::GetUserFields();
            break;
        case 'DEAL':
            $arAllUserFields = CCrmDeal::GetUserFields();
            break;
        case 'CONTACT':
            $arAllUserFields = CCrmContact::GetUserFields();
            break;
        case 'COMPANY':
            $arAllUserFields = CCrmCompany::GetUserFields();
            break;
    } 

    if (!isset($arAllUserFields) || count($arAllUserFields) === 0) return false;

    $arRes = [];
    $isFinded = false;
    foreach ($arAllUserFields as $name => $field){
        if ($isFinded) continue;
        
        if ($name == $fieldName){
            $f = CUserFieldEnum::GetList($arSort = [], $arFilter = ['USER_FIELD_ID' => $field['ID']]);
            while ($res = $f->Fetch()) {   
                $arRes[] = [$res['ID'] => $res['VALUE']];
            }
            $isFinded = true;
        }
    }
    unset($field);

    unset($res);
    unset($arAllUserFields);

    if (count($arRes) === 0) return false;
    return $arRes;
}

?>