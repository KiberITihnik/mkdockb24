<?php
use \Bitrix\Main;
use \Bitrix\Crm;
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');

$name = "Текст*89";
$arParams = array("replace_space"=>"-","replace_other"=>"-");

if(isset($_GET['dealID'])){
    $contact = '';
    $deal = CCrmDeal::GetByID($_GET['dealID']);


    /* разбор коментария */
    $CommentsExplode = explode('<br>', $deal['COMMENTS']);
    foreach ($CommentsExplode as $cExplode){
        $RescExplode[] = explode(':', $cExplode);

    }
    $RescExplode2 = [];
    foreach ($RescExplode as $modifi){
        if($modifi[0]){
            $RescExplode2[Cutil::translit($modifi[0],"ru",$arParams)] = $modifi;
        }
    }

        $findEmail = $_GET['email'];
        $arContactIDs = [];

        $res = new Crm\Integrity\DuplicateCommunicationCriterion( Crm\CommunicationType::EMAIL_NAME, $findEmail);
        $duplicate = $res->find( \CCrmOwnerType::Contact, 1);

    if($duplicate){
        $entities = $duplicate->getEntities();
        if ( !empty($entities) )
        {
            foreach($entities as $entity)
            {
                $arContactIDs[] = $entity->getEntityID();
            }
        }
    }

    if($arContactIDs[0]){
        $contact = CCrmContact::GetList([],['ID'=>$arContactIDs[0]],[],false)->Fetch();
    }elseif ($deal['COMPANY_ID']){
        $company = CCrmCompany::GetList([],['ID'=>$deal['COMPANY_ID']],[],false)->Fetch();
    }
   // sendMail($contact);
 if(empty($contact)){
     //массив полей контакта
     $arFields = array(
         "NAME" => $RescExplode2['fio'][1],
         "LAST_NAME" => "",
         "ADDRESS" => trim($RescExplode2['adres-obekta'][1]),
         "BIRTHDATE" => '',
         "COMPANY_ID"=>$company['ID'],
         "POST" => "",
         "OPENED" => "Y",
         "EXPORT" => "Y",
         //так хитро заполняются имейл, телефон
         'FM' => array(
             'EMAIL' => array(
                 'n0' => array('VALUE' => $_GET['email'], 'VALUE_TYPE' => 'WORK')
             ),
             'PHONE' => array(
                 'n0' => array('VALUE' => $RescExplode2['telefon'][1], 'VALUE_TYPE' => 'WORK')
             )
         ),
         //id ответственного менеджера
         "ASSIGNED_BY_ID" => "1",
         "UF_CRM_1665580974"=>$RescExplode['nomer-edinogo-litsevogo-scheta'][1],
     );

//создаем контакт
     $oContact = new CAllCrmContact();
     $iContactID = $oContact->Add($arFields);

     $contact = CCrmContact::GetList([],['ID'=>$iContactID],[],false)->Fetch();
 }

    header('Content-type: application/json');
    echo json_encode(['contact' => $contact, 'deal'=>$deal]);
    die();
}

// возврат пустоты если ничего не сработало
header('Content-type: application/json');
echo json_encode(['sections' => []]);
die();

