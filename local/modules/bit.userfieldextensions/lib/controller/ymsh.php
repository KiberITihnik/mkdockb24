<?php

namespace Bit\UserFieldExtensions\controller;
use Bitrix\Bizproc\Service\Entity\TrackingTable;
use Bitrix\Main\Application;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Context;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\Security\Sign\Signer;
use Bitrix\Main\SystemException;
use Bitrix\Main\Web\Json;
use Bitrix\Main\Loader;
use Bitrix\Main\UserFieldTable;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Service\Factory;
use Bitrix\Bizproc\Workflow\Entity\WorkflowStateTable;

class ymsh extends \Bitrix\Main\Engine\Controller
{
    /** @var float seconds */
    protected float $timeLimit = -1;

    /** @var float seconds */
    protected float $hitStartTime = -1;

    /** @var boolean */
    protected bool $timeLimitReached = false;

    /** @var object|array */
    protected object|array $dynamic;

    protected int $limit = 100;

    protected Factory $dealFactory;

    protected int $categoryId = 2;

    protected object|array $items;

    protected array $replaceFiled = [
        'UF_CRM_6_1739909782' => 'UF_CRM_1628158761',
        'UF_CRM_6_DATA_PLAN_YMSH' => 'UF_DATA_PLAN_YMSH',
        'UF_CRM_6_DAY_INST' => 'UF_DAY_INST',
        'UF_CRM_6_DEAL_UMSH_CONTRACTOR_DIVISION' => 'UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION',
        'UF_CRM_6_STATUS_NOTE' => 'UF_STATUS_NOTE',
        'UF_CRM_6_USER_NOTE' => 'UF_USER_NOTE',
    ];

    protected array $stage = [
        "C2:NEW" => "DT1032_26:NEW",
        "C2:6" => "DT1032_26:6",
        "C2:PREPARATION" => "DT1032_26:PREPARATION",
        "C2:PREPAYMENT_INVOICE" => "DT1032_26:PREPAYMENT_INVOICE",
        "C2:EXECUTING" => "DT1032_26:EXECUTING",
        "C2:FINAL_INVOICE" => "DT1032_26:FINAL_INVOICE",
        "C2:1" => "DT1032_26:1",
        "C2:2" => "DT1032_26:2",
        "C2:3" => "DT1032_26:3",
        "C2:4" => "DT1032_26:4",
        "C2:5" => "DT1032_26:5",
        "C2:WON" => "DT1032_26:SUCCESS",
        "C2:LOSE" => "DT1032_26:FAIL",
    ];

    protected array $replaceList = [
        'UF_CRM_1628144100' => 'UF_CRM_6_1628144100',
        'UF_CRM_1628158761' => 'UF_CRM_6_1739909782',
        'UF_CRM_1629372106' => 'UF_CRM_6_1629372106'
    ];

    protected array $replaceFile = [
        'UF_CRM_1628145827' => 'UF_CRM_6_1628145827',
        'UF_CRM_1628669762' => 'UF_CRM_6_1628669762'
    ];

    protected array $notNeedSelect = [
        'UF_CRM_6_PROJECT_COMMITTEE', 'UF_CRM_6_RESOLUTION_DIRECTOR'
    ];
    /**
     * @return array
     */
    public function firstAction(): array
    {
        $PID = $this->processToken();
        $this->dealFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $dealCount =  $this->dealFactory->getItemsCount(['CATEGORY_ID' => 2]);

        $progressData['TOTAL_ITEMS'] = $dealCount;
        $progressData['LAST_ID'] = 0;
        $progressData['ITERATOR'] = 0;
        $progressData['ERROR'] = 0;
        $progressData['ERROR_ID'] = [];
        $progressData = (new Signer())->sign(Json::encode($progressData));
        $localStorage = $this->localStorage($PID);
        $localStorage->set($PID.'_data', $progressData);

        return [
            "STATUS" => "COMPLETED",
            "TOTAL_ITEMS" => 0,
            "PROCESSED_ITEMS" => 0,
            "SUMMARY" => "",
        ];
    }

