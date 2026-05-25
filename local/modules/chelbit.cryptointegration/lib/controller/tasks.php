<?
namespace ChelBit\CryptoIntegration\Controller;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();


use Bitrix\Disk\AttachedObject;
use Bitrix\Disk\Driver;
use Bitrix\Disk\Internals\AttachedObjectTable;
use Bitrix\Forum\FileTable;
use Bitrix\Forum\Message;
use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\DB\SqlExpression;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\Entity\ExpressionField;
use Bitrix\Main\Entity\Query;
use Bitrix\Main\Entity\ReferenceField;
use Bitrix\Main\ErrorCollection;
use Bitrix\Main\EventResult;
use Bitrix\Main\IO\File;
use Bitrix\Main\Loader;
use Bitrix\Tasks\Integration\Forum\Task\Comment;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Tasks\Provider\Tag\TagQuery;
use Bitrix\Tasks\TagTable;
use ChelBit\TaskDocTemplates\Helper;
use Dompdf\Dompdf;
use Dompdf\Dompdf as DompdfLib;
use Dompdf\Options;
use NcJoes\OfficeConverter\OfficeConverter;
use NcJoes\OfficeConverter\OfficeConverterException;
use Chelbit\CryptoIntegration\Stamp;

class Tasks extends \Bitrix\Main\Engine\Controller {

    public const ECP_TAG_NAME = 'ЭЦП';

    function hasEcpTagAction(int $taskId) {
        try {
            Loader::includeModule('tasks');
            if($taskId <= 0)
                return $this->returnError("Неверный ID задачи");

            $tagList = new \Bitrix\Tasks\Provider\Tag\TagList();
            $tagQuery = new TagQuery();
            $tagQuery->setWhere(['TASK_ID' => $taskId, 'NAME' => static::ECP_TAG_NAME]);

            return !empty($tagList->getList($tagQuery)->Fetch());
        } catch (\Exception $e) {
            return $this->returnError($e instanceof ShowableException ? $e->getMessage() : 'Неизвестная ошибка');
        }
    }

    function getTaskFileToSignAction(int $fileId, array $certInfo) {
        try {
            $requirements = [
                Loader::includeModule('disk') ?: throw new ShowableException("Не удалось загрузить необходимые модули"),
                Loader::includeModule('chelbit.taskdoctemplates') ?: throw new ShowableException("Не удалось загрузить модуль документов"),
            ];
            $file = \Bitrix\Disk\AttachedObject::loadById($fileId);

            if(!$file || empty($extension = $file->getFile()->getExtension()) || !in_array($extension, ['docx']))
                throw new ShowableException("Файл не найден или имеет неподдерживаемое расширение");

            $fileElement = \Bitrix\Main\FileTable::getById($file->getFileId())->fetch();

            $filePath = \CFile::GetPath($file->getFileId());
            $timestamp = microtime(true)*10000;
            $tempFileName = __DIR__."/temp$timestamp.$extension";

            if($extension === 'docx') {
                copy($_SERVER["DOCUMENT_ROOT"].$filePath, $tempFileName) ?: throw new ShowableException("Не удалось скопировать файл");

                $validPeriod = $certInfo["validPeriod"];

                $certInfoIblockClass = \ChelBit\Base\IblockHelper::getIblockClassByCode('certinfo');
                $certInfoElement = $certInfoIblockClass ? $certInfoIblockClass::getList([
                    'filter' => [
                        'NAME' => $certInfo['parsedInfo']["OWNER"],
                    ],
                    'select' => ['PRINCIPAL_VALUE' => 'PRINCIPAL.VALUE', 'ATTORNEY_VALUE' => 'ATTORNEY.VALUE'],
                ])->fetch() : [];

                Stamp::addStumpToDocxEnd(__DIR__."/temp$timestamp.$extension", [
                    'SERIAL_CODE' => $certInfo['serialNumber'] ?: '',
                    'OWNER' => $certInfo['parsedInfo']["OWNER"],
                    'VALID' => $validPeriod && $validPeriod["from"] && $validPeriod["to"] ? 'с '.(new \DateTime($validPeriod["from"]))->format('d.m.Y'). ' по '.(new \DateTime($validPeriod["to"]))->format('d.m.Y')  : '',
                    'PRINCIPAL' => $certInfoElement && $certInfoElement["PRINCIPAL_VALUE"] ? $certInfoElement["PRINCIPAL_VALUE"] : 'доверитель не указан',
                    'ATTORNEY' => $certInfoElement && $certInfoElement["ATTORNEY_VALUE"] ? $certInfoElement["ATTORNEY_VALUE"] : 'доверенность не указана',
                ]) ?: throw new ShowableException("Не удалось добавить оттиск в документ");

                $converter = new OfficeConverter($tempFileName, __DIR__.'/', logPath: __DIR__."/$timestamp.log");
                $converter->convertTo("temp$timestamp.pdf");
                
                $blob = file_get_contents(__DIR__."/temp$timestamp.pdf");
                unlink($tempFileName);
                unlink(__DIR__."/temp$timestamp.pdf");
            }
            else throw new ShowableException("Неверное расширение файла");

            return [
                'ID' => $fileId,
                'ORIGINAL_NAME' => $file->getFile()->getOriginalName(),
                'PATH' => \CFile::GetPath($file->getFileId()),
                'TYPE' => $fileElement["CONTENT_TYPE"],
                'BLOB' => base64_encode($blob),
            ];
        } catch(\Exception $e) {
            \Bitrix\Main\Diag\Debug::dumpToFile($e);
            return $this->returnError($e instanceof ShowableException ? $e->getMessage() : "Неизвестная ошибка");
        }
    }

