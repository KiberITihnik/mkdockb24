<?php
namespace Local\Uploads\Fl;

use Bitrix;

//  This class is ready to change: Local\Integrations\Tools -> Local\Tools
use Local\Integrations\Tools;


class FlUploadService
{
    const DIR_ROOT = '/home/bitrix/www';
    const DIR_SOURCE = '/home/bitrix/intdb';
    const DIR_LOG    = self::DIR_ROOT.'/local/log/uploads/fl';

    const FILE_INTEGRATION_EXEC = self::DIR_ROOT.'/local/lib/uploads/fl/main.php';

    const UL_PROVIDERS =
        [
            'EE_BFL',
            'EE_RVS',
            'EE_KAS',
            'EE_TBPK',
            'MUP_VK_KORKINO', // МУП "Водоканал-Коркино"
            'EE_LGO',
            'EE_KIT',
			'EE_KMP1',
			'EE_KMP2',
            'EE_AMP',
            'EE_VGO',
            'EE_SGO',
            'EE_MUPBALIK',
            'EE_KSZGO',
            'EE_YKZABOTA',
            'PARTNER',
            'NOVOYEZHKKH',
            'ZHUK_KGO', // ЖУК КГО (Содержание жилья и т.п.)
            'KOPEYSK_TZH', // УК-10 КОПЕЙСК-ЦЕНТР (Содержание жилья и т.п.)
            'OOO_UK_5_KGO', // ООО "УК-5 КГО"
            'UKIKO',
            'NEW_SERVICE',
            'MUP_MEZHEVOY', // МУП ЖКХ Межевой
            'SK_OTOPLENIYE', // Сервисная компания (Отопление)
			'SCOUT', // УК Скаут (Комплексное обслуживание)
            'MUP_DLGDRVNSKVV', // МУП ДолгодеревенскоеВиВ (ХВС,ВО)
            'TE_BFL',
        ];
    const FILENAME_DATE_FORMAT = 'YYYYMM';          // Datetime->format('Ym'), see right below
    const FILE_DATETIME_FORMAT = 'Ym';

    const PROVIDER_FILES =
        [
            'EE_BFL'            => '/FL.csv',
            'EE_RVS'            => '/FL_838_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_KAS'            => '/FL_859_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_LGO'            => '/FL_883_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_TBPK'           => '/FL_887_'.self::FILENAME_DATE_FORMAT.'.csv',
            'MUP_VK_KORKINO'    => '/FL_914_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_KIT'            => '/FL_890_'.self::FILENAME_DATE_FORMAT.'.csv',
			'EE_KMP1'           => '/FL_89801_'.self::FILENAME_DATE_FORMAT.'.csv',
			'EE_KMP2'           => '/FL_89802_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_AMP'            => '/FL_912_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_VGO'            => '/FL_919_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_SGO'            => '/FL_921_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_MUPBALIK'       => '/FL_925_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_KSZGO'          => '/FL_926_'.self::FILENAME_DATE_FORMAT.'.csv',
            'EE_YKZABOTA'       => '/FL_929_'.self::FILENAME_DATE_FORMAT.'.csv',
            'PARTNER'           => '/FL_953_'.self::FILENAME_DATE_FORMAT.'.csv',
            'NOVOYEZHKKH'       => '/FL_954_'.self::FILENAME_DATE_FORMAT.'.csv',
            'ZHUK_KGO'          => '/FL_960_'.self::FILENAME_DATE_FORMAT.'.csv',
            'KOPEYSK_TZH'       => '/FL_962_'.self::FILENAME_DATE_FORMAT.'.csv',
            'OOO_UK_5_KGO'      => '/FL_961_'.self::FILENAME_DATE_FORMAT.'.csv',
            'UKIKO'             => '/FL_963_'.self::FILENAME_DATE_FORMAT.'.csv',
            'NEW_SERVICE'       => '/FL_964_'.self::FILENAME_DATE_FORMAT.'.csv',
            'MUP_MEZHEVOY'      => '/FL_977_'.self::FILENAME_DATE_FORMAT.'.csv',
            'SK_OTOPLENIYE'     => '/FL_978_'.self::FILENAME_DATE_FORMAT.'.csv',
			'SCOUT'     		=> '/FL_839_'.self::FILENAME_DATE_FORMAT.'.csv',
            'MUP_DLGDRVNSKVV'   => '/FL_985_'.self::FILENAME_DATE_FORMAT.'.csv',
            'TE_BFL'            => '/TFL.csv',
        ];

