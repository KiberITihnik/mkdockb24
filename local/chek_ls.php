<?php
define("NOT_CHECK_PERMISSIONS", true);
define("TOKEN", 'oD61C8I7pdul');
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");
 
if($_POST['tk'] == TOKEN && CModule::IncludeModule("crm")){
    if($_POST['companyType'] === 'ul'){
        $arFilter = [
            'UF_CRM_1614707290191'=>$_POST['ls'],
            'CHECK_PERMISSIONS'=>'N'
        ];
        $company = CCrmCompany::GetList([],$arFilter,['UF_*'],false)->Fetch();
//echo json_encode(['id'=>$company['ID']]);
		if(empty($company['ID'])){
					if($_POST['tf'] === 'te_yul'){
					echo json_encode(['id'=>'2054460']);
					}
					if($_POST['tf'] === 'ee_yul'){
					echo json_encode(['id'=>'2054455']);
					}
		}else{
			echo json_encode(['id'=>$company['ID']]);
		}
    }elseif($_POST['companyType'] === 's1'){
        $company = CCrmCompany::GetList([],['UF_CRM_1613818666735'=>$_POST['ls'],'CHECK_PERMISSIONS'=>'N'],['UF_*'],false)->Fetch();
//echo json_encode(['id'=>$company['ID']]);
//UF_CRM_1613818666735
		//UF_CRM_1624979509


		if(empty($company['ID'])){
				if($_POST['tf'] === 'te_fl'){
				echo json_encode(['id'=>'2054459']);
				}
				if($_POST['tf'] === 'ee_fl'){
				echo json_encode(['id'=>'2054454']);
				}
		}else{
			echo json_encode(['id'=>$company['ID']]);
		}
    }
}