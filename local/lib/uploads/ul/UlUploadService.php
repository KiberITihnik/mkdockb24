<?php
namespace Local\Uploads\Ul;

use Bitrix;

//  This class is ready to change: Local\Integrations\Tools -> Local\Tools
use Local\Integrations\Tools;


class UlUploadService
{
    const DIR_ROOT = '/home/bitrix/www';
    const DIR_SOURCE = '/home/bitrix/intdb';
    const DIR_LOG    = self::DIR_ROOT.'/local/log/uploads/ul';

    const FILE_INTEGRATION_EXEC = self::DIR_ROOT.'/local/lib/uploads/ul/main.php';

    const UL_PROVIDERS =
    [
        'BUL',
        'NESK',
        'ASKUTE',
    ];

    const KEYS =
    [
        'DATA_SET'  => 'DATA_SET',
        'CONTACTS'  => 'CONTACTS',
        'RELATIONS' => 'RELATIONS',
    ];

    const PROVIDER_FILES =
    [
        'BUL' =>
            [
                self::KEYS['DATA_SET']  => '/out_ul1.csv',
                self::KEYS['CONTACTS']  => '/out_ul2.csv',
                self::KEYS['RELATIONS'] => '/out_ul3.csv',
            ],
        'NESK' =>
            [
                self::KEYS['DATA_SET']  => '/nesk_dataset.csv',
                self::KEYS['CONTACTS']  => '/nesk_contacts.csv',
                self::KEYS['RELATIONS'] => '/nesk_relations.csv',
            ],
        'ASKUTE' =>
            [
                self::KEYS['DATA_SET']  => '/askute_dataset.csv',
                self::KEYS['CONTACTS']  => '/askute_contacts.csv',
                self::KEYS['RELATIONS'] => '/askute_relations.csv',
            ],
    ];

    const CSV_FILE_KEYS =
    [
        self::KEYS['DATA_SET']  => ['KOD_USL','ACCT_ID','ACCOUNT_NUMBER','SHORT_NM','INN','LOC_ADDR','SETUP_DT','CLS_DOG','PER_NAME','GRUZ_NAME','ADDRESS_DESCR','POSTAL_ADDRESS','GRUZ_ADDERSS','DL_PHONE','DL_EMAIL','ACCT_DEP_NAME','UCHASTOK','AGENCY_ENERGOUCHET','SECTOR_ENERGOUCHET','LKK','EDO','CONTRACT_NAME','SPETC_RASHET_PHONE','SPETC_RASHET_EMAIL','PER_ID_SPETC_RASHET','ESTIMATR_NAME','SPETC_DOG_PHONE','SPETC_DOG_EMAIL','PER_ID_SPETC_DOG','CURRENT_DEBT','SALDO_LAST','LAST_CLOSED_PERIOD','SUM_DEBT','PAYMAENT','SUM_NOT_DEBT','PENI','LAST_PAYMENT_DATE','USERS_COMMENT','DATE_UPDATE','KPP','EXECUTOR_NAME','PER_ID_SPETC_EXECUTOR'],
        self::KEYS['CONTACTS']  => ['CONTACT_ID','PER_REL_TYPE_CD','DESCR12','COMENT','PHONE','EMAIL'],
        self::KEYS['RELATIONS'] => ['CONTACT_ID','ACCT_ID'],
    ];

    const BUL_CSV_FILE_KEYS_DATA_SET = ['KOD_USL','ACCT_ID','ACCOUNT_NUMBER','SHORT_NM','INN','LOC_ADDR','SETUP_DT','CLS_DOG','PER_NAME','GRUZ_NAME','ADDRESS_DESCR','POSTAL_ADDRESS','GRUZ_ADDERSS','DL_PHONE','DL_EMAIL','ACCT_DEP_NAME','UCHASTOK','AGENCY_ENERGOUCHET','SECTOR_ENERGOUCHET','LKK','EDO','CONTRACT_NAME','SPETC_RASHET_PHONE','SPETC_RASHET_EMAIL','PER_ID_SPETC_RASHET','ESTIMATR_NAME','SPETC_DOG_PHONE','SPETC_DOG_EMAIL','PER_ID_SPETC_DOG','CURRENT_DEBT','SALDO_LAST','LAST_CLOSED_PERIOD','SUM_DEBT','PAYMAENT','SUM_NOT_DEBT','PENI','LAST_PAYMENT_DATE','USERS_COMMENT','DATE_UPDATE','KPP','EXECUTOR_NAME','PER_ID_SPETC_EXECUTOR', 'NETCOMPANY_NAME'];

    const LOG_DATE_FORMAT = 'H:i:s';
    const LOG_TMP_PARTS_FILE_MASK = '/Part_';