    const CSV_FILE_KEYS = ['KOD_USL', 'ABONENT_ID', 'LS', 'FIO', 'ADRESS_OO', 'CNT_REG', 'ROOM_AREA', 'PR_LK', 'INN', 'ADRESS_DS', 'OTDELENIE', 'PREDST_NAME', 'SECTOR_NAME', 'RAION_NAME', 'PR_MKD', 'UPR_COMP_NAME', 'NETWORK_NAME', 'GIS_LS', 'METER_ID', 'BADGE_NBR', 'METER_TYPE', 'MTR_S_DT', 'DATAPOK', 'POKDEN', 'POKNOCH', 'POK_GVS', 'POK_TEPLO', 'METER_COMMENT', 'VID_TARIF', 'TARIF_D', 'TARIF_N', 'SALDO', 'OPL_SUM', 'OPL_DATE', 'DOLG_SUM', 'OGR_DATE', 'UVED_DATE', 'UVED_VID_VR', 'OGR_PLAN_DATE', 'INF_DZ', 'PR_GR_DZ', 'CONTACT_ID', 'TYPE_ID', 'CONTACT_IS_MAIN', 'COMENT', 'PHONE', 'EMAIL', 'PRIMECH', 'SYSDATE','RAION_NPP','METER_RESPONSIBLE','IS_ASCUE_POINT', 'NET_SHORT', 'METERTYPE_CHECK'];
    const CSV_FILE_KEYS_PRINCIPALS = ['ELS', 'KOD_USL', 'ABONENT_ID', 'LS', 'FIO', 'ADRESS_OO', 'CNT_REG', 'ROOM_AREA', 'PR_LK', 'INN', 'ADRESS_DS', 'OTDELENIE', 'PREDST_NAME', 'SECTOR_NAME', 'RAION_NAME', 'PR_MKD', 'UPR_COMP_NAME', 'NETWORK_NAME', 'GIS_LS', 'METER_ID', 'BADGE_NBR', 'METER_TYPE', 'MTR_S_DT', 'DATAPOK', 'POKDEN', 'POKNOCH', 'POK_GVS', 'POK_TEPLO', 'METER_COMMENT', 'VID_TARIF', 'TARIF_D', 'TARIF_N', 'SALDO', 'OPL_SUM', 'OPL_DATE', 'DOLG_SUM', 'OGR_DATE', 'UVED_DATE', 'UVED_VID_VR', 'OGR_PLAN_DATE', 'INF_DZ', 'PR_GR_DZ', 'CONTACT_ID', 'TYPE_ID', 'CONTACT_IS_MAIN', 'COMENT', 'PHONE', 'EMAIL', 'PRIMECH', 'SYSDATE','RAION_NPP'];
    const CSV_FILE_KEYS_TE_BFL = ['KOD_USL', 'ABONENT_ID', 'LS', 'FIO', 'ADRESS_OO', 'CNT_REG', 'ROOM_AREA', 'PR_LK', 'INN', 'ADRESS_DS', 'OTDELENIE', 'PREDST_NAME', 'SECTOR_NAME', 'RAION_NAME', 'PR_MKD', 'UPR_COMP_NAME', 'NETWORK_NAME', 'GIS_LS', 'METER_ID', 'BADGE_NBR', 'METER_TYPE', 'MTR_S_DT', 'DATAPOK', 'POKDEN', 'POKNOCH', 'POK_GVS', 'POK_TEPLO', 'METER_COMMENT', 'VID_TARIF', 'TARIF_D', 'TARIF_N', 'SALDO', 'OPL_SUM', 'OPL_DATE', 'DOLG_SUM', 'OGR_DATE', 'UVED_DATE', 'UVED_VID_VR', 'OGR_PLAN_DATE', 'INF_DZ', 'PR_GR_DZ', 'CONTACT_ID', 'TYPE_ID', 'CONTACT_IS_MAIN', 'COMENT', 'PHONE', 'EMAIL', 'PRIMECH', 'SYSDATE','RAION_NPP', 'TMP_COLUMN'];

