<?php
namespace Lib\Handlers\Company;

use Bitrix\Main\Loader;

class IndicationAbsencePersonalData
{
    /**
     * Директория, в которой хранятся все данные по текущему функционалу (логи, копии файлов и т.д.)
     */
    const DIR_SOURCE = '/home/bitrix/intdb/import_add_attribute/';

    /**
     * Директория с файлами, которые необходимо обработать
     * Именно сюда копируются файлы для парсинга
     */
    const DIR_TO_IMPORT = self::DIR_SOURCE . 'to_import/';

    /**
     * Директория, содержащая папки с файлами, которые сейчас импортируются
     */
    const DIR_NOW_WORK = self::DIR_SOURCE . 'now_work/';

    /**
     * Директория, содержащая папки с файлами, данные из которых импортированы без ошибок
     */
    const DIR_IMPORT_SUCCESS_FULL = self::DIR_SOURCE . 'import_success_full/';

    /**
     * Директория, содержащая папки с файлами, импорт из которых частично успешен
     */
    const DIR_IMPORT_SUCCESS_PARTIAL = self::DIR_SOURCE . 'import_success_partial/';

    /**
     * Директория, содержащая папки с файлами, данные из которых не импортированы
     */
    const DIR_IMPORT_FAILED = self::DIR_SOURCE . 'import_failed/';

    /**
     * Директория, содержащая файлы лога
     */
    const DIR_LOG = '/log/uploads/';

    const UF_NEED_REQUEST_DOCS_FIELD = 'UF_NEED_REQUEST_DOCS';

    const UF_PERSONAL_ACCOUNT_FIELD = 'UF_CRM_1613818666735';

    /**
     * Текущая дата для папок
     *
     * @var string|false
     */
    protected string $datetime;

    /**
     * Имя файла, который сейчас в работе
     *
     * @var string
     */
    protected string $currentFile;

    /**
     * @var \Bitrix\Main\Data\Connection|\Bitrix\Main\DB\Connection
     */
    protected $connection;

    protected string $dirLog;

    /**
     * @var bool
     */
    protected bool $isFirstLog = true;

    public function __construct()
    {
        $this->datetime = date('Y-m-d-H-i-s');

        $this->connection = \Bitrix\Main\Application::getConnection();

        $this->dirLog = realpath(__DIR__ . '/../../../') . self::DIR_LOG;

        Loader::includeModule('crm');
    }

    public function execute(): void
    {
		if (!$this->isNowBetweenHours('01:00', '06:00')) {
            return;
        }

        if (!file_exists($this->dirLog) && !mkdir($this->dirLog, 0777, true)) {
            return;
        }

        if (empty($files = array_diff(scandir(self::DIR_TO_IMPORT), ['..', '.']))) {
            return;
        }

        if (!$this->createDatetimeSubDir(self::DIR_NOW_WORK)) {
            return;
        }

        if (!$this->resetValues()) {
            return;
        }

        foreach ($files as $file) {
            if ($this->getFileExtension($file) != 'csv') {
                $this->log("Загружен файл некорректного с некорректным расширением: ".$file);
                continue;
            }

            if (!copy(self::DIR_TO_IMPORT . $file, $this->getDatetimeSubDir(self::DIR_NOW_WORK) . $file)) {
                $this->log("Не удалось скопировать файл $file из " . self::DIR_TO_IMPORT . " в " . $this->getDatetimeSubDir(self::DIR_NOW_WORK));
                continue;
            }

            $this->processFileImport($file);
        }

        $this->deleteDir($this->getDatetimeSubDir(self::DIR_NOW_WORK));

    }

    protected function processFileImport(string $filename)
    {
        $this->currentFile = $filename;

        $filePath = $this->getDatetimeSubDir(self::DIR_NOW_WORK) . $filename;

        try {
            if (empty($arFileAccounts = $this->getAccountsFromFile($filePath))) {
                return;
            }

            $arDbAccounts = $this->getAccountsFromDB($arFileAccounts);

            $arImportedAccounts = $this->insertAccInfoToDb($arDbAccounts, $arFileAccounts);
        } catch (\Exception $e) {
            $this->log("Ошибка: ", $e);
        }

        if (empty($arImportedAccounts)) {
            $newDirectory = self::DIR_IMPORT_FAILED;
        } elseif (count($arImportedAccounts) == count($arFileAccounts)) {
            $newDirectory = self::DIR_IMPORT_SUCCESS_FULL;
        } else {
            $newDirectory = self::DIR_IMPORT_SUCCESS_PARTIAL;
        }

        if ($this->createDatetimeSubDir($newDirectory)) {
            rename($filePath, $this->getDatetimeSubDir($newDirectory) . $filename);
        }

        unlink(self::DIR_TO_IMPORT . $filename);
    }

