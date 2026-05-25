<?php
define("NOT_CHECK_PERMISSIONS", true);
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");
if(!empty($_POST) && CModule::IncludeModule("crm")){
    if($_POST['companyType'] === 'ul'){
        $themeBitrix = '';
        $themeGroupBitrix = '';
        switch ($_POST['theme']){
            case 'Внесение изменений по лицевому счёту/договору':
                $themeBitrix = '96';
                $themeGroupBitrix = '48';
                break;
            case 'Некачественная поставка электроэнергии':
                $themeBitrix = '105';
                $themeGroupBitrix = '49';
                break;
            case 'Заключение договора':
                $themeBitrix = '96';
                $themeGroupBitrix = '48';
                break;
            case 'Расторжение договора':
                $themeBitrix = '96';
                $themeGroupBitrix = '48';
                break;
            case 'Неисправность прибора учета':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Замена прибора учета':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Ограничение подачи электроэнергии':
                $themeBitrix = '98';
                $themeGroupBitrix = '48';
                break;
            case 'Возврат/перенос денежных средств':
                $themeBitrix = '97';
                $themeGroupBitrix = '48';
                break;
            case 'Проведение перерасчёта':
                $themeBitrix = '96';
                $themeGroupBitrix = '48';
                break;
            case 'Хищение/несанкционированное потребление электроэнергии':
                $themeBitrix = '96';
                $themeGroupBitrix = '48';
                break;
            case 'Прочее':
                $themeBitrix = '99';
                $themeGroupBitrix = '48';
                break;
            case 'Автоинформирование потребителей':
                $themeBitrix = '64';
                $themeGroupBitrix = '48';
                break;
            case 'Работа личного кабинета':
                $themeBitrix = '100';
                $themeGroupBitrix = '48';
                break;
            case 'Иное':
                $themeBitrix = '99';
                $themeGroupBitrix = '48';
                break;
        }
        $arFilter = [
            'UF_CRM_1614707321464'=>$_POST['ls'],
            'CHECK_PERMISSIONS'=>'N'
        ];
        $company = CCrmCompany::GetList([],$arFilter,['UF_*'],false)->Fetch();
		if($company === false){
			$company['ID'] = 2054455;
		}
        echo json_encode(['id'=>$company['ID'],'theme' => $themeBitrix,'group'=>$themeGroupBitrix]);
    }else{
        $themeBitrix = '';
        $themeGroupBitrix = '';
        switch ($_POST['theme']){
            case 'Внесение изменений по лицевому счёту/договору':
                $themeBitrix = '74';
                $themeGroupBitrix = '45';
                break;
            case 'Некачественная поставка электроэнергии':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Заключение договора':
                $themeBitrix = '74';
                $themeGroupBitrix = '45';
                break;
            case 'Расторжение договора':
                $themeBitrix = '74';
                $themeGroupBitrix = '45';
                break;
            case 'Неисправность прибора учета':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Замена прибора учета':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Опломбирование/ снятие пломбы на приборе учета':
                $themeBitrix = '';
                $themeGroupBitrix = '49';
                break;
            case 'Ограничение подачи электроэнергии':
                $themeBitrix = '95';
                $themeGroupBitrix = '47';
                break;
            case 'Возврат/перенос денежных средств':
                $themeBitrix = '';
                $themeGroupBitrix = '46';
                break;
            case 'Проведение перерасчета':
                $themeBitrix = '';
                $themeGroupBitrix = '45';
                break;
            case 'Онлайн-заявка на получение справок':
                $themeBitrix = '85';
                $themeGroupBitrix = '46';
                break;
            case 'Смена вида тарифа':
                $themeBitrix = '66';
                $themeGroupBitrix = '44';
                break;
            case 'Доставка квитанций':
                $themeBitrix = '71';
                $themeGroupBitrix = '44';
                break;
            case 'Хищение/несанкционированное потребление':
                $themeBitrix = '';
                $themeGroupBitrix = '45';
                break;
            case 'Прочее':
                $themeBitrix = '72';
                $themeGroupBitrix = '44';
                break;
            case 'Автоинформирование потребителей':
                $themeBitrix = '64';
                $themeGroupBitrix = '44';
                break;
            case 'Работа личного кабинета':
                $themeBitrix = '70';
                $themeGroupBitrix = '44';
                break;
            case 'Иное':
                $themeBitrix = '72';
                $themeGroupBitrix = '44';
                break;
        }
        $company = CCrmCompany::GetList([],['UF_CRM_1613818666735'=>$_POST['ls'],'CHECK_PERMISSIONS'=>'N'],['UF_*'],false)->Fetch();
		if($company === false){
			$company['ID'] = 2054454;
		}
        echo json_encode(['id'=>$company['ID'],'theme' => $themeBitrix,'group'=>$themeGroupBitrix]);
    }
}