    const LOG_DATE_FORMAT = 'H:i:s';
    const LOG_TMP_PARTS_FILE_MASK = '/Part_';

    const COMPANY_LS_IMPORT_TABLE     = 'fl_company_ls_import';
    const COMPANY_IBLOCK_IMPORT_TABLE = 'fl_company_iblock_import';


    private int $LOG_TMP_PARTS_COUNT = 50;

    private string $flProvider = '';
    private string $pvCompanyLSImportTable = '';
    private string $pvCompanyIblockImportTable = '';

    private string $DIR_LOG_LOG = '';
    private string $DIR_LOG_DONE = '';
    private string $DIR_LOG_TMP_PARTS = '';
    private string $DIR_LOG_TMP_LOGS = '';

    private $csvFileService;


    public function __construct(string $provider, int $parts = 0)
    {
        $this->flProvider = strtoupper(trim($provider));

        if (!is_int($parts) || $parts === 0) die("Unknown parts count: $parts".PHP_EOL);
        if ($parts > 4 || $parts < 101) $this->LOG_TMP_PARTS_COUNT = $parts;

        $isKnownProvider = in_array($this->flProvider, self::UL_PROVIDERS);
        if (!$isKnownProvider) die("Unknown UL provider: $provider".PHP_EOL);

        $this->pvCompanyLSImportTable     = self::COMPANY_LS_IMPORT_TABLE;
        $this->pvCompanyIblockImportTable = self::COMPANY_IBLOCK_IMPORT_TABLE;

        $providerPrefix   = strtolower($this->flProvider);
        $this->DIR_LOG_LOG       = self::DIR_LOG.'/'.$providerPrefix.'/log';
        $this->DIR_LOG_DONE      = self::DIR_LOG.'/'.$providerPrefix.'/done';
        $this->DIR_LOG_TMP_PARTS = self::DIR_LOG.'/'.$providerPrefix.'/tmp/parts';
        $this->DIR_LOG_TMP_LOGS  = self::DIR_LOG.'/'.$providerPrefix.'/tmp/logs';

        $this->csvFileService = new Tools\CsvFiles\CsvFileService();
    }