    /**
     * @param string $text
     * @param \Throwable|null $e
     */
    protected function log(string $text, \Throwable $e = null)
    {
        $data = [
            date('d.m.Y H:i:s'),
            $this->currentFile ?? '',
            $text,
        ];

        if (!empty($e)) {
            $data[] = $e->getMessage();
            $data[] = $e->getTraceAsString();
        }

        $data = implode(' ', $data);

        $tempFile = fopen($this->dirLog.$this->datetime.'.csv', "a");
        if ($this->isFirstLog) {
            fputs($tempFile, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM
            $this->isFirstLog = false;
        }
        fwrite($tempFile, $data."\n");
        fclose($tempFile);
    }

    /**
     * Обновляет данные и возвращает массив успешно обновленных лицевых счетов
     *
     * @param array $arDbAccounts
     * @param array $arFileAccounts
     * @return array
     */
    protected function insertAccInfoToDb(array $arDbAccounts, array $arFileAccounts): array
    {
        $sqlStr = "UPDATE b_uts_" . strtolower(\CCrmCompany::$sUFEntityID) ." SET ". self::UF_NEED_REQUEST_DOCS_FIELD . "=1 WHERE VALUE_ID=";

        $arImportedAccounts = [];
        $arDBNotFoundAccounts = [];

        /*$arToImportAccIds = [];
        $arToImportAccounts = [];*/

        foreach ($arFileAccounts as $account) {
            if (isset($arDbAccounts[$account])) {
                try {
                    $this->connection->queryExecute($sqlStr . $arDbAccounts[$account]);
                    $arImportedAccounts[] = $account;
                } catch (\Throwable $e) {
                    $this->log("Ошибка обновления объекта с ID={$arDbAccounts[$account]}", $e);
                }
            } else {
                $arDBNotFoundAccounts[] = $account;
            }
        }

        /*if (!empty($arToImportAccIds)) {
            try {
                $this->connection->queryExecute($sqlStr.' ('.implode(',', $arToImportAccIds).')');
                $arImportedAccounts = $arToImportAccounts;
            } catch (\Throwable $e) {
                $this->log("Ошибка обновления объектов", $e);
            }
        }*/

        if (!empty($arImportedAccounts)) {
            $this->log("Успешно обновлены ". count($arImportedAccounts) . " ЛС");
        }

        if (!empty($arDBNotFoundAccounts)) {
            $this->log("Список ЛС, для которых не найдены объекты: \n" . implode("\n", $arDBNotFoundAccounts));
        }

        return $arImportedAccounts;
    }

    /**
     * Возвращает список валидированных лицевых счетов из файла
     *
     * @param string $filePath
     * @return array
     */
    protected function getAccountsFromFile(string $filePath): array
    {
        $arAccounts = [];

        if (($handle = fopen($filePath, "r")) !== false) {
            $i = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                if (empty($data[0])) {
                    continue;
                }
                if ($i > 0) {
                    $arAccounts[] = $this->validateAccount($data[0]);
                }

                $i++;
            }

            fclose($handle);
        }

        return $arAccounts;
    }

    /**
     * Возвращает список имеющихся в БД лицевых счетов по заданному массиву счетов в параметре
     *
     * @param array $arAccounts
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    protected function getAccountsFromDB(array $arAccounts): array
    {
        $arDbAccounts = [];

        $sqlStr = "SELECT VALUE_ID, ".self::UF_PERSONAL_ACCOUNT_FIELD." FROM b_uts_" . strtolower(\CCrmCompany::$sUFEntityID) ." WHERE ".self::UF_PERSONAL_ACCOUNT_FIELD." IN".' ('.implode(',', $arAccounts).')';

        $result = $this->connection->query($sqlStr);
        while ($row = $result->fetch())
        {
            $arDbAccounts[$row[self::UF_PERSONAL_ACCOUNT_FIELD]] = $row['VALUE_ID'];
        }

        return $arDbAccounts;
    }

    /**
     * Валидирует лицевой счет
     *
     * @param string $account
     * @return string
     */
    protected function validateAccount(string $account): string
    {
        $account = preg_replace('/[^0-9]/', "", $account);
        $strlen = strlen($account);
        if ($strlen > 10 && ($substr = substr($account, $strlen - 10, $strlen))) {
            $account = $substr;
        }

        return $account;
    }

    /**
     * Во всех карточках объектах ставим значение поля «Необходимо запросить документы» в «Нет»
     *
     * @return bool
     */
    protected function resetValues(): bool
    {
        try {
            $tableName = 'b_uts_'. strtolower(\CCrmCompany::$sUFEntityID);

            $this->connection->queryExecute("UPDATE $tableName SET ". self::UF_NEED_REQUEST_DOCS_FIELD . "=0 WHERE ". self::UF_NEED_REQUEST_DOCS_FIELD . "=1");

            return true;
        } catch (\Throwable $e) {
            $this->log('Ошибка сброса значений поля "Необходимо запросить документы" на "Нет"', $e);
            return false;
        }
    }

    /**
     * @param string $dirName
     * @return string
     */
    protected function getDatetimeSubDir(string $dirName): string
    {
        return $dirName . $this->datetime . '/';
    }

    /**
     * @param string $mainDirName
     * @return bool
     */
    protected function createDatetimeSubDir(string $mainDirName): bool
    {
        $dirPath = $this->getDatetimeSubDir($mainDirName);
        if (!file_exists($dirPath) && !mkdir($dirPath, 0777, true)) {
            $this->log("Не удалось создать директорию " . $mainDirName);
            return false;
        }

        return true;
    }

    /**
     * @param string $dirName
     * @return bool
     */
    protected function deleteDir(string $dirName): bool
    {
        array_map('unlink', glob("$dirName/*.*"));
        return rmdir($dirName);
    }

    /**
     * @param string $filename
     * @return string
     */
    protected function getFileExtension(string $filename): string
    {
        $path_info = pathinfo($filename);
        return $path_info['extension'];
    }

    /**
     * Проверяет вхождение текущей даты в часовой интервал
     *
     * @param string $startHour
     * @param string $endHour
     * @return bool
     */
    protected function isNowBetweenHours(string $startHour, string $endHour): bool
    {
        $start = strtotime($startHour);
        $end = strtotime($endHour);
        $current_time = time();

        if ($end < $start) $end += 86400;

        return ($current_time >= $start && $current_time <= $end);
    }
}