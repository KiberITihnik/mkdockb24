<?php
namespace Lib\Crm\Deal;

use Bitrix\Crm\Service\Container;
use Bitrix\Intranet\CurrentUser;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\IO\File;
use Bitrix\Main\IO\FileNotFoundException;
use Bitrix\Main\SystemException;
use Exception;

class AppealMPI
{
    /** @var string Путь к папке для обработки файлов */
    private string $inputDir;

    /** @var string Путь к папке для обработанных файлов */
    private string $processedDir;

    /** @var string Путь к папке для файлов с ошибками */
    private string $errorDir;

    /** @var string Путь к лог-файлу */
    private string $logFile;

    /** @var array Конфигурация обработчика */
    private array $config;

    private int $maxCountDir = 30;

    private string $fieldIdFile = 'UF_CRM_1615486334735';

    private array $arMapsDescription = [
        'Номер договора',
        'Наименование потребителя',
        'Адрес ЭО',
        'Наименование ЭО',

        'Номер ПУ',
        'Модель ПУ',
        'Квартал ПП',
        'Год ПП',
        'МПИ',
        'Квартал ОП',
        'Год ОП',

        'Тип ТТ',
        'Квартал ПП1',
        'Год ПП1',
        'МПИ1',
        'Квартал ОП1',
        'Год ОП1',

        'Тип ТН',
        'Квартал ПП2',
        'Год ПП2',
        'МПИ2',
        'Квартал ОП2',
        'Год ОП2',

        'Признак встроенного помещения (да=помещение в МКД; нет=за пределами МКД)',
        'Сетевая организация ТП',
    ];
    /**
     * Конструктор класса
     *
     * @param string $inputDir Папка с файлами для обработки
     * @param array $config Дополнительные настройки
     * @throws Exception
     */
    public function __construct(string $inputDir, array $config = [])
    {
        $this->inputDir = rtrim($inputDir, '/') . '/';

        $this->config = array_merge([
            'processed_dir' => $this->inputDir . date('d.m.Y') . '/processed/',
            'error_dir' => $this->inputDir . date('d.m.Y') . '/errors/',
            'log_file' => $this->inputDir . date('d.m.Y') . '/log/processing.log',
            'allowed_extensions' => ['xlsx', 'xls'],
            'max_execution_time' => 3600,
            'memory_limit' => '512M'
        ], $config);

        $this->processedDir = $this->config['processed_dir'];
        $this->errorDir = $this->config['error_dir'];
        $this->logFile = $this->config['log_file'];

        $this->createDirectories();
    }

    /**
     * Основной метод запуска обработки
     */
    public function process(): void
    {
        try {
            $this->log('/*****************************/');
            $this->log('Начало обработки файлов');
            $this->setMemoryLimits();

            $files = $this->getFilesToProcess();

            if (empty($files)) {
                $this->log('Файлы для обработки не найдены!');
                return;
            }

            $this->log('Найдено файлов: ' . count($files));

            foreach ($files as $file) {
                $this->processFile($file);
            }

            $this->log('Обработка завершена успешно');
        } catch (Exception $e) {
            $this->logException($e);
        }
    }

    /**
     * Обработка одного файла
     *
     * @param string $filePath Полный путь к файлу
     * @throws Exception
     */
    private function processFile(string $filePath): void
    {
        $filename = basename($filePath);
        $this->log("Начало обработки файла: {$filename}");

        try {
            $this->processFileContent($filePath);
            $this->moveFile($filePath, $this->processedDir);
            $this->log("Файл успешно обработан: {$filename}");
        } catch (Exception $e) {
            $this->logException($e, $filename);
            $this->moveFile($filePath, $this->errorDir);
        }
    }

