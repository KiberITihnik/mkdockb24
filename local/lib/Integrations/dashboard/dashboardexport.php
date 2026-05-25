<?php
namespace Local\Integrations\Dashboard;

use Local\Integrations\Tools;

class DashboardExport
{
    //const DB_HOST = 'bitrix5.uralsbyt.ru:3306';
    const DB_HOST = 'intranet.uralsbyt.ru:3306';
    const DB_NAME = 'EXPORT';
    const DB_USER = 'SQLAdmin';
    //const DB_PASS = 'grP%42A#5kL)D6'; // старый #9x6r)zDzp%y
    const DB_PASS = '2L7k$j#7kamFc5CLlfV#?NwU';
    const DB_EXPORT_TABLE_NAME = 'export_to_dashboard';

    const CC_LOG_DATE_FORMAT = 'd-m-Y H:i:s';
    const CC_DIR_ROOT = '/home/bitrix/www';
    const CC_DIR_INTEGRATION_LOG = self::CC_DIR_ROOT.'/local/log/integrations/dashboard';

    const SELECT_DEALS_CATEGORY_ID = 0;                     // Common deals, not ZNI, not YMSH
    const IBLOCK_GROUP_THEME_ID = 54;
    const IBLOCK_DEAL_THEMES_ID = 55;
    const IBLOCK_USER_TYPES_ID = 84;
    const EMPTY = null;
    const SKIP_FIELD = -1;

    const DEPARTMENTS_HIDE_ID   = ['703', '814', '816'];             // Исполнительный аппарат, Группа CRM, ???


    const DASHBOARD_FIELDS = [
        'DATE_CREATE'           => ['DATE_CREATE'           ,'DATETIME', self::EMPTY],
        'ID'                    => ['DEAL_ID'               ,'INTEGER', self::EMPTY],
        'SOURCE_ID'             => ['DEAL_SOURCE'           ,'VARCHAR(50)', 50],
        'UF_CRM_1615483178917'  => ['DEAL_SERVICE'          ,'VARCHAR(50)', 50],
        CS_UF_DEAL_THEME_DEAL   => ['DEAL_THEME'            ,'VARCHAR(255)', 255],
        'ASSIGNED_BY_ID'        => ['DEAL_ASSIGNED_USER'    ,'VARCHAR(80)', 80],
        'MODIFY_BY_ID'          => ['DEAL_MODIFY_USER'      ,'VARCHAR(80)', 80],
        'STAGE_ID'              => ['DEAL_STATUS'           ,'VARCHAR(50)', 50],
        'DATE_MODIFY'           => ['DATE_MODIFY'           ,'DATETIME', self::EMPTY],
        'UF_CRM_1614588720886'  => ['AGREEMENT'             ,'VARCHAR(50)', 50],        // ЛС, договор

        'UF_CRM_1613758972533'  => ['OPERATORS_RESPONSE'    ,'VARCHAR(255)', 255],
        'UF_CRM_GROUP_THEME'    => ['DEAL_GROUP_THEME'      ,'VARCHAR(50)', 50],
        'USER_TYPE_ID'          => [''                      ,self::SKIP_FIELD, self::EMPTY],
        'CLOSEDATE'             => ['CLOSEDATE'             ,'DATETIME', self::EMPTY],
        'UF_CRM_1737433252'     => ['OLD_IDENTIFIER'        ,'INTEGER', self::EMPTY],
    ];

    const DASHBOARD_ADD_FIELDS = [
        'DATE_BACK_OFFICE'      => ['DATE_BACK_OFFICE'      ,'DATETIME', self::EMPTY],
        'USER_DEPARTMENT_ID'    => ['USER_DEPARTMENT_ID'    ,'INTEGER', self::EMPTY],
        'USER_TYPE_ID'          => ['USER_TYPE_NAME'        ,'VARCHAR(50)', 50],
    ];

    private static $dbEXPORT;
    private static $enumDealSourceList = [];
    private static $enumDealStageList = [];
    private static $enumDealThemeList = [];
    private static $enumDealGroupThemeList = [];
    private static $enumUserTypeList = [];
    private static $allUsersIdAndFioList = [];
    private static $allDealsAndFirstTasksIdMap = [];
    private static $allTasksIdAndDateCreateMap = [];
    private static $allTasksAndResponsibleIdMap = [];
    private static $allUsersDepartments = [];


    public function __construct()
    {

    }