    public function execute()
    {
            echo date(self::LOG_DATE_FORMAT)."  Start to upload FL, provider: '$this->flProvider'".PHP_EOL.PHP_EOL;

        $res = self::checkAndCreateNeededDirectories();
        if ($res === false) die('Error: can not create needed directories. Check permissions'.PHP_EOL);

        $sourceFileName = self::createSourceFileName();
        $res = Tools\Files\FileService::checkPoolFilesExist([$sourceFileName], self::DIR_SOURCE);
        if ($this->flProvider == 'EE_BFL' && $res === false) {
            \Bitrix\Main\Mail\Event::send([
                'EVENT_NAME' => 'BILLING_UPLOAD_ERROR',
                'LID' => 's1',
                'C_FIELDS' => [
                    'BILLING_NAME' => $this->flProvider,
                ]
            ]);
            die('Error: some source files not found. Check files'.PHP_EOL);
        }

       // $res = self::checkSourceFileDate($sourceFileName, self::DIR_SOURCE);
       // if ($res === false) die('Error: some source files create data is not Today.'.PHP_EOL);

        $res = Tools\CsvFiles\CsvFileService::checkPoolCsvFilesEncode([$sourceFileName], self::DIR_SOURCE);
        if ($res === false) die('Error: some source files has bad encode. Check encoding'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask($this->DIR_LOG_TMP_PARTS, '/*.csv');
        if ($res === false) die('Error: can not clear temp csv parts directory. Check permissions'.PHP_EOL);

        $res = Tools\Files\FileService::clearDirectoryByFileMask($this->DIR_LOG_TMP_LOGS, '/*.log');
        if ($res === false) die('Error: can not clear temp logs directory. Check permissions'.PHP_EOL);

            echo date(self::LOG_DATE_FORMAT).'  Check of source files and clear temp files - Success'.PHP_EOL;

        $filePath = self::DIR_SOURCE . $sourceFileName;
        $destMask = $this->DIR_LOG_TMP_PARTS . self::LOG_TMP_PARTS_FILE_MASK;

        $partsCount = $this->csvFileService->splitCsvFileToParts($filePath, $destMask, $header = false, $this->LOG_TMP_PARTS_COUNT);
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

        $res = Tools\Files\FileService::movePoolFiles([$sourceFileName], self::DIR_SOURCE, $this->DIR_LOG_DONE);
        if ($res === false) die('Error: can not move some source files. Check permissions'.PHP_EOL);

        echo date(self::LOG_DATE_FORMAT).'  Source files move to tmp/done directory - Success'.PHP_EOL.PHP_EOL;
        echo date(self::LOG_DATE_FORMAT)."  End to upload FL, provider: '$this->flProvider'".PHP_EOL;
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

    private function createSourceFileName() : string
    {
        $file = self::PROVIDER_FILES[$this->flProvider];

        $isDatebleFile = (strpos($file, self::FILENAME_DATE_FORMAT) > 0);
        if (!$isDatebleFile)
        {
            return $file;
        }

        $currentDate = new \DateTime();
        $prevMonth   = $currentDate->sub(new \DateInterval('P1M'))->format(self::FILE_DATETIME_FORMAT);
       // $currMonth = $currentDate->format(self::FILE_DATETIME_FORMAT);
        $file = str_replace(self::FILENAME_DATE_FORMAT, $prevMonth, $file);
        //$file = str_replace(self::FILENAME_DATE_FORMAT, $currMonth, $file);
        return $file;
    }

    private function checkSourceFileDate(string $file, string $directory) : bool
    {
        $digits        = preg_replace('/[^0-9]/', '', $file);
        $isDatebleFile = (mb_strlen($digits) === 6);                            //  Ym = 202312
        if ($isDatebleFile)
        {
            return true;
        }

        $fullFileName = $directory.$file;
        $fileDate = date('Y-m-d', filemtime($fullFileName));

        $currentDate = date('Y-m-d');
        if ($currentDate === $fileDate)
        {
            return true;
        }

        return false;
    }

    private function getExecConfigSet() : array
    {
        $config = [];
        $config['PROVIDER']         = $this->flProvider;
        if ($this->flProvider === 'EE_BFL') {
            $config['CSV_FILE_HEADERS'] = self::CSV_FILE_KEYS;
        } elseif ($this->flProvider === 'TE_BFL') {
            $config['CSV_FILE_HEADERS'] = self::CSV_FILE_KEYS_TE_BFL;
        } else {
            $config['CSV_FILE_HEADERS'] = self::CSV_FILE_KEYS_PRINCIPALS;
        }
        $config['DIR_LOG_LOG']      = $this->DIR_LOG_LOG;

        $config['COMPANY_IMPORT_TABLE']        = $this->pvCompanyLSImportTable;
        $config['COMPANY_IBLOCK_IMPORT_TABLE'] = $this->pvCompanyIblockImportTable;

        return $config;
    }
}

