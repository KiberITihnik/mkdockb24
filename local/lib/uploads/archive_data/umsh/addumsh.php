<?php
namespace Local\Uploads\ArchiveData;


use Bitrix\Crm\DealTable;
use Bitrix\Crm\StatusTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;
use Bitrix\Main\Loader;
use Bitrix\Crm\Service\Container;
class AddUmshService
{
    const LINK_CSV = '/home/bitrix/intdb/umsh.csv';	

    public static function startUploadUmsh()
    {
        $categoryID = 2;
        $arCsv = self::getCsv();
        $arUmsh = self::getUmshCrm($categoryID);
        $diffUmsh = self::diffCsvAndUmshCrm($arUmsh, $arCsv);
        self::addUmsh($diffUmsh);
    }
	public static function startUpdateUmsh()
	{
		$categoryID = 2;
        $arCsv = self::getCsv();
		//var_dump($arCsv);
		if ($arCsv) {
			self::updateUmsh($arCsv);
		}		
	}
	public static function startUpdateStageUmsh()
	{
		$categoryID = 2;
        $arCsv = self::getCsv();
		//var_dump($arCsv);
		if ($arCsv) {
			self::updateStageUmsh($arCsv);
		}		
	}
    public static function getCsv():array
    {
		
        $csvArray = [];
        if (($handle = fopen(self::LINK_CSV, "r")) !== FALSE) {
            $headers = fgetcsv($handle, 0, ';');
            if ($headers !== FALSE) {
                while ($data = fgetcsv($handle, 0, ';')) {
					
                    $csvArray[] = array_combine($headers, $data);
                }
            }
            fclose($handle);
        }

        return $csvArray;
    }