    function saveSignedDocumentAction($blobSignature, $blobCert, $blobFileData, string $fileName, int $taskId, string $extension = 'pdf')
    {
        try {
//            $connection = Application::getConnection();
//            $connection->startTransaction();

            $requirements = [
                $taskId > 0 ?: throw new ShowableException("Неверный ID задачи"),
                !empty($blobSignature) || !empty($blobCert) || !empty($blobFileData) || !empty($fileName) ?: throw new ShowableException("Не заполнены обязательные параметры"),
                Loader::includeModule('chelbit.taskdoctemplates') ?: throw new ShowableException("Не удалось загрузить модуль документов"),
                Loader::includeModule('tasks') ?: throw new ShowableException("Не удалось загрузить необходимые модули"),
                Loader::includeModule('disk') ?: throw new ShowableException("Не удалось загрузить необходимые модули"),
                $commonFolderId = Option::get(\ChelBit\CryptoIntegration\Helper::getModuleId(), 'ECP_FOLDER_ID', false) ?: throw new ShowableException("Не удалось получить папку ЭЦП на общем диске"),
            ];

            $fileNameWithoutExtension = preg_replace('/\.[\S]+/', '', $fileName);

            $this->createZipFromStrings([
                $fileNameWithoutExtension . '.p7s' => $blobSignature,
                $fileNameWithoutExtension . '.crt' => $blobCert,
                $fileNameWithoutExtension . ".$extension" => base64_decode($blobFileData)
            ], __DIR__ . '/temp.zip') ?: throw new ShowableException("Не удалось сохранить архив");

            $fileId = $this->uploadFileToUserDisk(
                $fileNameWithoutExtension . '.zip',
                __DIR__ . '/temp.zip',
                \Bitrix\Main\Engine\CurrentUser::get()->getId()
            ) ?: throw new ShowableException("Не удалось прикрепить архив к задаче");

            $comment = $this->addCommentToTask($taskId, 'Подписанные документы с помощью ЭЦП', ['upload' . $fileId]);
//            $comment->getData() ?: throw new ShowableException("Не удалось сохранить комментарий");

            $this->uploadFileToCommonDisk(
                $fileNameWithoutExtension . '.zip',
                __DIR__ . '/temp.zip',
                SITE_ID,
                $commonFolderId)
                ?: throw new ShowableException("Не удалось сохранить архив в общую папку");

            $onGeneratedEvent = new \Bitrix\Main\Event(GetModuleID(__DIR__), "OnECPDocumentSigned",
                [
                    'taskId' => $taskId,
                    'docFileId' => $fileId,
                ]
            );
            $onGeneratedEvent->send();
            $results = $onGeneratedEvent->getResults();
            foreach($results as $result) {
                if($result->getType() == EventResult::ERROR) {
                    $this->addCommentToTask($taskId, $result->getParameters()['error'] ?: 'Неизвестная ошибка');
                    throw new ShowableException($result->getParameters()['error'] ?: 'Неизвестная ошибка', previous: $result->getParameters()['exception']?:null,);
                }
            }

            $this->closeTask($taskId);

//            $connection->commitTransaction();

            return true;
        }
        catch(\Exception $e) {
//            $connection->rollbackTransaction();
            return $this->returnError($e instanceof ShowableException ? $e->getMessage() : "Неизвестная ошибка");
        }
    }

