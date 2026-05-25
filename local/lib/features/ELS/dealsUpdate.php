<?php
require_once('/home/bitrix/www/local/lib/features/ELS/config.php');
use Bitrix\Bizproc\Workflow\Entity\WorkflowInstanceTable;
use Bitrix\Bizproc\Workflow\Entity\WorkflowStateTable;
use Bitrix\Main\Loader;
use Bitrix\Main\Error;
$eventManager = Bitrix\Main\EventManager::getInstance();

$eventManager->AddEventHandler("crm", "onBeforeCrmDealAdd", "onBeforeCrmDealAdd");
$eventManager->AddEventHandler("crm", "onAfterCrmDealAdd", "onAfterCrmDealAdd");


function onBeforeCrmDealAdd(&$arFields)
{
    if ($arFields['SOURCE_ID'] == 'CALL' && !empty($arFields['LEAD_ID'])) { //условие для корректной конвертации лида в обращение при входящем звонке
        return true;
    }

    $start = microtime(true);

    if ($arFields['CATEGORY_ID'] > 0) return;
    $additionalData = $_REQUEST;
    $initialCompanyId = 0;

    if (isset($additionalData['INITIAL_DATA'])) {
        if (is_array($additionalData['INITIAL_DATA'])) {
            $initialCompanyId = (int)($additionalData['INITIAL_DATA']['COMPANY_ID'] ?? 0);
        } elseif (is_string($additionalData['INITIAL_DATA']) && $additionalData['INITIAL_DATA'] !== '') {
            $decodedInitialData = json_decode($additionalData['INITIAL_DATA'], true);

            if (json_last_error() === JSON_ERROR_NONE && is_array($decodedInitialData)) {
                $initialCompanyId = (int)($decodedInitialData['COMPANY_ID'] ?? 0);
            }
        }
    }

    $technical = 0;
    if ($additionalData && $initialCompanyId > 0 && !empty($additionalData['COMPANY_ID'])) {
        $companyId = $initialCompanyId;
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);
        $obItemLocal = $factory->getItem($companyId);
        $arResultLocal = $obItemLocal->getCompatibleData();
        if ($arResultLocal['UF_CRM_1613818666735'] == 'Технический ЛС') {
            $technical = 1;
        }
    }

    if ((($additionalData['PARENT_TYPE_ID'] == ELS_ID && $additionalData['PARENT_ID'] > 0) || $technical) && !$arFields['AUTOMATIC']) {
        if ($additionalData['principals']) {
            $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);

            $arFilter = [];
            if ($additionalData['PARENT_TYPE_ID'] == ELS_ID && $additionalData['PARENT_ID'] > 0) {
                $arFilter = [
                    PARENT_ID => $additionalData['PARENT_ID'],
                    'UF_CRM_1614705167584' => $additionalData['principals']
                ];
            } elseif ($technical) {
                $arFilter = [
                    '=UF_CRM_1613818666735' => 'Технический ЛС',
                    '=UF_CRM_1614705167584' => $additionalData['principals']
                ];
            }

            if (!$arFilter) {
                return true;
            }

            $items = $factory->getItems(array(
                'select' => ['ID', 'TITLE'],
                'filter' => $arFilter,
            ));
            $arCompanyId = [];
            //$arTitle = [];
            foreach ($items as $item) {
                $arResult = $item->getCompatibleData();
                $arCompanyId[] = $arResult['ID'];
               // $arTitle[] = $arResult['TITLE'];
            }

            $arLocalFields = $arFields;
            $arChildDeals = [];
            foreach ($arCompanyId as $key => $value) {
                if ($key == 0) {
                    continue;
                }

                $oDeal = new \CCrmDeal(false);
                $arLocalFields['AUTOMATIC'] = true;
                $arLocalFields['COMPANY_ID'] = $value;

                if (!$arLocalFields['CONTACT_IDS']) {
                    $arContactDataJson = $additionalData['CLIENT_DATA'];
                    $arContactData = json_decode($arContactDataJson, true);

                    if ($arContactData['CONTACT_DATA']) {
                        $arContacts = [];
                        foreach ($arContactData['CONTACT_DATA'] as $keyContact => $valueContact) {
                            if ($valueContact['id'] > 0) {
                                $arLocalFields['CONTACT_IDS'][] = $valueContact['id'];
                            }
                        }
                    }
                }

                $dealId = $oDeal->Add($arLocalFields, true, [
                    'REGISTER_SONET_EVENT' => 'Y',
                    'CURRENT_USER'=>1
                ]);
                if ($dealId > 0) {
                    $arChildDeals[] = ['D' => $dealId, 'C' => $arLocalFields['COMPANY_ID']];

                    try {
                        // 1. Проверяем необходимые модули
                        if (!Loader::includeModule('bizproc') || !Loader::includeModule('crm')) {
                            throw new \Exception('Не удалось загрузить модули bizproc или crm');
                        }

                        $dealId = $dealId;
                        $templateId = 462;
                        $userId = 1;

                        $documentId = "DEAL_" . $dealId;
                        $complexDocumentId = ['crm', 'CCrmDocumentDeal', $documentId];

                        // 2. Проверяем, запускался ли процесс ранее
                        $hasProcess = WorkflowStateTable::getList([
                            'select' => ['ID'],
                            'filter' => [
                                '=MODULE_ID' => 'crm',
                                '=ENTITY'    => 'CCrmDocumentDeal',
                                '=DOCUMENT_ID' => $documentId,
                                '=WORKFLOW_TEMPLATE_ID' => $templateId
                            ],
                            'limit' => 1
                        ])->fetch();

                        if ($hasProcess) {
                            // Процесс уже есть в истории — выходим или логируем
                            return;
                        }

                        // 3. Запуск процесса
                        $arErrors = [];
                        $workflowId = \CBPDocument::StartWorkflow(
                            $templateId,
                            $complexDocumentId,
                            ['TargetUser' => "user_" . $userId],
                            $arErrors
                        );

                        if (!empty($arErrors)) {
                            // Ошибки логики бизнес-процесса (например, не заполнены поля)
                            $errorMsg = "";
                            foreach ($arErrors as $e) {
                                $errorMsg .= (is_array($e) ? $e['message'] : $e) . ". ";
                            }
                            throw new \Exception("Ошибки БП: " . $errorMsg);
                        }

                        // Успешный запуск
                        // echo "Запущен процесс: " . $workflowId;

                    } catch (\Throwable $e) {
                        // Ловим всё: от ошибок в коде до исключений БД
                        \CEventLog::Add([
                            "SEVERITY" => "ERROR",
                            "AUDIT_TYPE_ID" => "MY_CUSTOM_BP_START",
                            "MODULE_ID" => "main",
                            "ITEM_ID" => $dealId,
                            "DESCRIPTION" => "Ошибка запуска БП {$templateId}: " . $e->getMessage(),
                        ]);
                    }
                }
            }
            $arFields['COMPANY_ID'] = $arCompanyId[0];

            $jsonString = json_encode($arChildDeals, JSON_UNESCAPED_UNICODE); // JSON_UNESCAPED_UNICODE для корректного вывода кириллицы

            if ($jsonString !== false) {
                $arFields['UF_CRM_PRINCIPALS_DEALS_JSON'] = $jsonString;
            } else {
                // Обработка ошибки json_encode, если данные некорректны
                error_log("Error encoding PRINCIPALS_DEALS for deal: " . print_r($arChildDeals, true));
            }
            //$arFields['PRINCIPALS_DEALS'] = $arChildDeals;

        } elseif (isset($additionalData['principals_count']) && $additionalData['principals_count'] == 0) {
            return true;
        } else {
            global $APPLICATION;
            $APPLICATION->ThrowException('Для создания обращения нужно выбрать Принципалы!');
            $arFields['RESULT_MESSAGE'] = 'Для создания обращения нужно выбрать Принципалы!';
            return false;
        }
    }
    elseif ((int)$arFields['COMPANY_ID'] === 0 && $initialCompanyId === 0 && (int)$arFields['CATEGORY_ID'] === 0) {

        global $USER;
        $file = '/home/bitrix/www/local/log/features/els/error-create-deal_' . date('Y-m-d') . '.log';
        file_put_contents($file, date('H:i:s') . '   Error create Deal by empty Company' . PHP_EOL, FILE_APPEND);
        file_put_contents($file, '$USER:' . PHP_EOL, FILE_APPEND);
        file_put_contents($file, 'ID   ' . $USER->GetID() . PHP_EOL, FILE_APPEND);
        file_put_contents($file, 'NAME ' . $USER->GetFullName() . PHP_EOL, FILE_APPEND);
        file_put_contents($file, 'arFields:' . PHP_EOL, FILE_APPEND);
        file_put_contents($file, print_r($arFields, true), FILE_APPEND);
        file_put_contents($file, '$_REQUEST:' . PHP_EOL, FILE_APPEND);
        file_put_contents($file, print_r($_REQUEST, true), FILE_APPEND);
        file_put_contents($file, '$_SERVER:' . PHP_EOL, FILE_APPEND);
        file_put_contents($file, print_r($_SERVER, true), FILE_APPEND);
        file_put_contents($file, '-----------------------------------------' . PHP_EOL, FILE_APPEND);

        global $APPLICATION;
        $APPLICATION->ThrowException('Для создания обращения нужно выбрать объект!');
        $arFields['RESULT_MESSAGE'] = 'Для создания обращения нужно выбрать объект!';
        return false;
    } else {
        file_put_contents('/home/bitrix/www/local/log/testEls.log', print_r('без условий', true) . PHP_EOL, FILE_APPEND);
    }
}


