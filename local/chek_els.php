<?php
define("NOT_CHECK_PERMISSIONS", true);
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");
if(!empty($_POST) && CModule::IncludeModule("crm")){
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
    }else{

		if(!empty($_POST['usluga'])){

			$usluga = json_decode($_POST['usluga'], true);
			foreach($usluga as $key=> $elementUsluga){

				if($elementUsluga != null){

				$arFilter = [
					'UF_CRM_1624979509'=>$_POST['ls'],
					'UF_CRM_1614705167584'=>$elementUsluga,
					'CHECK_PERMISSIONS'=>'N'
				];

        $company = CCrmCompany::GetList([],$arFilter,['UF_*'],false)->Fetch();
//echo json_encode(['id'=>$company['ID']]);

			$arObject[$key] = $company['ID'];

			}
		}

			$resultOb = json_encode($arObject);

			echo json_encode($resultOb);
			
			/*$current = print_r($resultOb, true);
						$send_to = 'wm@wm76.ru';
						$headers = 'From: wm@wm76.ru';
mail($send_to ,'LOGS_POST',$current,'LOGS_POST');*/


		}

    }

}