    function closeTask(int $taskId) {
        $task = new \Bitrix\Tasks\Control\Task($taskId);
        $task->update($taskId, ['STATUS' => \Bitrix\Tasks\Internals\Task\Status::COMPLETED]);
    }

    public function addCommentToTask(int $taskId, string $text, array $file = []) {
        Loader::includeModule('im');
        $chatData = \Bitrix\Im\Model\ChatTable::getList(Array(
            'select' => ['ID'],
            'filter' => [
                '=ENTITY_TYPE' => 'TASKS_TASK',
                '=ENTITY_ID' => $taskId,
            ]
        ))->fetch();

        if(!empty($file)){
            return \CIMDisk::UploadFileFromDisk($chatData['ID'], $file, $text);
        }else{
            $arFields = array(
                "MESSAGE" => $text,
                "TO_CHAT_ID" => $chatData['ID'],
                "FROM_USER_ID" => \Bitrix\Main\Engine\CurrentUser::get()->getId(),
            );
            return \CIMMessenger::Add($arFields);
        }
    }

    function createZipFromStrings(array $data, string $fileName) : bool {
        $zip = new \ZipArchive();

        if(true !== $zip->open($fileName, \ZipArchive::CREATE | \ZipArchive::OVERWRITE))
            return false;

        foreach($data as $fileName => $blob) {
            $zip->addFromString($fileName, $blob);
        }

        $zip->close();

        return true;
    }

    function uploadFileToUserDisk(string $fileName, string $filePath, int $userId) : int|bool {
        $driveInstance =  \Bitrix\Disk\Driver::getInstance();
        $storage = $driveInstance->getStorageByUserId($userId);
        $folder = $storage->getFolderForUploadedFiles();

        if(!$folder || !$folder instanceof \Bitrix\Disk\Folder)
            return false;

        return $this->uploadFileToFolder($folder, $fileName, $filePath, $userId);
    }

    function uploadFileToCommonDisk(string $filename, string $filepath, string $siteId, int $folderId) : int|bool {
        $driveInstance =  \Bitrix\Disk\Driver::getInstance();
        $storage = $driveInstance->getStorageByCommonId('shared_files_'.$siteId);

        if(empty($storage))
            return false;

        $folder = $storage->getChild([
            '=ID' => $folderId,
            'TYPE' =>  \Bitrix\Disk\Internals\FolderTable::TYPE_FOLDER,
        ]);

        if(!$folder || !$folder instanceof \Bitrix\Disk\Folder)
            return false;

        return $this->uploadFileToFolder($folder, $filename, $filepath);
    }

    function uploadFileToFolder(\Bitrix\Disk\Folder $folder, string $fileName, string $filePath, int $userId = 1) {
        $file = [
            'name' => $fileName,
            'type' => 'application/zip',
            'tmp_name' => $filePath,
        ];

        if (!$fileModel = $folder->uploadFile($file, ["NAME" => $file["name"], 'CREATED_BY' => $userId], array(), true))
            return false;

        return $fileModel->getId();
    }

    function returnError(string $errorMessage) {
        $ec = new \Bitrix\Main\ErrorCollection();
        $ec->setError(new \Bitrix\Main\Error($errorMessage));
        return AjaxJson::createError($ec);
    }
}

class ShowableException extends \Exception {}

