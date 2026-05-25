<?
namespace ChelBit\TaskDocTemplates\Controller;

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();


use Bitrix\BIConnector\Dictionary;
use Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\Engine\ActionFilter;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Tasks\Internals\TaskTable;
use ChelBit\TaskDocTemplates\Helper;

class DocumentGenerator extends \Bitrix\Main\Engine\Controller {
    function generateAction(int $taskId, int $templateId) {
        \Bitrix\Main\Loader::includeModule('tasks') ?: throw new \Exception('Tasks module is not installed');
        $data['TASK'] = $this->getTaskDataById($taskId);


        if(!empty($data["TASK"]["data"]["UF_CRM_TASK"]))
            $data = array_merge($data, $this->getTaskCrmEntityData($data['TASK']["data"]['UF_CRM_TASK'] ?: []));

        if(!empty($ls = $data["DEAL"]['data'][\ChelBit\TaskDocTemplates\Dictionary::ACCOUNT_NUMBER_FIELD]))
            $data = array_merge($data, ['ORACLE' => $this->getLsData($ls)]);

        $data["DATE"] = $this->getDate();


        $iblock = \Bitrix\Iblock\IblockTable::getList([
            'filter' => [
                'CODE' => 'taskdoctemplates',
            ],
            'select' => [
                'ID'
            ],
        ])->fetch() ?: throw new \Exception('Iblock "taskdoctemplates" not found');
        $taskDocTemplatesIblockClass = \Bitrix\Iblock\Iblock::wakeUp(+$iblock["ID"])->getEntityDataClass();

        $templateElement = $taskDocTemplatesIblockClass::getList([
            'filter' => [
                'ID' => $templateId,
            ],
            'select' => [
                'TEMPLATE_FILE_ID' => 'FILE.VALUE',
                'NAME',
            ],
        ])->fetch() ?: throw new \Exception('Template not found');

        $templateFileId = $templateElement["TEMPLATE_FILE_ID"] && $templateElement["TEMPLATE_FILE_ID"] > 0 ? $templateElement["TEMPLATE_FILE_ID"] : throw new \Exception('Template file not found');

        $generator = new \ChelBit\TaskDocTemplates\DocumentGenerator\TaskDocumentGenerator($taskId, $data, $templateFileId);

        $ts = microtime();
        $date = date('d_m_Y_H_i_s');
        $fileName = "{$data["DEAL"]['data'][\ChelBit\TaskDocTemplates\Dictionary::ACCOUNT_NUMBER_FIELD]}_{$date}.docx" ?: "temp$ts.docx";
        $path = __DIR__."/$fileName";

        $fileSaved = $generator->Run($path);

        if($fileSaved && $fileId = $this->loadDocument($fileName, $path)) {

            $onGeneratedEvent = new \Bitrix\Main\Event(GetModuleID(__DIR__), "OnTaskDocumentGenerated",
                [
                    'taskId' => $taskId,
                    'templateId' => $templateId,
                    'docFileId' => $fileId,
                ]
            );
            $onGeneratedEvent->send();
            $additionalParams = $onGeneratedEvent->getResults();
        }
        else $this->returnError("Не удалось прикрепить файл");

        unlink($path);


        return [
            $taskId,
            $templateFileId,
            'ADDITIONAL_PARAMS' => $additionalParams ? end($additionalParams)->getParameters() : [],
        ];
    }

    function loadDocument(string $name, string $path) {
        if(!\Bitrix\Main\Loader::includeModule('disk'))
            return false;

        $driveInstance =  \Bitrix\Disk\Driver::getInstance();
        $storage = $driveInstance->getStorageByUserId(\Bitrix\Main\Engine\CurrentUser::get()->getId());
        $folder = $storage->getFolderForUploadedFiles();

        $file = [
            'name' => $name,
            'tmp_name' => $path,
        ];

        $fileId = false;

        if ($fileModel = $folder->uploadFile($file, ["NAME" => $file["name"], 'CREATED_BY' => \Bitrix\Main\Engine\CurrentUser::get()->getId()], array(), true)) {
            $fileId = $fileModel->getId();
        }

        return $fileId;
    }