    /**
     * Логика обработки содержимого файла
     *
     * @param string $filePath Полный путь к файлу
     * @throws SystemException
     */
    private function  processFileContent(string $filePath): void
    {
        $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
        $pattern = '/^\d+\s*кв\s*[-_]?\s*\d{4}$/iu';

        foreach ($spreadsheet->getSheetNames() as $sheetName) {
            if (preg_match($pattern, $sheetName)) {
                $worksheet = $spreadsheet->getSheetByName($sheetName);
                $this->log("Обрабатывается лист: " . $sheetName . ' файла '. basename($filePath));

                $contractNumberColumn = null;
                $headerRow = $worksheet->getRowIterator(1)->current();
                $cellIterator = $headerRow->getCellIterator();

                foreach ($cellIterator as $cell) {
                    $value = $cell->getValue();
                    if (mb_strtolower($value) === 'номер договора') {
                        $contractNumberColumn = $cell->getColumn();
                        break;
                    }
                }

                if (!$contractNumberColumn)
                    throw new Exception("Столбец 'Номер договора' не найден в листе: $sheetName");

                $headerRow = $worksheet->getRowIterator()->current();
                $headers = [];
                foreach ($headerRow->getCellIterator() as $cell) {
                    $column = $cell->getColumn();
                    $headers[$column] = $cell->getValue(); // Сохраняем заголовок для каждой колонки
                }


                $rowIterator = $worksheet->getRowIterator(2);

                foreach ($rowIterator as $row) {
                    $rowData = [
                        'contract_number' => $worksheet->getCell($contractNumberColumn . $row->getRowIndex())->getValue(),
                        'index' => $row->getRowIndex(),
                        'filePath' => $filePath,
                        'full_row' => []
                    ];
                    
                    foreach ($row->getCellIterator() as $cell) {
                        $rowData['full_row'][$headers[$cell->getColumn()] ?? $cell->getColumn()] = $cell->getValue();
                    }

                    $this->processRowData($rowData);
                }
            }else{
                $this->log("Лист - {$sheetName} - не соответствует шаблону \"№ кв YYYY\"");
            }
        }

    }

    /**
     * Обработка строки данных
     *
     * @param array $rowData Данные строки
     * @throws SystemException
     */
    private function processRowData(array $rowData): void
    {
        if (empty($rowData['contract_number'])) {
            $this->log('Пустой номер договора в строке: ' . $rowData['index']);
            return;
        }

        $contractNumber = trim($rowData['contract_number']);

        $company = $this->findCompanyByContractNumber($contractNumber);

        if (!$company) {
            $this->log("Компания с номером договора '{$contractNumber}' не найдена");
            return;
        }

        $this->createDealForCompany($company, $rowData['filePath'], $rowData['full_row']);
    }

    /**
     * Создание сделки для компании
     */
    private function createDealForCompany($company, $filePath, $fullRow): void
    {
        $factory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $idFile = $this->addFileNewDynamic($filePath, $factory->getFieldsCollection()->getField($this->fieldIdFile));
        $deal = $factory->createItem([
            'COMPANY_ID' => $company->getId(),
            'ASSIGNED_BY_ID' => 3073,
            'UF_CRM_GROUP_THEME' => 3439061,
            'UF_CRM_THEME_OBRASHCHENIYA' => 3447901,
            'SOURCE_ID' => 13,
            $this->fieldIdFile => [$idFile],
            'UF_CRM_1615535331993' => $this->formatMappedData($fullRow),
        ]);
        $saveOperation = $factory->getAddOperation($deal)->disableCheckAccess()->disableCheckWorkflows();

        $operationResult = $saveOperation->launch();

        if ( $operationResult->isSuccess() )
        {
            $this->log("Для объекта {$company->getTitle()} успешно создано обращение - №".$operationResult->getId());
        }
        else
        {
            $this->log("Ошибка создания обращения для объекта {$company->getTitle()}. ".implode("\n", $operationResult->getErrorMessages()));
        }
    }

    private function formatMappedData(array $rowData): string
    {
        $resultArray = [];

        foreach ($this->arMapsDescription as $key) {
            if (isset($rowData[$key]) && $rowData[$key] !== '' && $rowData[$key] !== null) {
                $resultArray[$key] = $rowData[$key];
            }
        }

        if (empty($resultArray)) {
            return 'Нет данных для отображения';
        }

        return implode(PHP_EOL, array_map(
            fn($k, $v) => $k . ': ' . $v,
            array_keys($resultArray),
            array_values($resultArray)
        ));
    }

    /**
     * Поиск компании по номеру договора (в TITLE или кастомном поле)
     */
    private function findCompanyByContractNumber(string $contractNumber): ?\Bitrix\Main\ORM\Objectify\EntityObject
    {
        $factory = Container::getInstance()->getFactory(\CCrmOwnerType::Company);

        $query = new \Bitrix\Main\Entity\Query($factory->getDataClass());
        $query->setSelect(['ID', 'TITLE']);
        $query->setFilter([
            'LOGIC' => 'OR',
            ['=TITLE' => $contractNumber],
            ['=UF_CRM_1614707290191' => $contractNumber]
        ]);

        $query->setLimit(1);
        $result = $query->exec()->fetchObject();

        return $result ?: null;
    }