    public function execute()
    {
        echo 'Start script to export data: '. Date(self::CC_LOG_DATE_FORMAT).PHP_EOL.PHP_EOL;

        if ( !\Bitrix\Main\Loader::includeModule("crm") ||
            !\Bitrix\Main\Loader::includeModule("iblock") ||
            !\Bitrix\Main\Loader::includeModule("tasks") )
        {
            echo 'Error: can not load some Bitrix modules. Check permissions'.PHP_EOL;
            return false;
        }

        $res = self::checkAndCreateNeededDirectories();
        if ($res === false) die('Error: can not create needed directories. Check permissions'.PHP_EOL);

        $res = self::setAllEnumLists();
        if ($res === false) die('Error: can not get some lists from CRM. Check permissions'.PHP_EOL);

        echo 'Memory usage before setAllDealsAndTasksMaps: '. round(memory_get_usage(true) / 1024 / 1024, 0) . ' MB'. PHP_EOL.PHP_EOL;
        self::setAllDealsAndTasksMaps();
        echo 'Memory usage after setAllDealsAndTasksMaps:  '. round(memory_get_usage(true) / 1024 / 1024, 0) . ' MB'. PHP_EOL;
        echo 'Finished setAllDealsAndTasksMaps: '. Date(self::CC_LOG_DATE_FORMAT).PHP_EOL.PHP_EOL;

        self::$dbEXPORT = self::getConnectionToDatabase();
        if (self::$dbEXPORT === false) die('Error: can not connect to database. Check permissions'.PHP_EOL);
        echo 'Connection to database EXPORT is OK'.PHP_EOL;

        $res = self::prepareDatabaseToExportData();
        if ($res === false) die('Error: can not prepare database to export data. Check permissions'.PHP_EOL);

        $db = self::$dbEXPORT;
        $table = self::DB_EXPORT_TABLE_NAME;
        $keys_DASHBOARD_FIELDS = array_keys(self::DASHBOARD_FIELDS);
        $keys_DASHBOARD_ADD_FIELDS = array_keys(self::DASHBOARD_ADD_FIELDS);
        echo PHP_EOL.'Start export data to Dashboard: '. Date(self::CC_LOG_DATE_FORMAT).PHP_EOL.PHP_EOL;

        $filter = ['=CATEGORY_ID' => self::SELECT_DEALS_CATEGORY_ID, 'CHECK_PERMISSIONS' => 'N'];
        $select = $keys_DASHBOARD_FIELDS;
        $dbRes = \CCrmDeal::GetListEx(['ID' => 'ASC'], $filter, false, false, $select);
        $count = 0;
        while ($dealFields = $dbRes->fetch()) {
            $count++;
           // if ($count > 5) break;

            $query = "INSERT INTO $table SET";

            $key = $keys_DASHBOARD_FIELDS[0];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DATE_CREATE'
            $value = self::rollbackDatetimeToDatabaseFormat($dealFields[$key]);
            $query .= " $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[1];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_ID'
            $value = (int) $dealFields[$key];
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[2];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_SOURCE'
            $value = self::$enumDealSourceList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[3];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_SERVICE'
            $value = $dealFields[$key];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[4];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_THEME'
            $value = self::$enumDealThemeList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[5];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_ASSIGNED_USER'
            $value = self::$allUsersIdAndFioList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[6];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_MODIFY_USER'
            $value = self::$allUsersIdAndFioList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[7];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DEAL_STATUS' 'STAGE_ID'
            $value = self::$enumDealStageList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[8];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'DATE_MODIFY'
            $value = self::rollbackDatetimeToDatabaseFormat($dealFields[$key]);
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[9];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'AGREEMENT'
            $value = $dealFields[$key];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $dealId = (int) $dealFields['ID'];
            $taskId = self::$allDealsAndFirstTasksIdMap[$dealId];

            $key = $keys_DASHBOARD_ADD_FIELDS[0];
            $name = self::DASHBOARD_ADD_FIELDS[$key][0];                        // 'DATE_BACK_OFFICE'
            if (isset($taskId) && $taskId > 0) {
                $taskDate = self::$allTasksIdAndDateCreateMap[$taskId];
                $value = self::rollbackDatetimeToDatabaseFormat($taskDate);
                $query .= ", $name='$value'";
            }

            $key = $keys_DASHBOARD_ADD_FIELDS[1];
            $name = self::DASHBOARD_ADD_FIELDS[$key][0];                        // 'USER_DEPARTMENT_ID'
            if (isset($taskId) && $taskId > 0) {
                $userId = self::$allTasksAndResponsibleIdMap[$taskId];
            } else {
                $userId = (int) $dealFields['ASSIGNED_BY_ID'];
            }
            $value  = self::$allUsersDepartments[$userId];
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[10];
            $name = self::DASHBOARD_FIELDS[$key][0];                           // 'OPERATORS_RESPONSE' 'UF_CRM_1613758972533'
            $value = $dealFields[$key];
            $value = substr($value, 0, self::DASHBOARD_FIELDS[$key][2]);
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[11];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'UF_CRM_GROUP_THEME'
            $value = self::$enumDealGroupThemeList[$dealFields[$key]];
            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[13];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'CLOSEDATE'
            $value = self::rollbackDatetimeToDatabaseFormat($dealFields[$key]);
            $query .= ", $name='$value'";

            $key = $keys_DASHBOARD_FIELDS[14];
            $name = self::DASHBOARD_FIELDS[$key][0];                            // 'OLD_IDENTIFIER'
            $value = $dealFields[$key];
            $query .= ", $name='$value'";
            
//            $key = $keys_DASHBOARD_FIELDS[10];                                 // TODO - for future functional...
//            $name = self::DASHBOARD_ADD_FIELDS[$key][0];                      // 'USER_TYPE_NAME'
//            $value = self::$enumUserTypeList[$dealFields[$key]];
//            $value = substr($value, 0, $limit = self::DASHBOARD_FIELDS[$key][2]);   // trim
//            $query .= ", $name='$value'";

            $query .= ";";
            $res = mysqli_query($db, $query);
            if ($res === false) {
                echo 'Can not add record into table! '.mysqli_error($db).PHP_EOL;
                continue;
            }
            unset($res, $key, $userId, $name, $value, $taskDate, $query);
        }

        mysqli_close(self::$dbEXPORT);
        echo 'Memory usage at finish script work: '. round(memory_get_usage(true) / 1024 / 1024, 0) . ' MB'. PHP_EOL;
        echo "Exported $count deals to Dashboard".PHP_EOL.PHP_EOL;
        echo 'End export data to Dashboard: '. Date(self::CC_LOG_DATE_FORMAT).PHP_EOL;
    }