    function getTaskDataById(int $taskId) {
        global $USER_FIELD_MANAGER;
        $fields = \Chelbit\TaskDocTemplates\Entity\Task::getFieldsSettings();
        $task = TaskTable::getList([
            'filter' => [
                'ID' => $taskId
            ],
            'select' => [
                ...array_keys($fields),
                'UF_*',
            ],
        ])->fetch() ?: throw new \Exception('Task not found');

        $fields = \Chelbit\TaskDocTemplates\Entity\Task::getFieldsSettings();
        $userFieldsRaw = $USER_FIELD_MANAGER->GetUserFields('TASKS_TASK', 0, LANGUAGE_ID, false);

        $userFields = [];
        foreach($userFieldsRaw as $key => $uf) {
            $userFields[$key] = [
                'TYPE' => $uf["USER_TYPE_ID"]
            ];
        }

        return [
            'data' => $task,
            'fields' => [
                ...$fields,
                ...$userFields,
            ]
        ];
    }

    function returnError(string $errorMessage) {
        $ec = new \Bitrix\Main\ErrorCollection();
        $ec->setError(new \Bitrix\Main\Error($errorMessage));
        return AjaxJson::createError($ec);
    }

    private function getTaskCrmEntityData(mixed $UF_CRM_TASK)
    {
        $result = [];
        foreach($UF_CRM_TASK as $entity) {
            $type = preg_replace('/\d/','', $entity);
            $id = preg_replace('/\D/','', $entity);

            $factory = null;

            switch($type) {
                case \CCrmOwnerTypeAbbr::Deal.'_':
                    [$factory, $entityKey] = [\ChelBit\Base\Entity\Deal::getFactory(), 'DEAL'];
                    break;
                case \CCrmOwnerTypeAbbr::Lead.'_':
                    [$factory, $entityKey] = [\ChelBit\Base\Entity\Lead::getFactory(), 'LEAD'];
                    break;
                case \CCrmOwnerTypeAbbr::Contact.'_':
                    [$factory, $entityKey] = [\ChelBit\Base\Entity\Contact::getFactory(), 'CONTACT'];
                    break;
                case \CCrmOwnerTypeAbbr::Company.'_':
                    [$factory, $entityKey] = [\ChelBit\Base\Entity\Company::getFactory(), 'COMPANY'];
                    break;
            }

            if(empty($factory) || empty($entityKey)) {
                continue;
            }

            $item = $factory->getItem($id);
            $result[$entityKey] = [
                'data' => $item->getData(),
                'fields' => $factory?->getFieldsCollection()?->toArray() ?: []
            ];
        }


        return $result;
    }

    private function getLsData(string $ls) {
        $lsData['data'] = \ChelBit\TaskDocTemplates\Integration\Oracle\DogMKD::getDataByLS($ls);
        if($lsData['data']['AMAP_ELECTRIC']){
            if($lsData['data']['AMAP_ELECTRIC'] == 'электрическая'){
                $lsData['data']['AMAP_ELECTRIC'] = 'установлено';
            }else{
                $lsData['data']['AMAP_ELECTRIC'] = '';
            }
        }

        if($lsData['data']['ELECTRONAGREV']){
            if($lsData['data']['ELECTRONAGREV'] == 'Неизвестно'){
                $lsData['data']['ELECTRONAGREV'] = '';
            }else{
                $lsData['data']['ELECTRONAGREV'] = 'установлено';
            }
        }

        if($lsData['data']['ELECTROOTOP']){
            if($lsData['data']['ELECTROOTOP'] == 'Нет'){
                $lsData['data']['ELECTROOTOP'] = '';
            }else{
                $lsData['data']['ELECTROOTOP'] = 'установлено';
            }
        }

        foreach($lsData['data'] as $field => $value) {
            if($value instanceof \Bitrix\Main\Type\DateTime) {
                $lsData['fields'][$field]['TYPE'] = 'datetime';
            }
            else {
                $lsData['fields'][$field] = [
                    'TYPE' => gettype($value),
                ];
            }
        }

        return $lsData;
    }

    public function getDate() : array {
        $data = [];
        $date = new \Bitrix\Main\Type\DateTime();
        $data = [
            'data' => [
                'D' => $date->format('d'),
                'M' => $date->format('m'),
                'Y' => $date->format('Y'),
                'M_NAME' => Helper::getMonthNameNominative((int)($date->format('m'))),
                'M_GENITIVE' => Helper::getMonthNameGenitive((int)($date->format('m'))),
            ],
            'fields' => [
                'D' => ['TYPE' => 'string'],
                'M' => ['TYPE' => 'string'],
                'Y' => ['TYPE' => 'string'],
                'M_NAME' => ['TYPE' => 'string'],
                'M_GENITIVE' => ['TYPE' => 'string'],
            ],
        ];

        return $data;
    }
}