    /**
     * Получение списка файлов для обработки
     *
     * @return array Массив путей к файлам
     */
    private function getFilesToProcess(): array
    {
        $files = [];
        $allowedExtensions = $this->config['allowed_extensions'] ?? ['xlsx', 'xls'];

        try {
            $directory = new Directory($this->inputDir);

            if (!$directory->isExists()) {
                $this->log("Директория для обработки не существует: {$this->inputDir}");
                return [];
            }

            foreach ($directory->getChildren() as $child) {
                if ($child instanceof File) {
                    $extension = strtolower($child->getExtension());

                    if (in_array($extension, $allowedExtensions)) {
                        $files[] = $child->getPath();
                    }
                }
            }
        } catch (Exception $e) {
            $this->logException($e);
            return [];
        }

        return $files;
    }

    /**
     * Перемещение файла в целевую директорию
     *
     * @param string $source Исходный путь
     * @param string $targetDir Целевая директория
     * @throws Exception
     */
    private function moveFile(string $source, string $targetDir): void
    {
        $filename = basename($source);
        $target = $targetDir . $filename;

        if (!rename($source, $target)) {
            throw new Exception("Не удалось переместить файл: {$filename}");
        }
    }

    /**
     * Логирование исключения
     *
     * @param Exception $e Исключение
     * @param string|null $filename Имя файла
     */
    private function logException(Exception $e, ?string $filename = null): void
    {
        $context = $filename ? " [Файл: {$filename}]" : "";
        $message = "ОШИБКА{$context}: {$e->getMessage()}";
        $trace = "Трейс:\n" . $e->getTraceAsString();

        $this->log($message);
        $this->log($trace);
    }

    /**
     * Запись в лог-файл
     *
     * @param string $message Сообщение
     */
    private function log(string $message): void
    {
        $timestamp = date('[Y-m-d H:i:s]');
        $logEntry = "{$timestamp} {$message}\n";

        file_put_contents($this->logFile, $logEntry, FILE_APPEND);
    }

    /**
     * Установка лимитов выполнения
     */
    private function setMemoryLimits(): void
    {
        ini_set('max_execution_time', $this->config['max_execution_time']);
        ini_set('memory_limit', $this->config['memory_limit']);
    }

    /**
     * Создание директории, если она не существует
     * @throws FileNotFoundException
     */
    private function createDirectories(): void
    {
        $this->createDirectory($this->processedDir);
        $this->createDirectory($this->errorDir);
        $this->createDirectory(dirname($this->logFile));

        $this->cleanOldDirectories($this->inputDir, $this->maxCountDir);
    }

    private function createDirectory(string $path): void
    {
        try {
            $directory = new Directory($path);
            if (!$directory->isExists()) {
                $directory->create();
            }
        } catch (Exception $e) {
            $this->log("Failed to create directory {$path}: " . $e->getMessage());
        }
    }

    /**
     * Удаляет старые папки если превышено максимальное количество
     * @throws FileNotFoundException
     */
    private function cleanOldDirectories(string $basePath, int $maxCount): void
    {
        $mainDirectory = new Directory($basePath);

        if (!$mainDirectory->isExists()) {
            return;
        }

        $children = $mainDirectory->getChildren();
        $directories = [];

        foreach ($children as $child) {
            if ($child instanceof Directory) {
                $directories[] = [
                    'path' => $child->getPath(),
                    'mtime' => $child->getModificationTime()
                ];
            }
        }

        usort($directories, function($a, $b) {
            return $a['mtime'] <=> $b['mtime'];
        });

        while (count($directories) > $maxCount) {
            $oldestDir = array_shift($directories);
            $this->deleteDirectoryRecursive($oldestDir['path']);
        }
    }

    /**
     * Рекурсивно удаляет директорию
     */
    private function deleteDirectoryRecursive(string $path): void
    {
        try {
            $directory = new Directory($path);

            if ($directory->isExists()) {
                foreach ($directory->getChildren() as $child) {
                    if ($child instanceof Directory) {
                        $this->deleteDirectoryRecursive($child->getPath());
                    } elseif ($child instanceof File) {
                        $child->delete();
                    }
                }
                $directory->delete();
            }
        } catch (\Exception $e) {
            $this->log("Failed to delete directory {$path}: " . $e->getMessage());
        }
    }

    /**
     * Запуск обработки в фоновом режиме
     */
    public static function startBackgroundProcessing(): string
    {
        $scriptPath = $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/cron/runCreateDealXlsx.php';
        $command = "/usr/bin/php -f {$scriptPath} > /dev/null 2>&1 &";
        shell_exec($command);

        return __METHOD__ . '();';
    }

    protected function addFileNewDynamic($id, $field): ?int
    {
        $fileUploader = Container::getInstance()->getFileUploader();
        return $fileUploader->saveFileTemporary($field, \CFile::makeFileArray($id));
    }
}