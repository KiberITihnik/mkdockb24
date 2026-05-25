<?php
define("NOT_CHECK_PERMISSIONS", true);
define("TOKEN", 'oD61C8I7pd');
require_once($_SERVER['DOCUMENT_ROOT']. "/bitrix/modules/main/include/prolog_before.php");

if($_POST['tk'] == TOKEN && isset($_POST['ls'])){
    if (strlen($_POST['ls']) < 2 || substr($_POST['ls'], 0, 2) !== '74') {
        // заблокировать если длина меньше 2 ИЛИ не начинается на 74
        return false;
    }
    CModule::IncludeModule("crm");
    if($_POST['companyType'] === 'ul'){
        $arFilter = [
            'UF_CRM_1614707290191'=>$_POST['ls'],
            'CHECK_PERMISSIONS'=>'N'
        ];
        $company = CCrmCompany::GetList([],$arFilter,['UF_*'],false)->Fetch();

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
        $company = CCrmCompany::GetListEx([],
            ['UF_CRM_1624979509'=>$_POST['ls'],'CHECK_PERMISSIONS'=>'N'], false, false,
            [
                'UF_CRM_1614705167584',
                'UF_CRM_1613818666735',
                'UF_CRM_1614705839397',
                'UF_CRM_1613911308229',
                'UF_CRM_1618837700008',
                'UF_CRM_GROUP_THEME',
                'UF_CRM_GROUP_THEME',
                'UF_CRM_THEME_OBRASHCHENIYA',
                'COMPANY_ID',
                'ADDRESS'
            ],false);
//echo json_encode(['id'=>$company['ID']]);

        $arResComp = [];
        while($itemCompany = $company->Fetch())
        {
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['id'] = $itemCompany['ID'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['ls'] = $itemCompany['UF_CRM_1613818666735'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['usl'] = $itemCompany['UF_CRM_1614705167584'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['ADDRESS'] = $itemCompany['ADDRESS'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['TYPEGIL'] = $itemCompany['UF_CRM_1614705839397'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['devision'] = $itemCompany['UF_CRM_1613911308229'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['regioncode'] = $itemCompany['UF_CRM_1618837700008'];
            $arResComp[$itemCompany['UF_CRM_1614705167584']]['office'] = $itemCompany['UF_CRM_1613911308229'];

            $param = [
                'filter' => Array
                (
                    'COMPANY_ID' => $itemCompany['ID'],
                    'CHECK_PERMISSIONS' => 'N',
                    'UF_CRM_GROUP_THEME' => $_POST['grup'],
                    'UF_CRM_THEME_OBRASHCHENIYA' => $_POST['theme'],
                    '>=DATE_CREATE' => date('d.m.Y H:i:s', strtotime('-10 days')),
                ),
                'select' =>[],
            ];

            $dopolnenie = dealSuitSearh($param);


            if($_POST['type'] == 'ee_fl'){
                $typeService = 120;
            }elseif($_POST['type'] == 'te_fl'){
                $typeService = 121;
            }

            if(!empty($dopolnenie) ){ //&& $itemCompany['UF_CRM_1614705167584'] == $typeService
                $arResComp[$itemCompany['UF_CRM_1614705167584']]['deal'] = $dopolnenie;
            }
        }
        //  echo "<pre>"; print_r($arResComp); echo "</pre>";


        if(empty($arResComp)){
            if($_POST['tf'] === 'te_fl'){
                echo json_encode(['id'=>'2054459']);
            }
            if($_POST['tf'] === 'ee_fl'){
                echo json_encode(['id'=>'2054454']);
            }
        }else{

            echo json_encode($arResComp);
            //echo json_encode(['id'=>$company['ID']]);
        }
    }
}else{
    echo  '{"120":{"id":"2054454", "usl":"120"},"121":{"id":"2054459", "usl":"121"}}';

}

function dealSuitSearh($param){
    /**
     * $id,$filter, $arSelect
     */

    if(CModule::IncludeModule('crm'))
        $deal = CCrmDeal::GetList(array(), $param['filter'],  $param['select']);

    $dealID = '';
    $comment = '';
    $i=0;
    while ($arDealRes = $deal->Fetch())
    {

        if($arDealRes['STAGE_ID'] !='WON'){
            $i++;
            $dealID = $arDealRes['ID'];
            $comment = $arDealRes['COMMENTS'];
            $name= $arDealRes['TITLE'];
            $idDealSuit = $arDealRes['UF_CRM_1618320132521'];
            $type = $arDealRes['UF_CRM_1615483178917'];
        }
    }

    if($type == 'ЭЭ ФЛ'){
        $type = 120;
    }elseif($type == 'ТЭ ФЛ'){
        $type = 121;
    }

    if($dealID){
        if($idDealSuit){
            $param['deal']['ID'] = $idDealSuit;
        }
        $paramUpdate = [
            'id'        => $dealID,// id result searh deal
            'name'      =>$name,
            'COMMENTS'  => $comment .' <br/> 👉 Дополнение из обращения '.$param['deal']['ID'].' от '.date('d.m.Y H:i:s').'<br/> '.$param['comment'],
            'idsuit'    =>$idDealSuit,
            'usl'       =>$type,
            //'file'=>$param['file'],
            // 'idclosed'=>$param['deal']['ID'],

        ];
        if($i>0){
            return $paramUpdate;
        }
    }
}


