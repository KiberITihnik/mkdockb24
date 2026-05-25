<?php
namespace Local\Uploads\Ul\Pu;

use Bitrix\Main\Application;
use Bitrix\Main\DB\SqlQueryException;
use CIBlockElement;
use Local\Integrations\Tools\CsvFiles\CsvFileService;
use Local\Integrations\Tools\Files\FileService;

/**
 * Используется для предварительной подготовки и задания параметров для загрузки информации из БЮЛ.
 */
final class Service
{
    private const DIR_ROOT = '/home/bitrix/www';
    private const DIR_SOURCE = '/home/bitrix/intdb';
    private const DIR_ROOT_LOG = self::DIR_ROOT . '/local/log/uploads/ul';
    private const FILE_INTEGRATION_EXEC = self::DIR_ROOT . '/local/lib/uploads/ul/pu/main.php';
    private const FILE_RELATION_EXEC = self::DIR_ROOT . '/local/lib/uploads/ul/pu/relation.php';
    private const UL_PROVIDERS =
        [
            'BUL',
        ];
    private const DATA_TYPES =
        [
            'METERING_DEVICES' => 'METERING_DEVICES',
            'VOLTAGE_TRANSFORMERS' => 'VOLTAGE_TRANSFORMERS',
            'CURRENT_TRANSFORMERS' => 'CURRENT_TRANSFORMERS',
            'PU_TR_RELATION' => 'PU_TR_RELATION',
        ];
    private const PREFIXES = [
        self::DATA_TYPES['METERING_DEVICES'] => 'pu',
        self::DATA_TYPES['VOLTAGE_TRANSFORMERS'] => 'tn',
        self::DATA_TYPES['CURRENT_TRANSFORMERS'] => 'tt',
        self::DATA_TYPES['PU_TR_RELATION'] => 'relation',
    ];
    private const PROVIDER_FILES =
        [
            'BUL' =>
                [
                    self::DATA_TYPES['METERING_DEVICES']  => '/out_ul4_pu.csv',
                    self::DATA_TYPES['VOLTAGE_TRANSFORMERS']  => '/out_ul5_tn.csv',
                    self::DATA_TYPES['CURRENT_TRANSFORMERS'] => '/out_ul6_tt.csv',
                    self::DATA_TYPES['PU_TR_RELATION'] => '/out_ul7_mtr_item.csv',
                ],
        ];

    private const CSV_FILE_KEYS =
        [
            self::DATA_TYPES['METERING_DEVICES']  => ['MTR_ID', 'ACCT_ID', 'ACCOUNT_NUMBER', 'NET_COMPANY', 'EO_TYPE', 'PREMISE_NAME', 'SERIAL_NBR', 'TYPE_PU', 'PP_MPI_PU', 'MPI_LET_PU', 'OP_MPI_PU', 'ADDRESS'],
            self::DATA_TYPES['VOLTAGE_TRANSFORMERS']  => ['ITEM_ID', 'ACCT_ID', 'ACCOUNT_NUMBER', 'MOD_NAME_TN', 'PP_MPI_TN', 'MPI_LET_TN', 'OP_MPI_TN'],
            self::DATA_TYPES['CURRENT_TRANSFORMERS'] => ['ITEM_ID', 'ACCT_ID', 'ACCOUNT_NUMBER', 'MOD_NAME_TT', 'PP_MPI_TT', 'MPI_LET_TT', 'OP_MPI_TT'],
            self::DATA_TYPES['PU_TR_RELATION'] => ['MTR_ID', 'ITEM_ID', 'ACCT_ID', 'ACCOUNT_NUMBER'],
        ];
    private const CSV_FILE_PARTS =
        [
            self::DATA_TYPES['METERING_DEVICES']  => 10,
            self::DATA_TYPES['VOLTAGE_TRANSFORMERS']  => 1,
            self::DATA_TYPES['CURRENT_TRANSFORMERS'] => 2,
            self::DATA_TYPES['PU_TR_RELATION'] => 10,
        ];
    private const LOG_DATE_FORMAT = 'd-m-Y H:i:s';
    /** @var int ID элемента "ЮЛ" для инфоблока "Типы лицевых счетов" */
    private const UL_ID = 3442376;