    public function firstZniAction(): array
    {
        $PID = $this->processToken();
        $this->dealFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $dealCount =  $this->dealFactory->getItemsCount(['CATEGORY_ID' => 1, 'STAGE_ID' => ['C1:WON', 'C1:10']]);

        $progressData['TOTAL_ITEMS'] = $dealCount;
        $progressData['LAST_ID'] = 0;
        $progressData['ITERATOR'] = 0;
        $progressData['ERROR'] = 0;
        $progressData['ERROR_ID'] = [];
        $progressData = (new Signer())->sign(Json::encode($progressData));
        $localStorage = $this->localStorage($PID);
        $localStorage->set($PID.'_data', $progressData);

        return [
            "STATUS" => "COMPLETED",
            "TOTAL_ITEMS" => 0,
            "PROCESSED_ITEMS" => 0,
            "SUMMARY" => "",
        ];
    }

    /**
     * @return array
     */
    public function secondZniAction(): array
    {
        $PID = $this->processToken();
        $localStorage = $this->localStorage($PID);
        $progressData = $localStorage->get($PID.'_data');
        $progressData = Json::decode((new Signer())->unsign($progressData));

        $this->dealFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);

        $this->items = $this->getFactoryDealCrmZni($progressData['LAST_ID']);
        $this->startTimer(5);
        $i = 0;
        do
        {
            if ($this->items[$i]) {
                $data = $this->items[$i];
                $container = \Bitrix\Crm\Service\Container::getInstance();
                $dealFactory = $container->getFactory(\CCrmOwnerType::Deal);
                $deal = $dealFactory->getItem($data['ID']);
                $deal->set('UF_CONFIRMATION_EFFECT', $this->hasActiveBusinessProcesses($data['ID']));
                $operation = $dealFactory->getUpdateOperation($deal)
                ->disableAllChecks()
                ->disableBizProc()
                ->disableAfterSaveActions()
                ->disableAutomation()
                ->disableBeforeSaveActions();
                $result = $operation->launch();

                if(!$result->isSuccess()){
                    $progressData['ERROR']++;
                    $progressData['ERROR_ID'][] = $data['ID'];
                }

                $progressData['LAST_ID'] = $data['ID'];
                $progressData['ITERATOR']++;
                $i++;
            }
        }while($this->hasTimeLimitReached() !== true);

        $params = [
            "STATUS" => $progressData['ITERATOR'] >= $progressData["TOTAL_ITEMS"] ? "COMPLETED" : "PROGRESS",
            "TOTAL_ITEMS" => $progressData["TOTAL_ITEMS"],
            "PROCESSED_ITEMS" => $progressData['ITERATOR'],
            "SUMMARY" => "Всего ЗНИ найдено {$progressData["TOTAL_ITEMS"]} штук. Обработано {$progressData['ITERATOR']} из них с ошибками {$progressData['ERROR']} ".implode(', ', $progressData['ERROR_ID']),
        ];