    const MASTER_TMP_CONTACTS_TABLE   = 'ul_master_tmp_contacts';
    const MASTER_TMP_RELATIONS_TABLE  = 'ul_master_tmp_relations';
    const MASTER_COMPANY_IMPORT_TABLE = 'ul_master_company_import';
    const MASTER_CONTACT_ID_MAP_TABLE = 'ul_master_contact_id_map';

    private int $LOG_TMP_PARTS_COUNT = 50;

    private string $ulProvider = '';
    private string $pvTmpContactsTable = '';
    private string $pvTmpRelationsTable = '';
    private string $pvCompanyImportTable = '';
    private string $pvContactIdMapTable = '';

    private string $DIR_LOG_LOG = '';
    private string $DIR_LOG_DONE = '';
    private string $DIR_LOG_TMP_PARTS = '';
    private string $DIR_LOG_TMP_LOGS = '';

    private $csvFileService;


    public function __construct(string $provider, int $parts = 0)
    {
        $this->ulProvider = strtoupper(trim($provider));

        if (!is_int($parts) || $parts === 0) die("Unknown parts count: $parts".PHP_EOL);
        if ($parts > 4 || $parts < 101) $this->LOG_TMP_PARTS_COUNT = $parts;

        $isKnownProvider = in_array($this->ulProvider, self::UL_PROVIDERS);
        if (!$isKnownProvider) die("Unknown UL provider: $provider".PHP_EOL);

        $providerPrefix   = strtolower($this->ulProvider);
        $this->pvTmpContactsTable   = 'tmp_ul_'.$providerPrefix.'_contacts';
        $this->pvTmpRelationsTable  = 'tmp_ul_'.$providerPrefix.'_relations';
        $this->pvCompanyImportTable = 'ul_'.$providerPrefix.'_company_import';
        $this->pvContactIdMapTable  = 'ul_'.$providerPrefix.'_contact_id_map';

        $this->DIR_LOG_LOG       = self::DIR_LOG.'/'.$providerPrefix.'/log';
        $this->DIR_LOG_DONE      = self::DIR_LOG.'/'.$providerPrefix.'/done';
        $this->DIR_LOG_TMP_PARTS = self::DIR_LOG.'/'.$providerPrefix.'/tmp/parts';
        $this->DIR_LOG_TMP_LOGS  = self::DIR_LOG.'/'.$providerPrefix.'/tmp/logs';

        $this->csvFileService = new Tools\CsvFiles\CsvFileService();
    }

