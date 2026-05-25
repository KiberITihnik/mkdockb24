<?php

namespace Lib\Agent;

use Bitrix\Crm\Service\Container;
use Bitrix\Iblock\ElementTable;
use Bitrix\Main\Loader;
use Bitrix\Crm\DealTable;
use Bitrix\Main\Engine\CurrentUser;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Main\Application;
use Bitrix\Main\IO\Directory;
use Bitrix\Main\IO\File;
use CIMChat;
use CIMMessenger;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

class AgentController
{
    private const USER_ADMIN = 3073;
    /**
     * @return string
     */
    public static function AgentAction()
    {
        try {
            $localFile = self::getFileFromLocal();

            if ($localFile) {
                self::processFile($localFile);
            }
        } catch (\Exception $e) {
            self::logError('AgentAction', $e->getMessage());
        }

        return __METHOD__ . '();';
    }

    /**
     * @return false|string
     */
    public static function getFileFromLocal()
    {
        $documentRoot = Application::getDocumentRoot();
        $sourcePath = '/home/bitrix/intdb/ROaR/';

        if (!self::checkDirectory($sourcePath)) {
            return false;
        }

        $latestFile = self::findLatestFile($sourcePath);

        if (!$latestFile) {
            self::logError('getFileFromLocal', 'Не найдены файлы в формате .xlsx');
            return false;
        }

        $targetPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/now_import/';

        self::checkAndCreateDirectory($targetPath);

        $newFilePath = $targetPath . basename($latestFile);

        $latestFileObj = new File($latestFile);

        try {
            $latestFileObj->rename($newFilePath);
        } catch (\Exception $e) {
            self::logError('getFileFromLocal', 'Ошибка перемещения файла: ' . $e->getMessage());
            return false;
        }

        return $newFilePath;
    }

    /**
     * @param $path
     * @return bool|null
     */
    protected static function checkDirectory($path)
    {
        return Directory::isDirectoryExists($path);
    }

    /**
     * @param $path
     * @return void
     */
    protected static function checkAndCreateDirectory($path)
    {
        if (!self::checkDirectory($path)) {
            Directory::createDirectory($path);
        }
    }

    /**
     * @param $directory
     * @return false|mixed
     */
    protected static function findLatestFile($directory)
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

    /**
     * @param $fileName
     * @param $message
     * @return void
     */
    public static function logError($fileName, $message)
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/log/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.txt';
        $logFile = new File($logFilePath);

        $logMessage = date('Y-m-d H:i:s') . " - В файле \"$fileName\" $message. Импорт прерван." . PHP_EOL;