    private static function checkAndCreateNeededDirectories()
    {
        $arDirectory = [
            self::CC_DIR_INTEGRATION_LOG,
        ];
        return Tools\Files\FileService::createDirectoryPool($arDirectory);
    }

    private static function setAllEnumLists()
    {
        $res = Tools\Deals\DealService::getListDealStagesAtCategory(self::SELECT_DEALS_CATEGORY_ID);
        if ($res === false) {
            echo 'Error: can not get list deal stages at category. Check permissions'.PHP_EOL;
            return false;
        }
        self::$enumDealStageList = $res;

        $res = Tools\Deals\DealService::getListDealSources();
        if ($res === false) {
            echo 'Error: can not get list deal sources. Check permissions'.PHP_EOL;
            return false;
        }
        self::$enumDealSourceList = $res;

        $res = Tools\Iblocks\IblockService::getIblockElementsDataAtIdAndFieldName(self::IBLOCK_DEAL_THEMES_ID, $field = 'NAME');
        if ($res === false) {
            echo 'Error: can not get list of deal themes. Check permissions'.PHP_EOL;
            return false;
        }
        self::$enumDealThemeList = $res;
        $res = Tools\Iblocks\IblockService::getIblockElementsDataAtIdAndFieldName(self::IBLOCK_GROUP_THEME_ID, $field = 'NAME');
        if ($res === false) {
            echo 'Error: can not get list of deal themes. Check permissions'.PHP_EOL;
            return false;
        }
        self::$enumDealGroupThemeList = $res;

        $res = Tools\Users\UserService::getAllUsersWithIdAndDataFIO();
        if ($res === false) {
            echo 'Error: can not get list of all users. Check permissions'.PHP_EOL;
            return false;
        }
        self::$allUsersIdAndFioList = $res;

        $dbRes = \Bitrix\Main\UserTable::getList(['select' => ['ID']]);          // Get all users
        if (!$dbRes) {
            echo 'Error: can not get list of all users for departments. Check permissions'.PHP_EOL;
            return false;
        }
        while ($user = $dbRes->fetch())
        {
            $departments = Tools\Users\UserService::getUserDepartments($user['ID']);
            $tmp = [];
            foreach ($departments as $department)
            {
                if (in_array($department, self::DEPARTMENTS_HIDE_ID)) continue;

                $tmp[] = $department;
            }
            self::$allUsersDepartments[$user['ID']] = (count($tmp) === 1) ? $tmp[0] : self::EMPTY;
        }


        // TODO - for future functional...
//        $res = Tools\Iblocks\IblockService::getIblockElementsDataAtIdAndFieldName(self::IBLOCK_USER_TYPES_ID, $field = 'PROPERTY_TIP');
//        if ($res === false) {
//            echo 'Error: can not get list of user types. Check permissions'.PHP_EOL;
//            return false;
//        }
//        self::$enumUserTypeList = $res;

        return true;
    }