    public static function diffCsvAndUmshCrm(array $arUmsh, array $arCsv): array
    { var_dump(count($arCsv));
        $idsUmsh = [];
        foreach ($arUmsh as $id) {
            $idsUmsh[] =  $id['ID'];
        }
        $umshForAdd = [];
       // $umshForUpdate = [];
        $fp = fopen('/home/bitrix/intdb/umsh_for_update.csv', 'w');
        foreach ($arCsv as $umsh) {
            //var_dump(in_array($umsh['ID'], $idsUmsh));
            if (in_array($umsh['ID'], $idsUmsh)) {
               // $umshForUpdate[] = $umsh;
                fputcsv($fp, $umsh, ';', '"', '');
            } else {
                $umshForAdd[] = $umsh;
            };

        }
        echo 'count($umshForAdd)';
        var_dump(count($umshForAdd));
        return $umshForAdd;
    }
    public static function getUmshCrm(int $categoryID)
    {
        //получим все умш
        $listUmsh = DealTable::getList([
            'order' => [],
            'select' => ['ID'],
            'filter' => [
                '=CATEGORY_ID' => 2,
            ]
        ]);
        $umsh=[];
        while ($umshData = $listUmsh->fetch()) {
            $umsh[] = $umshData;
        }

        return $umsh;
    }
    public static function addUmsh(array $umshDatas)
    {
        $umshCreated = 0;
        $usersList = self::getUsers();
        $departmentsList = self::getDepartmentsList();
        $stageUmsh = self::getStageUmsh();
        $statusList = self::getUserFieldsEnumList('UF_CRM_1628158761');
        $vazhnost = self::getUserFieldsEnumList('UF_CRM_1621195564');
        $rezolutsiya = self::getUserFieldsEnumList('UF_CRM_1629372106');
        $umshFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        foreach ($umshDatas as $umshData) {
            $fields = [
                'CATEGORY_ID' => 2,
                'STAGE_ID' => $stageUmsh[$umshData['STAGE_ID']],
                //'OBSERVER' => $umshData['OBSERVER'],
                'ASSIGNED_BY_ID' => $usersList[$umshData['ASSIGNED_BY_ID']],
                'TITLE' => $umshData['TITLE'],
                'CREATED_BY' => $usersList[$umshData['CREATED_BY']],
               // 'DATE_MODIFY' => $umshData['DATE_MODIFY'],
              //  'UF_CRM_MODIFIED_BY' => $umshData['UF_CRM_MODIFIED_BY'] ? $usersList[$umshData['UF_CRM_MODIFIED_BY']] : 1,
                'BEGINDATE' => $umshData['DATE_CREATE'],
                'CLOSEDATE' => $umshData['DATE_CLOSE'],
                'UF_CRM_1629968878' => $umshData['UF_CRM_1629968878'], //Что будем улучшать?
                'UF_CRM_1639470148' => $stageUmsh[$umshData['UF_CRM_1639470148']], //Изменение стадий УМШ
                'UF_DATA_PLAN' => $umshData['UF_DATA_PLAN'],
                'UF_STATUS_NOTE' => $umshData['UF_STATUS_NOTE'],
                'UF_DAY_INST' => $umshData['UF_DAY_INST'],
                'UF_DATA_PLAN_YMSH' => $umshData['UF_DATA_PLAN_YMSH'],
                'UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION' => $departmentsList[$umshData['UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION']],
                'UF_CRM_1721119820453' => $umshData['UF_CRM_1721119820453'], //Предыдущий крайний срок (DEADLINE 1)
                'UF_CRM_1619119234599' => $umshData['UF_CRM_1619119234599'], //Дата изменения стадии
                'UF_CRM_1620297330' => $departmentsList[$umshData['UF_CRM_1620297330']], //Подразделение инициатора
                'UF_CRM_1621195564' => $vazhnost[$umshData['UF_CRM_1621195564']], //Важность
                //'UF_CRM_1628145827' => $umshData['UF_CRM_1628145827'], //Дополнительная информация
                'UF_CRM_1628072517' => $umshData['UF_CRM_1628072517'], //Как будем улучшать?
                'UF_CRM_1628143935' => $umshData['UF_CRM_1628143935'], //Краткое содержание предложения
                'UF_CRM_1628143208' => $umshData['UF_CRM_1628143208'], //Наименование предложения
                'UF_CRM_1628669688' => $umshData['UF_CRM_1628669688'], //Номер и дата протокола проектного комитета
                'UF_CRM_1628145664' => $umshData['UF_CRM_1628145664'], //Ожидаемый эффект
                'UF_CRM_1628144100' => $departmentsList[$umshData['UF_CRM_1628144100']], //Отделение инициатора
                'UF_CRM_1628145625' => $umshData['UF_CRM_1628145625'], //Предлагаемое решение
                //'UF_CRM_1628669762' => $umshData['UF_CRM_1628669762'], //Протокол проектного комитета
                'UF_CRM_1628669920' => $umshData['UF_CRM_1628669920'], //Прямой эффект от внедрения
                'UF_CRM_1629372106' => $rezolutsiya[$umshData['UF_CRM_1629372106']], //Резолюция ПК
                'UF_CRM_1628158761' => $statusList[$umshData['UF_CRM_1628158761']], //Статус
                'UF_CRM_1628145589' => $umshData['UF_CRM_1628145589'], //Существующая ситуация и связанные с ней проблемы
                'UF_CRM_1628143991' => $usersList[$umshData['UF_CRM_1628143991']], //ФИО инициатора
                'UF_CRM_1628669838' => $usersList[$umshData['UF_CRM_1628669838']] ? $usersList[$umshData['UF_CRM_1628669838']] : 0, //Фактический исполнитель
                'UF_CRM_1737433252' => $umshData['ID'], // Старый идентификатор
            ];

            if ($fields['UF_CRM_1737433252'] == '3964564') continue;
            var_dump($fields);
            $umshItem = $umshFactory->createItem();
            $umshItem->setCategoryId($fields['CATEGORY_ID']); // Воронка
            $umshItem->setStageId($fields['STAGE_ID']); // Стадия сделки
            $umshItem->setAssignedById($fields['ASSIGNED_BY_ID']); // Ответственный
            if (!empty($umshData['TITLE'])) $umshItem->setTitle($umshData['TITLE']); // Название
            $umshItem->setCreatedBy($fields['CREATED_BY']);
            $umshItem->setBegindate($fields['BEGINDATE']);
            $umshItem->setClosedate($fields['CLOSEDATE']);
            $umshItem->set('UF_CRM_1629968878', $fields['UF_CRM_1629968878']);
            $umshItem->set('UF_CRM_1639470148', $fields['UF_CRM_1639470148']);
            $umshItem->set('UF_DATA_PLAN', $fields['UF_DATA_PLAN']);
            $umshItem->set('UF_STATUS_NOTE', $fields['UF_STATUS_NOTE']);
            $umshItem->set('UF_DAY_INST', $fields['UF_DAY_INST']);
            $umshItem->set('UF_DATA_PLAN_YMSH', $fields['UF_DATA_PLAN_YMSH']);
            $umshItem->set('UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION', $fields['UF_CRM_DEAL_UMSH_CONTRACTOR_DIVISION']);
            $umshItem->set('UF_CRM_1721119820453', $fields['UF_CRM_1721119820453']);
            $umshItem->set('UF_CRM_1619119234599', $fields['UF_CRM_1619119234599']);
            $umshItem->set('UF_CRM_1620297330', $fields['UF_CRM_1620297330']);
            $umshItem->set('UF_CRM_1621195564', $fields['UF_CRM_1621195564']);
            //$umshItem->set('UF_CRM_1628145827', $fields['UF_CRM_1628145827']);
            $umshItem->set('UF_CRM_1628072517', $fields['UF_CRM_1628072517']);
            $umshItem->set('UF_CRM_1628143935', $fields['UF_CRM_1628143935']);
            $umshItem->set('UF_CRM_1628143208', $fields['UF_CRM_1628143208']);
            $umshItem->set('UF_CRM_1628669688', $fields['UF_CRM_1628669688']);
            $umshItem->set('UF_CRM_1628145664', $fields['UF_CRM_1628145664']);
            $umshItem->set('UF_CRM_1628144100', $fields['UF_CRM_1628144100']);
            $umshItem->set('UF_CRM_1628145625', $fields['UF_CRM_1628145625']);
            $umshItem->set('UF_CRM_1628669920', $fields['UF_CRM_1628669920']);
            $umshItem->set('UF_CRM_1629372106', $fields['UF_CRM_1629372106']);
            $umshItem->set('UF_CRM_1628158761', $fields['UF_CRM_1628158761']);
            $umshItem->set('UF_CRM_1628145589', $fields['UF_CRM_1628145589']);
            $umshItem->set('UF_CRM_1628143991', $fields['UF_CRM_1628143991']);
            $umshItem->set('UF_CRM_1628669838', $fields['UF_CRM_1628669838']);
            $umshItem->set('UF_CRM_1737433252', $fields['UF_CRM_1737433252']);
            $umshAddOperation = $umshFactory->getAddOperation($umshItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
            $umshAddResult = $umshAddOperation->launch();
            if (!$umshAddResult->isSuccess()) {

            } else {
                $umshCreated++;
                $umshUpdateOperation = $umshFactory->getUpdateOperation($umshItem)->disableCheckAccess()->disableBizProc()->disableAutomation();
                $umshUpdateResult = $umshUpdateOperation->launch();
            }
        }
        var_dump($umshCreated);
    }
	
	public static function updateUmsh(array $listUpdateUmsh)
	{
		$whatImprove = self::getIblockElements('whatimprovesys');		
        $howImprove = self::getIblockElements('howimprovesys');
		$umshFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
		foreach ($listUpdateUmsh as $umsh) {			
			$objUmsh = $umshFactory->getItem($umsh['ID']);			
			if (!$whatImprove[$umsh['UF_CRM_1629968878']] && !$howImprove[$umsh['UF_CRM_1628072517']]) continue;
			if ($whatImprove[$umsh['UF_CRM_1629968878']]) {
				$objUmsh->set('UF_CRM_1629968878', (int)$whatImprove[$umsh['UF_CRM_1629968878']]);
			}
			if ($howImprove[$umsh['UF_CRM_1628072517']]) {
				$objUmsh->set('UF_CRM_1628072517', (int)$howImprove[$umsh['UF_CRM_1628072517']]);
				
			}	
			$operation = $umshFactory->getUpdateOperation($objUmsh);
			$operation->disableCheckAccess();
			$operation->launch();
			
		}
	}
	public static function updateStageUmsh(array $listUpdateUmsh)
	{
		$stageUmsh = self::getStageUmsh();
		$umshFactory = Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
		foreach ($listUpdateUmsh as $umsh) {
			//if ($umsh['ID'] != 3617760) continue;
			//var_dump(111);
			self::terminateBP($umsh['ID']);
			$objUmsh = $umshFactory->getItem($umsh['ID']);
			var_dump($umsh);
			if (!$stageUmsh[$umsh['STAGE_ID']]) continue;
			$objUmsh->set('STAGE_ID', $stageUmsh[$umsh['STAGE_ID']]);
			$operation = $umshFactory->getUpdateOperation($objUmsh);
			$operation->disableCheckAccess();
			$operation->launch();
		}
	}
	
	public static function terminateBP(int $umshID):bool
	{
		$documentId = 'DEAL_'.$umshID;
		$arBp = \Bitrix\Bizproc\WorkflowInstanceTable::getList([                
			"filter"=>["DOCUMENT_ID"=>$documentId],			
			// "select"=>["ID","STATE"]
			])->fetchAll();
		$workflowId = $arBp['0']['ID'];
		$workflowTemplateId = $arBp['0']['WORKFLOW_TEMPLATE_ID'];
		$TerminateDocId = array("crm", "CCrmDocumentDeal", $documentId);                    
		$TerminateWorkFlow = \CBPDocument::TerminateWorkflow(
			$workflowId,
			$TerminateDocId,
			$TerminateError,
			'Процесс завершён.'
		);
		
		return true;
	}
	

    public static function getDepartmentsList():array
    {
        $objDepartments = SectionTable::getList(['filter' => ['IBLOCK_ID' => 1], 'select' => ['ID', 'NAME']]);
        $arrDepartments = [];
        foreach ($objDepartments as $objDepartment) {
            $arrDepartments[$objDepartment['NAME']] = $objDepartment['ID'];
        }
        return $arrDepartments;
    }
    public static function getUsers(): array
    {
        $objUsers = UserTable::getList(['select' => ['ID', 'NAME', 'LAST_NAME', 'SECOND_NAME']]);
        $arrUsers = [];
        foreach ($objUsers as $objUser) {
            $userName = $objUser['LAST_NAME'] . ' ' . $objUser['NAME'] . ' ' . $objUser['SECOND_NAME'];
            $arrUsers[$userName]  = $objUser['ID'];
        }
        return $arrUsers;
    }

    public static function getStageUmsh():array
    {
        $objStages = StatusTable::getList(['filter' => ['=ENTITY_ID' => 'DEAL_STAGE_2'], 'select' => ['STATUS_ID', 'NAME']]);
        $arrStages = [];
        foreach ($objStages as $objStage) {
            $arrStages[$objStage['NAME']] = $objStage['STATUS_ID'];
        }
        return $arrStages;
    }
    public static function getUserFieldsEnumList($userFieldID):array
    {
        global $USER_FIELD_MANAGER;
        $arFields = $USER_FIELD_MANAGER->GetUserFields("CRM_DEAL");
        $obEnum = new \CUserFieldEnum;
        $rsEnum = $obEnum->GetList(array(), array("USER_FIELD_ID" => $arFields[$userFieldID]["ID"]));
        $userFieldEnumList = [];
        while($arEnum = $rsEnum->GetNext()){
            $userFieldEnumList[$arEnum["VALUE"]] = $arEnum['ID'];
        }
        return $userFieldEnumList;
    }
	
	public static function getIblockElements(string $code): array
	{
		
		$iblockID = \Bitrix\Iblock\IblockTable::getList(['filter'=>['CODE'=>$code]])->Fetch()['ID'];
		if (!$iblockID) return [];
		$elements = \Bitrix\Iblock\ElementTable::getList([
            'order'     => ['ID' => 'DESC'],
            'select'    => ['ID', 'NAME'],
            'filter'    => ['=ACTIVE' => 'Y',"=IBLOCK_ID" => $iblockID],
        ])->fetchAll();

		$list = [];
		foreach ($elements as $element) {
			$list[$element['NAME']] = $element['ID'];
		}
		return $list;
	}
}