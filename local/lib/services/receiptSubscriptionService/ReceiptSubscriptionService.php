<?php

namespace Local\Services\ReceiptSubscriptionService;

use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Main\Application;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\IO\File;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use CCrmOwnerType;
use Exception;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class ReceiptSubscriptionService
{
    /**
     * @return bool
     */
    public static function startService(): bool
    {
        try {
            $localFile = self::getFileFromLocal();

            if ($localFile) {
                self::processFile($localFile);
            }
        } catch (Exception $e) {
            self::logError('startService', $e->getMessage());
            return false;
        }

        return true;
    }

    /**
     * @return false|string
     */
    public static function getFileFromLocal(): false|string
    {
        $documentRoot = Application::getDocumentRoot();
        $sourcePath = '/home/bitrix/intdb/receipt_subscription/';

        if (!self::checkDirectory($sourcePath)) {
            return false;
        }

        $latestFile = self::findLatestFile($sourcePath);

        if (!$latestFile) {
            self::logError('getFileFromLocal', 'Не найдены файлы в формате .xlsx');
            return false;
        }

        $targetPath = $documentRoot . '/upload/receipt_subscription/' . date('d.m.Y') . '/now_import/';

        self::checkAndCreateDirectory($targetPath);

        $newFilePath = $targetPath . basename($latestFile);

        $latestFileObj = new File($latestFile);

        try {
            $latestFileObj->rename($newFilePath);
        } catch (Exception $e) {
            self::logError('getFileFromLocal', 'Ошибка перемещения файла: ' . $e->getMessage());
            return false;
        }

        return $newFilePath;
    }

    /**
     * @param string $path
     * @return bool
     */
    protected static function checkDirectory(string $path): bool
    {
        return Directory::isDirectoryExists($path);
    }

    /**
     * @param string $directory
     * @return false|mixed
     */
    protected static function findLatestFile(string $directory): mixed
    {
        $files = glob($directory . '*.xlsx');
        if (empty($files)) {
            return false;
        }

        usort($files, function ($a, $b) {
            return filectime($b) - filectime($a);
        });

        return $files[0];
    }

    public static function logError($fileName, $message): void
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/local/log/services/receipt_subscription/' . date('d.m.Y') . '/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.txt';
        $logFile = new File($logFilePath);

        $logMessage = date('Y-m-d H:i:s') . " - В файле \"$fileName\" $message. Импорт прерван." . PHP_EOL;

        $failedDirectoryPath = $documentRoot . '/upload/receipt_subscription/' . date('d.m.Y') . '/import_failed/';
        $failedDirectory = new Directory($failedDirectoryPath);

        if (!$failedDirectory->isExists()) {
            $failedDirectory->create();
        }

        $newFilePath = $failedDirectoryPath . basename($fileName);
        $file = new File($fileName);

        $file->rename($newFilePath);
        try {
            if ($logFile->isExists()) {
                $logFile->putContents($logMessage, File::APPEND);
            } else {
                $logFile->putContents($logMessage);
            }
        } catch (Exception $e) {
            die("Не удалось записать сообщение в лог-файл: " . $e->getMessage());
        }
    }

    /**
     * @param string $path
     * @return void
     */
    protected static function checkAndCreateDirectory(string $path): void
    {
        if (!self::checkDirectory($path)) {
            Directory::createDirectory($path);
        }
    }

    /**
     * @param string $path
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function processFile(string $path): void
    {
        try {
            $reader = new Xlsx();
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $worksheet = $spreadsheet->getActiveSheet();
        } catch (Exception $e) {
            self::logError($path, 'Ошибка при загрузке файла: ' . $e->getMessage());
            return;
        }

        $highestRow = $worksheet->getHighestRow();
        $highestColumn = $worksheet->getHighestColumn();

        if (empty($highestColumn)) {
            self::logError($path, 'Ошибка: не удалось определить столбцы в файле.');
            return;
        }

        $headerRow = $worksheet->rangeToArray("A1:$highestColumn" . "1", null, true, true, true);
        $columns = array_flip($headerRow[1]);

        if (!isset($columns['ЕЛС'])) {
            self::logError($path, 'Не найден столбец "ЕЛС".');
            return;
        }
        if (!isset($columns['ЛС'])) {
            self::logError($path, 'Не найден столбец "ЛС".');
            return;
        }
        if (!isset($columns['Признак'])) {
            self::logError($path, 'Не найден столбец "Признак".');
            return;
        }
        if (!isset($columns['E-mail'])) {
            self::logError($path, 'Не найден столбец "E-mail".');
            return;
        }

        $totalRows = 0;
        $emptyElsCount = 0;
        $emptyMarkCount = 0;
        $updatedCount = 0;
        $notFoundCount = 0;

        foreach ($worksheet->rangeToArray('A2:' . $highestColumn . $highestRow, null, true, true, true) as $row) {
            $totalRows++;
            $companyData = null;

            if (!empty($row[$columns['ЕЛС']])) {
                if (isset($row[$columns['Признак']])) {
                    if ($row[$columns['Признак']] == 1) {
                        $companyData = self::getCompanyByEls($row[$columns['ЕЛС']], true);
                    } else {
                        $companyData = self::getCompanyByEls($row[$columns['ЕЛС']], false);
                    }
                } else {
                    self::logCsv($row[$columns['ЕЛС']] . ";" . $row[$columns['ЛС']] . ";" . $row[$columns['Признак']] . ";" . $row[$columns['Дата']] . ";" . $row[$columns['E-mail']] . ";" . "Нет признака" . PHP_EOL);
                    $emptyMarkCount++;
                }
            } else {
                $emptyElsCount++;
                if (!empty($row[$columns['ЛС']])) {
                    $companyData = self::getCompanyByLs($row[$columns['ЛС']]);
                } else {
                    self::logCsv($row[$columns['ЕЛС']] . ";" . $row[$columns['ЛС']] . ";" . $row[$columns['Признак']] . ";" . $row[$columns['Дата']] . ";" . $row[$columns['E-mail']] . ";" . "Нет ЕЛС и ЛС" . PHP_EOL);
                }
            }
            if ($companyData['ID']) {
                if (isset($row[$columns['Признак']])) {
                    $data = self::formatData($row, $columns);
                    if (!empty($data)) {
                        $updateResult = self::processCompany($companyData['ID'], $data);
                        self::addToTimeline($companyData['ID'], $data);
                        if ($updateResult) {
                            self::logCsv($row[$columns['ЕЛС']] . ';' . $row[$columns['ЛС']] . ';' . $row[$columns['Признак']] . ';' . $row[$columns['Дата']] . ';' . $row[$columns['E-mail']] . ';' . 'Успешно' . PHP_EOL);
                            $updatedCount++;
                        }
                    } else {
                        self::logCsv($row[$columns['ЕЛС']] . ";" . $row[$columns['ЛС']] . ";" . $row[$columns['Признак']] . ";" . $row[$columns['Дата']] . ";" . $row[$columns['E-mail']] . ";" . "Некорректный признак" . PHP_EOL);
                    }
                } else {
                    self::logCsv($row[$columns['ЕЛС']] . ';' . $row[$columns['ЛС']] . ';' . $row[$columns['Признак']] . ';' . $row[$columns['Дата']] . ';' . $row[$columns['E-mail']] . ';' . 'Нет признака' . PHP_EOL);
                    $emptyMarkCount++;
                }
            } else {
                self::logCsv($row[$columns['ЕЛС']] . ';' . $row[$columns['ЛС']] . ';' . $row[$columns['Признак']] . ';' . $row[$columns['Дата']] . ';' . $row[$columns['E-mail']] . ';' . 'Не найден объект' . PHP_EOL);
                $notFoundCount++;
            }
        }

        $documentRoot = Application::getDocumentRoot();

        $successDirectoryPath = $documentRoot . '/upload/receipt_subscription/' . date('d.m.Y') . '/import_success_full/';
        $successDirectory = new Directory($successDirectoryPath);

        if (!$successDirectory->isExists()) {
            $successDirectory->create();
        }

        $newFilePath = $successDirectoryPath . basename($path);
        $file = new File($path);

        try {
            self::logSuccess([
                'fileName' => $path,
                'totalRows' => $totalRows,
                'emptyElsCount' => $emptyElsCount,
                'updatedCount' => $updatedCount,
                'notFoundCount' => $notFoundCount,
                'emptyMarkCount' => $emptyMarkCount,
                ]);
            $file->rename($newFilePath);
        } catch (Exception $e) {
            self::logError($path, 'Ошибка при перемещении файла в import_success_full: ' . $e->getMessage());
        }
    }

    /**
     * @param string $els
     * @param bool $subscribe
     * @return array|null
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function getCompanyByEls(string $els, bool $subscribe): array|null
    {
        Loader::includeModule('crm');
        $arrCompany = CompanyTable::getList([
            'order' => ['ID' => 'DESC'],
            'filter' => ['=UF_CRM_1624979509' => $els, '=UF_CRM_1614705167584' => 120],
            'select' => ['ID'],
        ])->fetch();
        if (empty(($arrCompany)) && $subscribe) {
            $arrCompany = CompanyTable::getList([
                'order' => ['ID' => 'DESC'],
                'filter' => ['=UF_CRM_1624979509' => $els],
                'select' => ['ID'],
            ])->fetch();
        }
        return !empty($arrCompany) ? $arrCompany : null;
    }

    /**
     * @param string $ls
     * @return array|null
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function getCompanyByLs(string $ls): array|null
    {
        Loader::includeModule('crm');
        $arrCompany = CompanyTable::getList([
            'order' => ['ID' => 'DESC'],
            'filter' => ['=UF_CRM_1613818666735' => $ls],
            'select' => ['ID'],
        ])->fetch();
        return !empty($arrCompany) ? $arrCompany : null;
    }

    /**
     * @param array $rowData
     * @param array $columns
     * @return array
     */
    public static function formatData(array $rowData, array $columns): array
    {
        $data = [];
        if ($rowData[$columns['Признак']] == 0) {
            $data = ['UF_IS_RECIEVING_MAILING' => false];
        }
        if ($rowData[$columns['Признак']] == 1) {
            $data = ['UF_IS_RECIEVING_MAILING' => true, 'UF_CLIENT_EMAIL' => $rowData[$columns['E-mail']]];
        }
        if ($rowData[$columns['Признак']] == 3) {
            $data = ['UF_CLIENT_EMAIL' => $rowData[$columns['E-mail']]];
        }
        return $data;
    }

    /**
     * @param int $companyId
     * @param array $data
     * @return bool
     * @throws LoaderException
     * @throws Exception
     */
    public static function processCompany(int $companyId, array $data): bool
    {
        Loader::includeModule('crm');
        $updateResult = CompanyTable::update($companyId, $data);

        if ($updateResult->isSuccess()) {
            $message = 'В объекте [' . $companyId . '] были обновлены поля ' . json_encode($data) . '.' . PHP_EOL;
            self::log($message);
            return true;
        } else {
            $errors = $updateResult->getErrorMessages();
            $message = 'Ошибка обновления объекта [' . $companyId . ']: ' . implode(', ', $errors) . "\n";
            self::log($message);
            return false;
        }
    }

    /**
     * @param int $companyId
     * @param array $data
     * @throws ArgumentException
     */
    public static function addToTimeline(int $companyId, array $data): void
    {
        $text = 'В рамках загрузки реестра подписки на эл. квитанцию на данном объекте были изменены следующие поля:' . PHP_EOL . PHP_EOL;
        if (isset($data['UF_IS_RECIEVING_MAILING'])) {
            $text .= 'Подписка: ';
            if ($data['UF_IS_RECIEVING_MAILING']) {
                $text .= 'ДА.';
            } else {
                $text .= 'НЕТ.';
            }
            $text .= PHP_EOL;
        }
        if (isset($data['UF_CLIENT_EMAIL'])) {
            $text .= 'Email клиента: ' . $data['UF_CLIENT_EMAIL'] . '.';
        }
        CommentEntry::create([
            'AUTHOR_ID' => 3073,
            'TEXT' => $text,
            'SETTINGS' => ['HAS_FILES' => 'N'],
            'BINDINGS' => [['ENTITY_TYPE_ID' => CCrmOwnerType::Company, 'ENTITY_ID' => $companyId]],
        ]);
    }

    /**
     * @param array $parameters
     * @return void
     */
    public static function logSuccess(array $parameters): void
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/local/log/services/receipt_subscription/' . date('d.m.Y') . '/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.txt';
        $logFile = new File($logFilePath);

        $logMessage = date('Y-m-d H:i:s') . ' - файл ' . $parameters['fileName'] . ' полностью успешно импортирован.' . PHP_EOL;
        $logMessage .= 'Всего прочитано строк без учета шапки: ' . $parameters['totalRows'] . PHP_EOL;
        $logMessage .= 'Количество строк с пустым ЕЛС: ' . $parameters['emptyElsCount'] . PHP_EOL;
        $logMessage .= 'Количество строк с пустым Признаком: ' . $parameters['emptyMarkCount'] . PHP_EOL;
        $logMessage .= 'Количество обновленных объектов: ' . $parameters['updatedCount'] . PHP_EOL;
        $logMessage .= 'Количество объектов ненайденных по ЕЛС: ' . $parameters['notFoundCount'] . PHP_EOL;
        try {
            if ($logFile->isExists()) {
                $logFile->putContents($logMessage, File::APPEND);
            } else {
                $logFile->putContents($logMessage);
            }
        } catch (Exception $e) {
            die('Не удалось записать сообщение в лог-файл: ' . $e->getMessage());
        }
    }

    /**
     * @param string $message
     * @return void
     */
    public static function log(string $message): void
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/local/log/services/receipt_subscription/' . date('d.m.Y') . '/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.txt';
        $logFile = new File($logFilePath);

        try {
            if ($logFile->isExists()) {
                $logFile->putContents($message, File::APPEND);
            } else {
                $logFile->putContents($message);
            }
        } catch (Exception $e) {
            die('Не удалось записать сообщение в лог-файл: ' . $e->getMessage());
        }
    }

    /**
     * @param string $message
     * @return void
     */
    public static function logCsv(string $message): void
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/local/log/services/receipt_subscription/' . date('d.m.Y') . '/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.csv';
        $logFile = new File($logFilePath);

        try {
            if (!$logFile->isExists()) {
                $logFile->putContents("ЕЛС;ЛС;Признак;Дата;E-mail;Статус" . PHP_EOL);
            }
            $logFile->putContents($message, File::APPEND);
        } catch (Exception $e) {
            die('Не удалось записать сообщение в лог-файл: ' . $e->getMessage());
        }
    }
}