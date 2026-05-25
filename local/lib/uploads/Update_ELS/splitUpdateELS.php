<?php
require_once('config.php');
require_once('tools.php');

define("NO_KEEP_STATISTIC", true);
define("NOT_CHECK_PERMISSIONS", true);

$_SERVER["DOCUMENT_ROOT"] = "/home/bitrix/www";
require_once($_SERVER['DOCUMENT_ROOT']."/bitrix/modules/main/include/prolog_before.php");


class ContactsDbUpload
{
    protected $mainDirPath = '';
    protected $csvDirPath = '';

    protected $csvPartsDirPath = '';
    protected $csvPartsFileMask = '';

    protected $srcDirPath = '';
    protected $logsDirPath = '';
    
    protected $fileCsv = '';
    protected $arFileCsvKeys = [];
    
   
    protected function initSettings()
    {
        $this->mainDirPath = MAIN_DIR;
        $this->srcDirPath = DIR_CSV_SRC;
        $this->logsDirPath = DIR_LOGS.'/'.Date('Y-m-d');
        
        $this->csvDirPath = DIR_CSV;
        $this->csvPartsDirPath = DIR_CSV_PARTS;
        $this->csvPartsFileMask = MASK_CSV_PARTS;

        $this->fileCsv = FILE_CSV;
        $this->arFileCsvKeys = FILE_CSV_KEYS;
    }
    
    public function __construct()
    {
        Logs('---- Запущена загрузка данных по ЕЛС ----'.PHP_EOL);
        $this->initSettings();
        Logs('Базовый путь:         '.$this->csvDirPath);
        Logs('Файл основных данных: '.$this->csvDirPath.$this->fileCsv.PHP_EOL);
        
        if (!$this->initDirs()) {
            Logs('---- Ошибка создания необходимых директорий !!!');
            die;
        }
        Logs('Необходимые директории успешно созданы'.PHP_EOL);

        $filePath = $this->srcDirPath.$this->fileCsv;

        /*Logs('Проверка кодировки Csv файла...');
        if (!CheckCsvFileEncode($filePath, 'UTF-8')) {
            Logs("---- Ошибка!!! Кодировка файла данных: $filePath, не соответствует заданной!".PHP_EOL);
            die;
        }
        Logs('Проверка кодировки Csv файла - успешно завершена'.PHP_EOL);*/

        Logs('Проверка заголовков Csv файла...');
        if (!isCsvHeaderOk($filePath, $this->arFileCsvKeys)) {
            Logs("---- Ошибка!!! Структура столбцов файла данных: $filePath, не соответствует заданной!".PHP_EOL);
            die;
        }
        Logs('Проверка заголовков Csv файла - успешно завершена'.PHP_EOL);

        Logs('Проверка импортируемых принципалов на принадлежность к Физ лицам...');
        if (!$this->isAllImportPrincipalsAreFL($filePath, $this->arFileCsvKeys)) {
            Logs("---- Ошибка!!! Часть импортируемых принципалов не являются Физ лицами!".PHP_EOL);
            die;
        }
        Logs('Проверка принципалов на принадлежность к Физ лицам - успешно завершена'.PHP_EOL);

        if (!$this->moveSourceFiles()) {
            Logs('---- Ошибка копирования файла данных в рабочую директорию !!!');
            die;
        }
        Logs('Файл с данными успешно скопирован в рабочую директорию'.PHP_EOL);

        $filePath = $this->csvDirPath.$this->fileCsv;

        Logs('Подготовка к разбиению файла основных данных на части...');
        $destMask = $this->csvPartsDirPath.$this->csvPartsFileMask;
        //function splitCsvFileToParts($srcFile, $maskDestFile, $hasSrcFileHeader = false, $partsCount = 50) 
        $partsCount = splitCsvFileToParts($filePath, $destMask, $header = true, 30);
        if (!$partsCount) {
            Logs('---- Ошибка разбиения файла основных данных на части !!!');
            die;
        }
        Logs("Файл основных данных успешно разбит на $partsCount частей".PHP_EOL);
       
        Logs('Запуск обработки всех частей основных данных...');
        for ($i=1; $i<=$partsCount; $i++) { 
            $logFile = $this->logsDirPath.$this->csvPartsFileMask.$i.'.log';
            $partFile = $this->csvPartsDirPath.$this->csvPartsFileMask.$i.'.csv';

            $execFile = $this->mainDirPath.'/mainUpdateELS.php';
            //$execFile = $this->mainDirPath.'/start.php';

            if ($i === $partsCount) {
                exec("php $execFile $partFile > $logFile");
            } else {
                exec("php $execFile $partFile > $logFile &");
            }
        }
        Logs('Обработка всех частей основных данных - успешно завершена');
        
        echo PHP_EOL;
        Logs('---- Окончена загрузка данных по ЕЛС ----');
    }
    

    protected function initDirs()
    {
        if (!is_dir($this->csvDirPath)) {
            if (!mkdir($this->csvDirPath, 0755)) {
                Logs('Не могу создать папку: '.$this->csvDirPath);
                return false;
            }
        };
        if (!is_dir($this->csvPartsDirPath)) {
            if (!mkdir($this->csvPartsDirPath, 0755)) {
                Logs('Не могу создать папку: '.$this->csvPartsDirPath);
                return false;
            }
        };
        if (!is_dir($this->logsDirPath)) {
            if (!mkdir($this->logsDirPath, 0755, true)) {
                Logs('Не могу создать папку: '.$this->logsDirPath);
                return false;
            }
        };

        return true;
    }
        
    protected function moveSourceFiles() 
    {
        $currentDate = date('Y-m');
        $res = true;

        $srcFileName = $this->srcDirPath.$this->fileCsv; //$_SERVER["DOCUMENT_ROOT"].'/local/intdb/UPDATE_ELS_202312.csv"
        $destFileName = $this->csvDirPath.$this->fileCsv; ///home/bitrix/www/local/lib/uploads/Update_ELS/CSV/UPDATE_ELS_202312.csv"
        
        $fileDate = date('Y-m', filemtime($srcFileName));
        
        if (file_exists($srcFileName)) {
            //if ($currentDate === $fileDate) {
                if (!rename($srcFileName, $destFileName)) {
                    Logs('Ошибка перемещения файла: '.$destFileName);
                    $res = false;
                };
           /* } else {
                Logs("Дата файла данных (год-месяц) '$srcFileName' - не соответствует текущей!");
                $res = false;
            }*/
        } else {
            Logs('Не найден файл: '.$srcFileName);
            $res = false;
        }

        if ($res) {
            $files = glob($this->csvPartsDirPath.'/*.csv');
            foreach ($files as $file) unlink($file);
            unset($file);
            Logs("Папка: $this->csvPartsDirPath - очищена");
        }
        return $res;
    }

    protected function isAllImportPrincipalsAreFL($filePath, $arKeys)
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


        return true;
    }
   
}


$import = new ContactsDbUpload();