    public static function startUpload(string $provider): void
    {
        $provider = strtoupper(trim($provider));
        echo 'Время старта загрузки данных из "' . $provider . '": ' . date(self::LOG_DATE_FORMAT) . PHP_EOL;

        // Проверяем корректность параметра $provider
        if (!in_array($provider, self::UL_PROVIDERS)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Неизвестный поставщик ЮЛ: ' . $provider . PHP_EOL;
            return;
        }

        // Создаём массив с путями до папок с логами
        $providerPrefix = strtolower(trim($provider));
        $logDirectories = [
            'DIR_ROOT_LOG' => self::DIR_ROOT_LOG,
            'DIR_LOG' => self::DIR_ROOT_LOG . '/pu_' . $providerPrefix . '/log',
            'DIR_DONE' => self::DIR_ROOT_LOG . '/pu_' . $providerPrefix . '/done',
            'DIR_PARTS' => self::DIR_ROOT_LOG . '/pu_' . $providerPrefix . '/tmp/parts',
            'DIR_PART_LOGS' => self::DIR_ROOT_LOG . '/pu_' . $providerPrefix . '/tmp/logs',
            'DIR_PART_ERRORS' => self::DIR_ROOT_LOG . '/pu_' . $providerPrefix . '/tmp/errors',
        ];
        if (!FileService::createDirectoryPool($logDirectories)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось создать необходимые каталоги, проверьте разрешения.' . PHP_EOL;
            return;
        }

        // Проверяем, что файлы для загрузки существуют
        $sourceFileNames = self::getSourceFilesNames($provider);
        if (!FileService::checkPoolFilesExist($sourceFileNames, self::DIR_SOURCE)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Некоторые исходные файлы не найдены, проверьте файлы.' . PHP_EOL;
            return;
        }

        // Проверяем кодировку загрузочных файлов
        if (!CsvFileService::checkPoolCsvFilesEncode($sourceFileNames, self::DIR_SOURCE)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Некоторые исходные файлы имеют неправильную кодировку, проверьте кодировку.' . PHP_EOL;
            return;
        }

        // Проверяем корректность заголовков в загрузочных файлах
        $mapFileNameToCsvHeaders = self::getMapFileNameToCsvHeaders($provider);
        $files = array_keys($mapFileNameToCsvHeaders);
        $headers = array_values($mapFileNameToCsvHeaders);
        if (!CsvFileService::checkPoolCsvFileHeaders($files, self::DIR_SOURCE, $headers)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Некоторые CSV-заголовки исходных файлов неверны, проверьте CSV-заголовки.' . PHP_EOL;
            return;
        }
        unset($mapFileNameToCsvHeaders, $files, $headers);

        if (!FileService::clearDirectoryByFileMask($logDirectories['DIR_PARTS'], '/*.csv')) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось очистить каталог "' . $logDirectories['DIR_PARTS'] . '", проверьте права доступа.' . PHP_EOL;
            return;
        }