function onAfterCrmDealAdd(&$arFields)
{
    $start = microtime(true);
    $t = $arFields['COMPANY_ID'];
    if ($arFields['CATEGORY_ID'] > 0) return;
    $additionalData = $_REQUEST;
    $arContactDataJson = $additionalData['CLIENT_DATA'];
    $connection = \Bitrix\Main\Application::getConnection();
    $sqlHelper = $connection->getSqlHelper();
    $newValue = serialize($arFields['UF_CRM_1615486334735']);
    $escapedValue = $sqlHelper->forSql($newValue);

    $connection->queryExecute("
    UPDATE b_uts_crm_deal 
    SET UF_CRM_1615486334735 = '" . $escapedValue . "' 
    WHERE VALUE_ID = ".$arFields['ID']);
    
    $arChildDeals = []; // Инициализируем пустым массивом
    if (!empty($arFields['UF_CRM_PRINCIPALS_DEALS_JSON'])) {
        $decodedData = json_decode($arFields['UF_CRM_PRINCIPALS_DEALS_JSON'], true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $arChildDeals = $decodedData;
        } else {
            error_log("Error decoding PRINCIPALS_DEALS JSON for deal ID {$arFields['ID']}: " . json_last_error_msg());
            file_put_contents('/home/bitrix/www/local/log/testElsAfter.log', print_r("Error decoding PRINCIPALS_DEALS JSON for deal ID {$arFields['ID']}: " . json_last_error_msg() . PHP_EOL, true), FILE_APPEND);
        }
    }

    $arContactData = json_decode($arContactDataJson, true);

    if ($arFields['COMPANY_ID'] > 0 && $additionalData['principals'] && (!$arFields['CONTACT_ID'] && !$arFields['CONTACT_IDS']) && !$arContactData['CONTACT_DATA']) {
        /*$child = new ItemIdentifier(\CCrmOwnerType::Deal, $arFields['COMPANY_ID']);
        $parents = Container::getInstance()->getRelationManager()->getParentElements($child);
        $counter = 0;
        foreach ($parents as $value) {
            if ($value->getEntityTypeId() == \CCrmOwnerType::Contact) {
                $counter++;
            }
        }*/
        //if($counter==0){
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);
        $items = $factory->getItems(array(
            'select' => ['ID', 'TITLE'],
            'filter' => ['=ID' => $arFields['COMPANY_ID']],
        ));
        $arCompanyId = '';
        $arTitle = '';
        foreach ($items as $item) {
            $arResult = $item->getCompatibleData();
            $arCompanyId = $arResult['ID'];
            $arTitle = trim($arResult['TITLE']);
            break;
        }

        //CONTACTS DATA START//
        if ($arCompanyId > 0 && $arTitle && $arTitle != '-' && strlen($arTitle) > 5) {
            $arContacts = [];

            $arContacts = \Bitrix\Crm\Binding\ContactCompanyTable::getCompanyContactIDs($arCompanyId);

            if ($arContacts) {
                $child = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Deal, $arFields['ID']);
                foreach ($arContacts as $item) {
                    $parent = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Contact, $item);
                    $result = \Bitrix\Crm\Service\Container::getInstance()->getRelationManager()->bindItems($parent, $child);
                }
            }
        }
        //CONTACTS DATA END//
        //}
    }
    //Прикрепляем НОВЫЕ контакты к сделкам созданным из принципалов
    if ($additionalData['principals'] && $arChildDeals) {
        //if(!$arFields['CONTACT_IDS']) {
        if ($arContactData['CONTACT_DATA']) {
            $search = 0;
            $arContacts = [];
            foreach ($arContactData['CONTACT_DATA'] as $keyContact => $valueContact) {
                if ($valueContact['id'] > 0) {
                    $arContacts[] = $valueContact['id'];
                } else {
                    $search = 1;
                }
            }

            if ($search == 1) {
                $child = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Deal, $arFields['ID']);
                $parents = \Bitrix\Crm\Service\Container::getInstance()->getRelationManager()->getParentElements($child);
                $parentId = [];
                foreach ($parents as $value) {
                    if ($value->getEntityTypeId() == \CCrmOwnerType::Contact) {
                        $parentId[] = $value->getEntityId();
                    }
                }
                if ($parentId) {
                    foreach ($arChildDeals as $childElemet) {
                        $child = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Deal, $childElemet['D']);
                        $company = $childElemet['C'] ? new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Company, $childElemet['C']) : false;
                        foreach ($parentId as $key => $value) {
                            if (!in_array($value, $arContacts)) {
                                $contact = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Contact, $value);
                                $result = \Bitrix\Crm\Service\Container::getInstance()->getRelationManager()->bindItems($contact, $child);
                                if ($company) {
                                    $result = \Bitrix\Crm\Service\Container::getInstance()->getRelationManager()->bindItems($company, $contact);
                                }
                            }
                        }
                    }
                }
            }

            //}
        }
    }

    //Прикреаляем ВСЕМ сделкам ЕЛС, если он есть у Объекта
    if ($arFields['COMPANY_ID'] > 0) {
        $factory = \Bitrix\Crm\Service\Container::getInstance()->getFactory(\CCrmOwnerType::Company);
        $items = $factory->getItems(array(
            'select' => ['*'],
            'filter' => ['=ID' => $arFields['COMPANY_ID']],
        ));

        foreach ($items as $item) {
            $arResult = $item->getCompatibleData();
            if ($arResult[PARENT_ID] > 0) {

                $child = new \Bitrix\Crm\ItemIdentifier(\CCrmOwnerType::Deal, $arFields['ID']);

                $factory = Bitrix\Crm\Service\Container::getInstance()->getFactory(ELS_ID);
                $item = $factory->getItem($arResult[PARENT_ID]);
                $parent = \Bitrix\Crm\ItemIdentifier::createByItem($item);

                $result = \Bitrix\Crm\Service\Container::getInstance()->getRelationManager()->bindItems($parent, $child);
                break;
            }
        }
    }

    //Если у сделки есть автоматически созданные сделка из принципалов - запускаем БП на создание
    if ($arChildDeals) {
        foreach ($arChildDeals as $childElemet) {
            $db_res = CBPWorkflowTemplateLoader::GetList(
                array('SORT' => 'DESC'),
                array('ENTITY' => 'CCrmDocumentDeal', 'AUTO_EXECUTE' => CBPDocumentEventType::Create), // Фильтр: сущность Deal и тип события "при создании"
                false, // Не считаем общее количество
                false, // Не ограничиваем кол-во результатов (все подходящие шаблоны)
                array("ID", "NAME", "AUTO_EXECUTE", "SORT") // Выбираем нужные поля шаблона
            );

            while ($res = $db_res->Fetch()) { // Перебираем все найденные шаблоны БП
                // Пытаемся запустить БП по шаблону $res['ID'] для конкретной сделки $childElemet['D']
                $wfId = CBPDocument::StartWorkflow(
                    $res['ID'], // ID шаблона БП
                    array("crm", "CCrmDocumentDeal", 'DEAL_' . $childElemet['D']), // Идентификатор документа (сделки), для которой запускается БП
                    [], // Параметры инициализации (обычно пустые при AUTO_EXECUTE)
                    $arErrorsTmp // Массив для получения сообщений об ошибках
                );

                // --- Добавленная проверка ---
                if ($wfId !== false) {
                    // БП успешно запущен
                    // Записываем ID запущенного БП в лог, вместе с информацией о сделке и шаблоне
                    file_put_contents(
                        '/home/bitrix/www/local/log/testElsAfter.log',
                        print_r("БП ШАБЛОНА {$res['ID']} УСПЕШНО ЗАПУЩЕН ДЛЯ СДЕЛКИ {$childElemet['D']}. ID ЭКЗЕМПЛЯРА БП: $wfId" . PHP_EOL, true),
                        FILE_APPEND
                    );
                } else {
                    // БП не запустился
                    // Записываем ошибку в лог
                    $errorMessage = "Ошибка запуска БП ШАБЛОНА {$res['ID']} для сделки {$childElemet['D']}";
                    if (isset($arErrorsTmp) && is_array($arErrorsTmp) && !empty($arErrorsTmp)) {
                        $errorMessage .= ". Ошибки: " . print_r($arErrorsTmp, true);
                    }
                    $errorMessage .= PHP_EOL;

                    file_put_contents(
                        '/home/bitrix/www/local/log/testElsAfter.log',
                        $errorMessage,
                        FILE_APPEND
                    );
                }
            }
        }
    }
}
