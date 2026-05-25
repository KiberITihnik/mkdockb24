<?php
use Bitrix\Main\Loader;
use Bitrix\Crm\Service\Container;

class bizproc{

    public static function OnTaskDelegate(&$arFields,$from,$to){
        if (!Loader::includeModule('crm')) {
            return;
        }

        $task = \CBPTaskService::GetList(
            [],
            ['ID' => $arFields, 'USER_ID' => $to],
            false,
            false,
            ['ID', 'WORKFLOW_ID', 'PARAMETERS']
        )->Fetch();

        if (!$task)
            return;

        $documentId = $task['PARAMETERS']['DOCUMENT_ID'][2] ?? '';
        if (strpos($documentId, 'DYNAMIC') === 0) {

            $parts = explode('_', $documentId);
            if (count($parts) >= 3) {
                $dynamicTypeId = (int)$parts[1];
                $elementId = (int)$parts[2];

                $container = Container::getInstance();
                $factory = $container->getFactory($dynamicTypeId);
                $item = $factory->getItem($elementId);
                $item->setAssignedById($to);
                $isYMSH = (stripos($item->getTitle(), 'УМШ') !== false);

                if ($isYMSH)
                    $item->set('UF_CRM_6_USER_NOTE', $to);

                $updateOperation = $factory->getUpdateOperation($item)->disableCheckAccess()->disableBizProc()->disableAutomation();
                $updateOperation->launch();
            }
        }else{
            $dealProvider = new \CCrmDeal(false);
            $dealID = str_replace('DEAL_','',$documentId);
            $deal = $dealProvider->GetByID($dealID);

            $ymsh = false;
            if(strpos($deal['TITLE'], 'ЗНИ') || $ymsh = strpos($deal['TITLE'], 'УМШ')){
                $dealFields = [
                    'ASSIGNED_BY_ID' => $to,
                ];
                if($ymsh){
                    $dealFields['UF_USER_NOTE'] = $to;
                }
                $dealProvider->Update(str_replace('DEAL_','',$documentId),$dealFields);
            }
        }










    }
}