    public function execute()
    {
            echo date(self::LOG_DATE_FORMAT)."  Start to upload UL, provider: '$this->ulProvider'".PHP_EOL.PHP_EOL;

        $res = self::checkAndCreateNeededDirectories();
        if ($res === false) die('Error: can not create needed directories. Check permissions'.PHP_EOL);

        $sourceFileNames = self::createSourceFilesNames();
        $res = Tools\Files\FileService::checkPoolFilesExist($sourceFileNames, self::DIR_SOURCE);
        if ($res === false) {
            \Bitrix\Main\Mail\Event::send([
                'EVENT_NAME' => 'BILLING_UPLOAD_ERROR',
                'LID' => 's1',
                'C_FIELDS' => [
                    'BILLING_NAME' => $this->ulProvider,
                ]
            ]);
            die('Error: some source files not found. Check files' . PHP_EOL);
        }

        /*$res = self::checkSourceFilesDate($sourceFileNames, self::DIR_SOURCE);
        if ($res === false) die('Error: some source files create data is not Today.'.PHP_EOL);*/

        $res = Tools\CsvFiles\CsvFileService::checkPoolCsvFilesEncode($sourceFileNames, self::DIR_SOURCE);
        if ($res === false) die('Error: some source files has bad encode. Check encoding'.PHP_EOL);

        $mapFileNameToCsvHeaders = self::getMapFileNameToCsvHeaders();
        $files   = array_keys($mapFileNameToCsvHeaders);
        $headers = array_values($mapFileNameToCsvHeaders);

        $res = Tools\CsvFiles\CsvFileService::checkPoolCsvFileHeaders($files, self::DIR_SOURCE, $headers);
        if ($res === false) die('Error: some csv headers of source files are bad. Check csv headers'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask($this->DIR_LOG_TMP_PARTS, '/*.csv');
        if ($res === false) die('Error: can not clear temp csv parts directory. Check permissions'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask($this->DIR_LOG_TMP_LOGS, '/*.log');
        if ($res === false) die('Error: can not clear temp logs directory. Check permissions'.PHP_EOL);

            echo date(self::LOG_DATE_FORMAT).'  Check of source files and clear temp files - Success'.PHP_EOL;

        $res = self::prepareProviderTables();
        if ($res === false) die('Error: can not find or create some DB tables. Check permissions'.PHP_EOL);

        $file = self::DIR_SOURCE . self::PROVIDER_FILES[$this->ulProvider][self::KEYS['CONTACTS']];
        $res  = self::parseContactsFile($file, $hasHeader = true);
        if ($res === false) die("Error: can not update temp Bx24 contacts table with file: $file. Check permissions".PHP_EOL);

        $file = self::DIR_SOURCE . self::PROVIDER_FILES[$this->ulProvider][self::KEYS['RELATIONS']];
        $res  = self::parseRelationsFile($file, $hasHeader = true);
        if ($res === false) die("Error: can not update temp Bx24 relations table with file: $file. Check permissions".PHP_EOL);

            echo date(self::LOG_DATE_FORMAT).'  Check and create all needed DB tables - Success'.PHP_EOL;

        $filePath = self::DIR_SOURCE . self::PROVIDER_FILES[$this->ulProvider][self::KEYS['DATA_SET']];
        $destMask = $this->DIR_LOG_TMP_PARTS . self::LOG_TMP_PARTS_FILE_MASK;

        $partsCount = $this->csvFileService->splitCsvFileToParts($filePath, $destMask, $header = true, $this->LOG_TMP_PARTS_COUNT);
        if (!$partsCount) die('Error: can not split source files to parts. Check permissions'.PHP_EOL);

            echo date(self::LOG_DATE_FORMAT).'  Source files successfully split to '.$partsCount.' parts'.PHP_EOL;

        $execFile  = self::FILE_INTEGRATION_EXEC;
        $configSet = self::getExecConfigSet();
        for ($i=1; $i<=$partsCount; $i++)
        {
            $configSet['PART_FILE'] = $this->DIR_LOG_TMP_PARTS . self::LOG_TMP_PARTS_FILE_MASK . $i.'.csv';
            $config = base64_encode(json_encode($configSet));

            $logFile  = $this->DIR_LOG_TMP_LOGS  . self::LOG_TMP_PARTS_FILE_MASK . $i.'.log';

            if ($i === $partsCount) {
                exec("php $execFile $config > $logFile");
            } else {
                exec("php $execFile $config > $logFile &");
            }
        }

            echo date(self::LOG_DATE_FORMAT).'  Processing of all parts completed - Success'.PHP_EOL;

        $res = Tools\Files\FileService::movePoolFiles($sourceFileNames, self::DIR_SOURCE, $this->DIR_LOG_DONE);
        if ($res === false) die('Error: can not move some source files. Check permissions'.PHP_EOL);

        echo date(self::LOG_DATE_FORMAT).'  Source files move to tmp/done directory - Success'.PHP_EOL.PHP_EOL;
        echo date(self::LOG_DATE_FORMAT)."  End to upload UL, provider: '$this->ulProvider'".PHP_EOL;
    }


    private function checkAndCreateNeededDirectories() : bool
    {
        $arDirectory = [];
        $arDirectory[] = self::DIR_LOG;
        $arDirectory[] = $this->DIR_LOG_LOG;
        $arDirectory[] = $this->DIR_LOG_DONE;
        $arDirectory[] = $this->DIR_LOG_TMP_PARTS;
        $arDirectory[] = $this->DIR_LOG_TMP_LOGS;

        return Tools\Files\FileService::createDirectoryPool($arDirectory);
    }

    private function createSourceFilesNames() : array
    {
        $arFiles = [];
        foreach (self::PROVIDER_FILES[$this->ulProvider] as $fileName)
        {
            $arFiles[] = $fileName;
        }
        return $arFiles;
    }

    private function checkSourceFilesDate(array $fileNames, string $directory) : bool
    {
        $currentDate = date('Y-m-d');
        $result = true;
        foreach ($fileNames as $file)
        {
            $fullFileName = $directory.$file;
            $fileDate = date('Y-m-d', filemtime($fullFileName));

            if ($currentDate !== $fileDate) $result = false;
        }

        return $result;
    }

    private function getMapFileNameToCsvHeaders() : array
    {
        $map = [];
        foreach (self::KEYS as $key) {
            if ($this->ulProvider === 'BUL' && $key === 'DATA_SET') {
                $map[self::PROVIDER_FILES[$this->ulProvider][$key]] = self::BUL_CSV_FILE_KEYS_DATA_SET;
            } else {
                $map[self::PROVIDER_FILES[$this->ulProvider][$key]] = self::CSV_FILE_KEYS[$key];
            }
        }
        return $map;
    }

    private function prepareProviderTables() : bool
    {
        $connection = Bitrix\Main\Application::getConnection();

        $table  = $this->pvTmpContactsTable;
        $master = self::MASTER_TMP_CONTACTS_TABLE;

        if ($connection->isTableExists($table)) {
            $res = $connection->query("TRUNCATE TABLE $table");
        } else {
            $res = $connection->query("CREATE TABLE $table LIKE $master");
        }
        if (!$res)
        {
            echo "Can not find or create by master the table: $table, by master: $master".PHP_EOL;
            return false;
        }

        $table  = $this->pvTmpRelationsTable;
        $master = self::MASTER_TMP_RELATIONS_TABLE;

        if ($connection->isTableExists($table)) {
            $res = $connection->query("TRUNCATE TABLE $table");
        } else {
            $res = $connection->query("CREATE TABLE $table LIKE $master");
        }
        if (!$res)
        {
            echo "Can not find or create by master the table: $table, by master: $master".PHP_EOL;
            return false;
        }

        $table  = $this->pvCompanyImportTable;
        $master = self::MASTER_COMPANY_IMPORT_TABLE;

        if (!$connection->isTableExists($table)) {
            $res = $connection->query("CREATE TABLE $table LIKE $master");
        }
        if (!$res)
        {
            echo "Can not create by master the table: $table, by master: $master".PHP_EOL;
            return false;
        }

        $table  = $this->pvContactIdMapTable;
        $master = self::MASTER_CONTACT_ID_MAP_TABLE;

        if (!$connection->isTableExists($table)) {
            $res = $connection->query("CREATE TABLE $table LIKE $master");
        }
        if (!$res)
        {
            echo "Can not create by master the table: $table, by master: $master".PHP_EOL;
            return false;
        }

        return true;
    }

    private function parseContactsFile(string $filePath = '', bool $hasHeader = false) : bool
    {
        if (!is_string($filePath) || $filePath === '') return false;

        $i = 0;
        $result = true;
        foreach ($this->csvFileService->readCsvFileYield($filePath) as $row)
        {
            $i++;
            if ($i === 1 && $hasHeader) continue;

            $row = $this->csvFileService->clearBadCharsInArray($row);
            if (!self::updateTmpContactsTable($row[0],$row[2],$row[3],$row[4],$row[5]))
            {
                $result = false;
            }
        }

        return $result;
    }
    private function updateTmpContactsTable($contact_id, $description, $comment, $phone, $email) : bool
    {
        global $DB;
        $arFields = [
            'contact_id'  => "'" . $contact_id . "'",
            'description' => "'" . $description . "'",
            'comment'     => "'" . $comment . "'",
            'phone'       => "'" . $phone . "'",
            'email'       => "'" . $email . "'",
        ];

        $result = ($DB->Insert($this->pvTmpContactsTable, $arFields) === false) ? false : true;
        return $result;
    }

    private function parseRelationsFile(string $filePath = '', bool $hasHeader = false) : bool
    {
        if (!is_string($filePath) || $filePath === '') return false;

        $i = 0;
        $result = true;
        foreach ($this->csvFileService->readCsvFileYield($filePath) as $row)
        {
            $i++;
            if ($i === 1 && $hasHeader) continue;

            $row = $this->csvFileService->clearBadCharsInArray($row);
            if (!$this->updateTmpRelationsTable($row[0],$row[1]))
            {
                $result = false;
            }
        }

        return $result;
    }
    private function updateTmpRelationsTable($contact_id, $acct_id) : bool
    {
        global $DB;
        $arFields = [
            'contact_id' => "'".$contact_id."'",
            'acct_id'    => "'".$acct_id."'",
        ];

        $result = ($DB->Insert($this->pvTmpRelationsTable, $arFields) === false) ? false : true;
        return $result;
    }

    private function getExecConfigSet() : array
    {
        $config = [];
        $config['PROVIDER']         = $this->ulProvider;
        if ($this->ulProvider === 'BUL') {
            $config['CSV_FILE_HEADERS'] = self::BUL_CSV_FILE_KEYS_DATA_SET;
        } else {
            $config['CSV_FILE_HEADERS'] = self::CSV_FILE_KEYS[self::KEYS['DATA_SET']];
        }
        $config['DIR_LOG_LOG']      = $this->DIR_LOG_LOG;

        $config['TMP_CONTACTS_TABLE']   = $this->pvTmpContactsTable;
        $config['TMP_RELATIONS_TABLE']  = $this->pvTmpRelationsTable;
        $config['COMPANY_IMPORT_TABLE'] = $this->pvCompanyImportTable;
        $config['CONTACT_ID_MAP_TABLE'] = $this->pvContactIdMapTable;

        return $config;
    }
}