        $failedDirectoryPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/import_failed/';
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
        } catch (\Exception $e) {
            die("Не удалось записать сообщение в лог-файл: " . $e->getMessage());
        }
    }

    /**
     * @param $fileName
     * @return void
     */
    public static function logSuccess($fileName, $totalRows, $emptyAccountCount, $updatedCount, $notFoundCount)
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/log/';
        $logDirectory = new Directory($logDirectoryPath);

        if (!$logDirectory->isExists()) {
            $logDirectory->create();
        }

        $logFilePath = $logDirectoryPath . 'log.txt';
        $logFile = new File($logFilePath);

        $logMessage = date('Y-m-d H:i:s') . " - В файле \"$fileName\" Файл полностью успешно импортирован." . PHP_EOL;
        $logMessage .= "Всего прочитано строк (обращений) без учета шапки: $totalRows" . PHP_EOL;
        $logMessage .= "Обращений с пустым полем 'Лицевой счет': $emptyAccountCount" . PHP_EOL;
        $logMessage .= "Обновленных обращений: $updatedCount" . PHP_EOL;
        $logMessage .= "Обращений с ненайденным 'Лицевой счет': $notFoundCount" . PHP_EOL;
        try {
            if ($logFile->isExists()) {
                $logFile->putContents($logMessage, File::APPEND);
            } else {
                $logFile->putContents($logMessage);
            }
        } catch (\Exception $e) {
            die("Не удалось записать сообщение в лог-файл: " . $e->getMessage());
        }
    }

    public static function log($message)
    {
        $documentRoot = Application::getDocumentRoot();
        $logDirectoryPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/log/';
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
        } catch (\Exception $e) {
            die("Не удалось записать сообщение в лог-файл: " . $e->getMessage());
        }
    }

    /**
     * @param $path
     * @return void
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     * @throws \CTaskAssertException
     * @throws \TasksException
     */
    public static function processFile($path)
    {
        try {
            $reader = new Xlsx();
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
            $worksheet = $spreadsheet->getActiveSheet();
        } catch (\Exception $e) {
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

        if (!isset($columns['Лицевой счет'])) {
            self::logError($path, 'не найден столбец "Лицевой счет"');
            return;
        }

        $totalRows = 0;
        $emptyAccountCount = 0;
        $updatedCount = 0;
        $notFoundCount = 0;

        foreach ($worksheet->rangeToArray('A2:' . $highestColumn . $highestRow, null, true, true, true) as $row) {
            $totalRows++;

            if (!empty($row[$columns['Лицевой счет']])) {
                $accountValue = substr($row[$columns['Лицевой счет']], -10);
                $dealId = self::getDeal($accountValue);
                if ($dealId['ID']) {
                    $data = self::formatData($row, $columns);
                    if($data != $dealId['COMMENTS']){
                        $updateResult = self::processDeal($dealId['ID'], $data, $path);
                        self::addToTimeline($dealId['ID'], $data);
                        if ($updateResult) {
                            $updatedCount++;
                        }

                        $taskData = self::getDealBaseTaskId($dealId['ID']);

                        if ($taskData) {
                            self::addCommentToTask($taskData, $data);
                        }
                    }
                } else {
                    $notFoundCount++;
                }
            } else {
                $emptyAccountCount++;
            }
        }

        $documentRoot = Application::getDocumentRoot();

        $successDirectoryPath = $documentRoot . '/upload/ROaR/' . date('d.m.Y') . '/import_success_full/';
        $successDirectory = new Directory($successDirectoryPath);

        if (!$successDirectory->isExists()) {
            $successDirectory->create();
        }

        $newFilePath = $successDirectoryPath . basename($path);
        $file = new File($path);

        try {
            self::logSuccess($path, $totalRows, $emptyAccountCount, $updatedCount, $notFoundCount);
            $file->rename($newFilePath);
        } catch (\Exception $e) {
            self::logError($path, 'Ошибка при перемещении файла в import_success_full: ' . $e->getMessage());
        }
    }

    /**
     * @param $accountValue
     * @return null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function getDeal($accountValue)
    {
        Loader::includeModule("crm");
        $arFilter = [
            "=CATEGORY_ID" => self::getDealCategoryId(),
            "=UF_CRM_1614588720886" => $accountValue,
            "=CLOSED" => "N",
            "UF_CRM_GROUP_THEME" => self::getUserFieldEnumId("ФЛ Энергоучет", "UF_CRM_GROUP_THEME"),
        ];
        $dealID = DealTable::getList([
            'order' => ['ID' => 'DESC'],
            'filter' => $arFilter,
            'select' => ["ID", "COMMENTS"],
        ])->fetch();
        return !empty($dealID) ? $dealID : null;
    }

    public static function addToTimeline($dealId, $text)
    {
        $entityId = \Bitrix\Crm\Timeline\CommentEntry::create([
            'TEXT' => $text,
            'SETTINGS' => ['HAS_FILES' => 'N'],
            'BINDINGS' => [['ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealId]],
        ]);
    }

    /**
     * @param $rowData
     * @param $columns
     * @return string
     */
    public static function formatData($rowData, $columns)
    {
        $data = "";
        $fields = [
            'Установленный срок ответа',
            'Перенесенный срок ответа, дата',
            'Дата ответа потребителю',
            'Способ ответа потребителю',
            'Мероприятия',
            'Вид работ',
            'Статус мероприятий',
            'Установленный срок выполнения мероприятий',
            'Перенос установленных сроков',
            'Фактическая дата выполнения запланированных мероприятий',
            'Результат проведения мероприятия',
            'Решение вопроса потребителя',
        ];

        foreach ($fields as $field) {
            if (isset($columns[$field])) {
                $value = $rowData[$columns[$field]];

                if (in_array($field,
                    [
                        'Установленный срок ответа',
                        'Дата ответа потребителю',
                        'Перенесенный срок ответа, дата',
                        'Установленный срок выполнения мероприятий'
                    ]
                )) {
                    if (is_numeric($value)) {
                        $startDate = new \DateTime('1899-12-30');
                        $daysToAdd = intval($value);
                        $startDate->modify("+{$daysToAdd} days");
                        $value = $startDate->format('d.m.Y');
                    }
                }

                $data .= "$field – " . (empty($value) ? '' : $value) . ";\n";
            }
        }
        return $data;
    }

    /**
     * @param $dealID
     * @param $data
     * @param $path
     * @return bool
     * @throws \Bitrix\Main\LoaderException
     */
    public static function processDeal($dealID, $data, $path)
    {
        Loader::includeModule("crm");
        $arFields = ["COMMENTS" => $data];
        $res = DealTable::update($dealID, $arFields);

        if ($res->isSuccess()) {
            $message = "Изменен комментарий по обращению №" . $dealID . PHP_EOL;
            self::log($message);
            return true;
        } else {
            $errors = $res->getErrorMessages();
            $message = "Ошибка обновления сделки $dealID: " . implode(', ', $errors) . "\n";
            self::logError($path, $message);
            return false;
        }
    }

    /**
     * @param $dealId
     * @return array|null
     * @throws \Bitrix\Main\LoaderException
     */
    public static function getDealBaseTaskId($dealId)
    {
        Loader::includeModule("tasks");
        $filterDealId = strpos($dealId, "D_") !== false ? $dealId : "D_$dealId";
        $taskTable = TaskTable::getList([
            "order" => [
                "ID",
            ],
            "filter" => [
                "=UF_CRM_TASK" => $filterDealId,
            ],
            "select" => [
                "ID",
                'CREATED_BY',
            ],
            "limit" => 1
        ])->fetch();

        return !empty($taskTable) ? ['ID' => $taskTable['ID'], 'CREATED_BY' => $taskTable['CREATED_BY']] : null;
    }

    /**
     * @param $taskData
     * @param $data
     * @return void
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectException
     * @throws \CTaskAssertException
     * @throws \TasksException
     */
    public static function addCommentToTask($taskData, $data)
    {
        if (Loader::IncludeModule("tasks") && Loader::includeModule('im')) {
            $chatId = CIMChat::GetEntityChat('TASKS_TASK', $taskData["ID"]);
            if (empty($chatId)) {
                return null;
            }
            $addResult = CIMMessenger::Add([
                'TO_CHAT_ID' => $chatId,
                'FROM_USER_ID' => self::USER_ADMIN,
                'MESSAGE'  => $data,
                'SKIP_USER_CHECK' => 'Y'
            ]);

            if (!$addResult) {
                if ($ex = $GLOBALS['APPLICATION']->GetException()) {
                    echo "Ошибка: " . $ex->GetString();
                } else {
                    echo "Произошла неизвестная ошибка при добавлении сообщения.";
                }
            }
        }
    }

    /**
     * @return int|string|null
     */
    public static function getDealCategoryId()
    {
        $factory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $defaultCategory = $factory->getDefaultCategory();
        return $defaultCategory ? $defaultCategory->getId() : "";
    }

    /**
     * @param $name
     * @param $fieldName
     * @return string
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public static function getUserFieldEnumId($name, $fieldName)
    {
        $usTableData = \Bitrix\Main\UserFieldTable::getList([
            "filter" => [
                "=ENTITY_ID" => \Bitrix\Crm\DealTable::getUfId(),
                "=FIELD_NAME" => $fieldName
            ],
            "select" => ['SETTINGS']
        ])->fetch();

        if (empty($usTableData)) {
            return "";
        }

        $groupIblockId = $usTableData['SETTINGS']['IBLOCK_ID'];


        $elementData = ElementTable::getList([
            "filter" => ["=IBLOCK_ID" => $groupIblockId, "=NAME" => $name],
            "select" => [
                "ID"
            ]
        ])->fetch();

        if (!empty($elementData)) {
            return $elementData["ID"];
        }

        return "";
    }
}