        $progressData = (new Signer())->sign(Json::encode($progressData));
        $localStorage->set($PID.'_data', $progressData);
        return $params;
    }

    protected function hasActiveBusinessProcesses($dealId)
    {
        $connection = \Bitrix\Main\Application::getConnection();
        $sql = "
                SELECT 
                    t.ACTION_NOTE as TRACKING_ACTION_NOTE
                FROM 
                    b_bp_workflow_state ws
                INNER JOIN 
                    b_bp_tracking t ON ws.ID = t.WORKFLOW_ID
                WHERE 
                    ws.WORKFLOW_TEMPLATE_ID = 584
                    AND ws.DOCUMENT_ID = 'DEAL_{$dealId}'
                    AND t.ACTION_TITLE = 'Непосредственный руководитель подтверждает заявленный эффект от реализации'
                    AND t.ACTION_NOTE IN ('Документ принят', 'Документ отклонен')
                ORDER BY 
                    t.MODIFIED DESC
                LIMIT 1
            ";

        $workflowState = $connection->query($sql)->fetch();

        if(empty($workflowState))
            return '';

        if($workflowState['TRACKING_ACTION_NOTE'] == 'Документ принят')
            return 1203;

        if($workflowState['TRACKING_ACTION_NOTE'] == 'Документ отклонен')
            return 1205;

    }
    /**
     * @return array
     */
    public function secondAction(): array
    {
        $PID = $this->processToken();
        $localStorage = $this->localStorage($PID);
        $progressData = $localStorage->get($PID.'_data');
        $progressData = Json::decode((new Signer())->unsign($progressData));

        $this->dealFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $this->getDynamic();

        if(!empty($this->dynamic) && empty($progressData['SELECT_FIELD_CRM']))
            $progressData['SELECT_FIELD_CRM'] = $this->getUserFieldDynamic();

        if(!empty($this->replaceList) && empty($progressData['LIST']))
            $progressData['LIST'] = $this->getListEnum();

        $this->items = $this->getFactoryDealCrmYmsh($progressData['SELECT_FIELD_CRM'], $progressData['LAST_ID']);

        $this->startTimer(2);
        $i = 0;
        do
        {
            if ($this->items[$i]) {
                $data = $this->items[$i];
                if(!$this->addItemDynamic($data, $progressData['SELECT_FIELD_CRM'], $progressData['LIST'])){
                    $progressData['ERROR']++;
                    $progressData['ERROR_ID'][] = $data->getID();
                }

                $progressData['LAST_ID'] = $data->getId();
                $progressData['ITERATOR']++;
                $i++;
            }
        }while($this->hasTimeLimitReached() !== true);

        $params = [
            "STATUS" => $progressData['ITERATOR'] >= $progressData["TOTAL_ITEMS"] ? "COMPLETED" : "PROGRESS",
            "TOTAL_ITEMS" => $progressData["TOTAL_ITEMS"],
            "PROCESSED_ITEMS" => $progressData['ITERATOR'],
            "SUMMARY" => "Всего УМШ найдено {$progressData["TOTAL_ITEMS"]} штук. Обработано {$progressData['ITERATOR']} из них с ошибками {$progressData['ERROR']} ".implode(', ', $progressData['ERROR_ID']),
        ];

        $progressData = (new Signer())->sign(Json::encode($progressData));
        $localStorage->set($PID.'_data', $progressData);
        return $params;
    }

    /**
     * @return array
     */
    public function cancelAction(): array
    {
        $PID = $this->processToken();
        $localStorage = $this->localStorage($PID);
        $localStorage->offsetUnset($PID.'_data');
        return [
            'STATUS' => 'COMPLETED'
        ];
    }

    protected function localStorage($id)
    {
        return Application::getInstance()->getLocalSession($id);
    }

    protected function processToken(){
        return Context::getCurrent()->getRequest()->get("PROCESS_TOKEN");
    }

    protected function startTimer($timeLimit = 25)
    {
        $this->timeLimit = $timeLimit;
        $this->hitStartTime = time();
    }

    protected function hasTimeLimitReached(): bool
    {
        if ($this->timeLimit > 0)
        {
            if ($this->timeLimitReached)
            {
                return true;
            }
            if ((time() - $this->hitStartTime) >= $this->timeLimit)
            {
                $this->timeLimitReached = true;
                return true;
            }
        }

        return false;
    }

    protected function getDynamic() {
        if(!empty($this->dynamic) && is_object($this->dynamic))
            return $this->dynamic;

        Loader::includeModule('crm');
        $container = Container::getInstance();
        $typeDataClass = $container->getDynamicTypeDataClass();
        $this->dynamic = $typeDataClass::getList([
            'select' => ['ID', 'ENTITY_TYPE_ID'],
            'filter' => ['NAME' => 'UMSH'],
            'limit' => 1
        ])->fetchObject();

    }

    protected function getUserFieldDynamic(): array
    {
        $fieldDealCrm = ['ID', 'TITLE', 'ASSIGNED_BY_ID', 'CREATED_TIME', 'CREATED_BY', "MOVED_BY_ID", "STAGE_ID", "CLOSEDATE", "UPDATED_TIME", "MOVED_TIME", "OPENED", "BEGINDATE", "LAST_ACTIVITY_BY", "LAST_ACTIVITY_TIME"];
        $fields = UserFieldTable::getList([
            'select' => ['FIELD_NAME'],
            'filter' => ['=ENTITY_ID' => 'CRM_'.$this->dynamic->getID(), '!FIELD_NAME' => $this->notNeedSelect],
        ])->fetchCollection();

        foreach ($fields as $field) {
            $fieldDealCrm[] = $this->replaceFiled[$field['FIELD_NAME']] ?? str_replace('_' . $this->dynamic->getID() . '_', '_', $field['FIELD_NAME']);
        }
        return $fieldDealCrm;
    }

    protected function getListEnum(): array
    {
        $resultTime = $result = [];
        $enumRes = \CUserFieldEnum::GetList(['USER_FIELD_ID' => 'ASC'], ['USER_FIELD_NAME' => array_keys($this->replaceList)]);
        while ($enum = $enumRes->Fetch())
            $resultTime[$enum['VALUE']] = $enum['ID'];

        $enumRes = \CUserFieldEnum::GetList(['USER_FIELD_ID' => 'ASC'], ['USER_FIELD_NAME' => array_values($this->replaceList)]);
        while ($enum = $enumRes->Fetch()) {
            $result[$resultTime[$enum['VALUE']]] = $enum['ID'];
        }
        return $result;
    }

    /**
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    protected function getFactoryDealCrmZni($id): array
    {
        return \Bitrix\Crm\DealTable::getList([
            'select' => ['ID', 'STAGE_ID'],
            'filter' => [
                '>ID' => $id,
                '=CATEGORY_ID' => 1,
                'STAGE_ID' => ['C1:WON', 'C1:10']
            ],
            'order' => ['ID' => 'ASC']
        ])->fetchAll();
    }

    protected function getFactoryDealCrmYmsh($select, $id)
    {
        return $this->dealFactory->getItems([
            'select'=> $select,
            'filter'=> ['>ID' => $id, 'CATEGORY_ID' => $this->categoryId],
            'order' => ['ID' => 'ASC']
        ]);
    }

    protected function addItemDynamic($item, $select, $list): bool
    {
        $initialFields = [];
        $matchedKeys = array_intersect_key($item->getData(), array_flip($select));
        $dynamicFactory = Container::getInstance()->getFactory($this->dynamic->getEntityTypeId());

        foreach ($matchedKeys as $key => $matchedKey) {
            if(in_array($key, ['STAGE_ID', 'UF_CRM_1639470148']))
                $matchedKey = $this->stage[$matchedKey];

            if($this->replaceList[$key])
                $matchedKey = $list[$matchedKey];

            if($this->replaceFile[$key] && $matchedKey){
                if(is_array($matchedKey)){
                    foreach ($matchedKey as &$file) {
                        $file = $this->addFileNewDynamic($file, $dynamicFactory->getFieldsCollection()->getField($this->replaceFile[$key]));
                    }
                }else{
                    $matchedKey = $this->addFileNewDynamic($matchedKey, $dynamicFactory->getFieldsCollection()->getField($this->replaceFile[$key]));
                }
            }

            if($keyReplace = array_search($key, $this->replaceFiled)){
                $initialFields[$keyReplace] = $matchedKey;
            }else{
                $initialFields[str_replace('UF_CRM_', 'UF_CRM_'.$this->dynamic->getID().'_', $key)] = $matchedKey;
            }
            if($key == 'ID'){
                $initialFields['XML_ID'] = $initialFields['ID'];
            }


        }

        $saveOperation = $dynamicFactory->getAddOperation($dynamicFactory->createItem($initialFields));
        $saveOperation
//            ->disableAutomation()
//            ->disableBizProc()
            ->disableFieldProcession();
        $operationResult = $saveOperation->launch();
        if ( $operationResult->isSuccess() )
        {
            $id = $operationResult->getId();
            $observers = \Bitrix\Crm\Observer\Entity\ObserverTable::getlist([
                'select' => ['USER_ID'],
                'filter' => ['ENTITY_ID' => $initialFields['ID']]
            ])->fetchAll();
            foreach ($observers as $observer) {
                $arAdd = array(
                    'ENTITY_TYPE_ID' => $this->dynamic->getEntityTypeId(),
                    'ENTITY_ID' => $id,
                    'USER_ID' => $observer['USER_ID'],
                    'CREATED_TIME' => $initialFields['CREATED_TIME'],
                    'LAST_UPDATED_TIME' => $initialFields['CREATED_TIME']
                );
                \Bitrix\Crm\Observer\Entity\ObserverTable::add($arAdd);
            }
            return true;
        }
        else
        {
            return false;
        }
    }

    protected function addFileNewDynamic($id, $field){
        $fileUploader = Container::getInstance()->getFileUploader();
        return $fileUploader->saveFileTemporary($field, \CFile::makeFileArray($id));
    }
}