        if (!FileService::clearDirectoryByFileMask($logDirectories['DIR_PART_LOGS'], '/*.log')) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось очистить каталог "' . $logDirectories['DIR_PART_LOGS'] . '", проверьте права доступа.' . PHP_EOL;
            return;
        }

        if (!FileService::clearDirectoryByFileMask($logDirectories['DIR_PART_ERRORS'], '/*.log')) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось очистить каталог "' . $logDirectories['DIR_PART_ERRORS'] . '", проверьте права доступа.' . PHP_EOL;
            return;
        }

        echo date(self::LOG_DATE_FORMAT) . '  |  Проверка исходных файлов и очистка временных файлов завершена успешно.' . PHP_EOL;

        /*$deletedElementsNumber = self::deleteAllPUULData();
        if (is_int($deletedElementsNumber)) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Количество удалённых элементов: ' . $deletedElementsNumber . PHP_EOL;
        } else {
            return;
        }*/

        foreach (self::DATA_TYPES as $dataType) {
            $sourceFile = self::DIR_SOURCE . self::PROVIDER_FILES[$provider][$dataType];
            $destinationFilenameMask = $logDirectories['DIR_PARTS'] . '/' . self::PREFIXES[$dataType] . '_part_';

            $csvFileService = new CsvFileService();
            $partsCount = $csvFileService->splitCsvFileToParts(
                $sourceFile,
                $destinationFilenameMask,
                true,
                self::CSV_FILE_PARTS[$dataType]
            );
            if (!$partsCount) {
                echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось разделить исходные файлы на части, проверьте права доступа.' . PHP_EOL;
                return;
            }

            echo date(self::LOG_DATE_FORMAT) . '  |  Исходные файлы успешно разделены на ' . $partsCount . ' часть(-ей).' . PHP_EOL;

            $configSet = [
                'DATA_TYPE' => $dataType,
                'CSV_FILE_HEADERS' => self::CSV_FILE_KEYS[$dataType],
            ];
            for ($i = 1 ; $i <= $partsCount; $i++) {
                $configSet['ERROR_LOG_FILE_PATH'] = $logDirectories['DIR_PART_ERRORS'] . '/' . self::PREFIXES[$dataType] . '_part_' . $i . '.log';
                $configSet['PART_FILE'] = $destinationFilenameMask . $i . '.csv';
                $config = base64_encode(json_encode($configSet));

                $logFile = $logDirectories['DIR_PART_LOGS'] . '/' . self::PREFIXES[$dataType] . '_part_' . $i . '.log';

                if ($dataType != self::DATA_TYPES['PU_TR_RELATION']) {
                    if ($i === $partsCount) {
                        exec('php ' . self::FILE_INTEGRATION_EXEC . ' ' . $config . ' > ' . $logFile);
                    } else {
                        exec('php ' . self::FILE_INTEGRATION_EXEC . ' ' . $config . ' > ' . $logFile . ' &');
                    }
                } else {
                    if ($i === $partsCount) {
                        exec('php ' . self::FILE_RELATION_EXEC . ' ' . $config . ' > ' . $logFile);
                    } else {
                        exec('php ' . self::FILE_RELATION_EXEC . ' ' . $config . ' > ' . $logFile . ' &');
                    }
                }

            }

        }

        echo date(self::LOG_DATE_FORMAT) . '  |  Обработка всех частей завершена успешно.' . PHP_EOL;

        if (!FileService::movePoolFiles($sourceFileNames, self::DIR_SOURCE, $logDirectories['DIR_DONE'])) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! Не удалось переместить некоторые исходные файлы, проверьте разрешения.' . PHP_EOL;
            return;
        } else {
            echo date(self::LOG_DATE_FORMAT) . '  |  Исходные файлы успешно перемещены в каталог: ' . $logDirectories['DIR_DONE'] . PHP_EOL;
        }

        echo 'Время завершения загрузки данных из "' . $provider . '": ' . date(self::LOG_DATE_FORMAT) . PHP_EOL;
    }

    /**
     * Возвращает названия файлов для конкретного поставщика данных ЮЛ.
     *
     * @param string $provider
     * @return array
     */
    private static function getSourceFilesNames(string $provider): array
    {
        $arFiles = [];
        foreach (self::PROVIDER_FILES[$provider] as $fileName)
        {
            $arFiles[] = $fileName;
        }
        return $arFiles;
    }

    private static function getMapFileNameToCsvHeaders(string $provider): array
    {
        $map = [];
        foreach (self::DATA_TYPES as $dataType) {
            $map[self::PROVIDER_FILES[$provider][$dataType]] = self::CSV_FILE_KEYS[$dataType];
        }
        return $map;
    }

    private static function deleteAllPUULData(): false|int
    {
        try {
            if (!\Bitrix\Main\Loader::includeModule('iblock')) {
                return false;
            }
        } catch (\Bitrix\Main\LoaderException $e) {
            echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
            return false;
        }

        $puElementList = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => CS_IBLOCK_METERING_DEVICES_ID,
                '=PROPERTY_TIP_LITSEVOGO_SCHYETA' => self::UL_ID
            ],
            false,
            false,
            ['ID']
        );

        $allElements = [];
        while ($puElement = $puElementList->Fetch()) {
            $allElements[] = $puElement;
        }
        unset($puElementList, $puElement);

        $trElementList = \CIBlockElement::GetList(
            ['ID' => 'ASC'],
            [
                'IBLOCK_ID' => CS_IBLOCK_TRANSFORMERS_ID,
            ],
            false,
            false,
            ['ID']
        );

        while ($trElement = $trElementList->Fetch()) {
            $allElements[] = $trElement;
        }
        unset($trElementList, $trElement);

        $connection = Application::getConnection();
        $deletedElementsCounter = 0;

        foreach ($allElements as $element) {
            try {
                $connection->StartTransaction();
            } catch (SqlQueryException $e) {
                echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
                return false;
            }
            if (!CIBlockElement::Delete($element['ID'])) {
                try {
                    $connection->rollbackTransaction();
                } catch (SqlQueryException $e) {
                    echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
                    return false;
                }
            }
            else {
                try {
                    $connection->commitTransaction();
                } catch (SqlQueryException $e) {
                    echo date(self::LOG_DATE_FORMAT) . '  |  Ошибка! ' . $e->getMessage() . PHP_EOL;
                    return false;
                }
            }
            $deletedElementsCounter++;
        }
        return $deletedElementsCounter;
    }
}