    private static function setAllDealsAndTasksMaps() {
        $order  = ['ID' => 'ASC'];
        $filter = ['CHECK_PERMISSIONS' => 'N'];
        $select = ['ID', 'UF_CRM_TASK', 'CREATED_DATE', 'RESPONSIBLE_ID'];

        $count = 0;
        $dbTasks = \CTasks::GetList($order, $filter, $select);
        while ($task = $dbTasks->fetch()) {
            $count++;
            $taskId = (int) $task['ID'];
            $dealId = null;

            foreach ($task['UF_CRM_TASK'] as $relation) {
                $parts = explode('_', $relation);
                $entity = $parts[0];
                $id     = $parts[1];
                if ($entity === 'D') {
                    $dealId = (int) $id;
                    break;
                }
            }
            unset($relation);

            self::$allTasksIdAndDateCreateMap[$taskId] = $task['CREATED_DATE'];

            if ($dealId === null) continue;

            $isExistElement = isset(self::$allDealsAndFirstTasksIdMap[$dealId]);
            if (!$isExistElement) {
                self::$allDealsAndFirstTasksIdMap[$dealId]  = $taskId;
                self::$allTasksAndResponsibleIdMap[$taskId] = (int) $task['RESPONSIBLE_ID'];
            }
        }
        echo "Imported couples deal-task: $count".PHP_EOL;
    }

    private static function getConnectionToDatabase()
    {
        $link = mysqli_connect(self::DB_HOST, self::DB_USER, self::DB_PASS, self::DB_NAME);
        if ($link === false) {
            echo 'Can not connect to DB, error: '.mysqli_connect_error().PHP_EOL;
        }
        return $link;
    }

    private static function prepareDatabaseToExportData()
    {
        $db = self::$dbEXPORT;
        $table = self::DB_EXPORT_TABLE_NAME;
        $query = "SHOW TABLES LIKE '$table'";
        $res = mysqli_query($db, $query);

        if (mysqli_num_rows($res) == 1) {           // Table exists, clear all records
            echo 'Database founded, TRUNCATE'.PHP_EOL;
            $query = "TRUNCATE $table";
            $res = mysqli_query($db, $query);
            if ($res === false) {
                echo "Can not clear records of table: $table ".mysqli_error($db).PHP_EOL;
                return false;
            }
        } else {                                    // Table not exist, create table
            echo 'Database not founded, CREATE'.PHP_EOL;
            $res = self::createExportTableAtDatabase();
            if ($res === false) {
                echo "Can not create table: $table ".mysqli_error($db).PHP_EOL;
                return false;
            }
        }
        return true;
    }

    private static function createExportTableAtDatabase()
    {
        $db = self::$dbEXPORT;
        $table = self::DB_EXPORT_TABLE_NAME;

        $query = "CREATE TABLE $table (ID INT PRIMARY KEY AUTO_INCREMENT";
        foreach (self::DASHBOARD_FIELDS as $field) {
            $name = $field[0];
            $type = $field[1];
            if ($type === self::SKIP_FIELD) continue;
            $query .= ", $name $type";
        }
        unset($field);
        foreach (self::DASHBOARD_ADD_FIELDS as $field) {
            $name = $field[0];
            $type = $field[1];
            $query .= ", $name $type";
        }
        unset($field);

        $query .= ");";
        return mysqli_query($db, $query);
    }

    private static function rollbackDatetimeToDatabaseFormat($datetime = '')
    {
        $parts = explode(' ', $datetime);
        $date = $parts[0];
        $time = $parts[1];

        $parts = explode('.', $date);
        $day   = $parts[0];
        $month = $parts[1];
        $year  = $parts[2];

        return "$year.$month.$day $time";           // roll back d.m.Y -> Y.m.d for database
    }

}

