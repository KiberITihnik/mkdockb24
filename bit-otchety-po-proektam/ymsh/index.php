<?
use Bitrix\Main\Page\Asset;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Отчеты по проектам");
//$APPLICATION->AddHeadScript("/bit-otchety-po-proektam/script.js"); //
Asset::getInstance()->addJs(SITE_TEMPLATE_PATH . "/bit-otchety-po-proektam/script.js");

require($_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php');

?>

<style>
    
    body{
		overflow-X:hidden;
        margin: 0 auto;
        background-color:floralwhite;
	}
	
    .bit-order-project{
		text-align: center;
		vertical-align: middle;
	}
	
    .bit-order-project th{
		white-space: nowrap;
		padding: 5px 20px;
		border-bottom: solid 5px #eef2f4;
		cursor: pointer;
	}
	/*
	.bit-order-project th:hover .bit-sort{
		opacity: 1;
	}
	*/
	.bit-order-project td{
		padding: 10px;
		border-bottom: solid 2px #eef2f4;
	}
	.bit-order-project tr:hover td{
		background-color: #eef2f4;
	}

	.bit-filter{
		padding:10px;
		font-size:16px;
        
    display: inline-flex;

	}

    .bit-filter label{
		font-size:12px;
	}
    
    .bit-filter select{
		width: 10%;
	}
    .bit-filter input{
	    margin-right: 5px;
    }
    
    .main {
        overflow: auto;
        display: block;
     }
    
    .main_table {
    border-collapse: collapse;
    border: 1px solid;
    /*width: 100%;*/
    
}

.main_table th {
    background: #4e9432;/*#dba314;*/
    color: #333; 
    white-space:nowrap;
    border: 1px solid;
    padding: 10px;
    white-space:nowrap;
}

.main_table tr {
    height: 30px;
    text-decoration: none;
}

.main_table tr:hover {
    background-color: beige;
}


.main_table td {
    border: 1px solid;
    padding-left: 10px;
    padding-right: 10px;
    text-align: left;
}

</style>

<div class="bit-filter">
   <? $alluser = init_form(); ?>   

    <form style="float:left;" method="get" class="menu_form">         <!--display:inline-block;-->

        <label for="" class="menu_form_label">С:
            <input type="date" name="dateC" value="<?echo htmlspecialchars($_REQUEST['dateC']);?>">
        </label> 
        <label for="" class="menu_form_label">По:
            <input type="date" name="datePo" value="<?echo htmlspecialchars($_REQUEST['datePo']);?>">
       </label> 

       <label for="" class="menu_form_label">Ответственный: 
            <select name="nameuser" size="1" id='change_student'>
                <option value=""></option>
               <? foreach($alluser as $ID=>$auser) {
                   ?><option value=<? echo $ID; if(!empty($_REQUEST['nameuser']) && $_REQUEST['nameuser']== $ID) {?> selected=<?echo "selected";}?> > <? echo $auser;?></option><?  
                }?> 
            </select>                                                            
        </label>
        <label for="" class="menu_form_label">Отделение: 
            <select name="otdel" size="1" id='change_otdel'>
                <option value=""></option>
                <option value=<? echo '391'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '391') {?> selected=<?echo "selected";}?> >Златоустовское отделение</option>
                <option value=<? echo '392'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '392') {?> selected=<?echo "selected";}?> >Кыштымское отделение</option>
                <option value=<? echo '393'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '393') {?> selected=<?echo "selected";}?> >Центральное отделение</option>
                <option value=<? echo '394'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '394') {?> selected=<?echo "selected";}?> >Челябинское отделение</option>
                <option value=<? echo '395'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '395') {?> selected=<?echo "selected";}?> >Исполнительный аппарат</option>
                <option value=<? echo '396'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '396') {?> selected=<?echo "selected";}?> >Магнитогорское отделение</option>
                <option value=<? echo '406'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '406') {?> selected=<?echo "selected";}?> >Новые коммунальные решения</option>
                <option value=<? echo '407'; if(!empty($_REQUEST['otdel']) && $_REQUEST['otdel']== '407') {?> selected=<?echo "selected";}?> >ЭСК Новая энергия</option>
                
            </select>                                                            
        </label>
        <label for="" class="menu_form_label">Статус: 
            <select name="status" size="1" id='change_status'>
                <option value=""></option>
                <option value=<? echo '400'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '400') {?> selected=<?echo "selected";}?> >На рассмотрении</option>
                <option value=<? echo '401'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '401') {?> selected=<?echo "selected";}?> >Согласовано</option>
                <option value=<? echo '402'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '402') {?> selected=<?echo "selected";}?> >Не согласовано</option>
                <option value=<? echo '403'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '403') {?> selected=<?echo "selected";}?> >Реализовано</option>
                <option value=<? echo '404'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '404') {?> selected=<?echo "selected";}?> >Уже реализуется</option>
                <option value=<? echo '405'; if(!empty($_REQUEST['status']) && $_REQUEST['status']== '405') {?> selected=<?echo "selected";}?> >Перенаправлено через ЗНИ</option>
            </select>                                                            
        </label>
        <label for="" class="menu_form_label">Резолюция ПК: 
            <select name="resolut" size="1" id='change_resolut'>
                <option value=""></option>
                <option value="369">Согласован</option>
                <option value="370">Не согласован</option>
                <option value="371">Уже реализуется</option>
            </select>                                                            
        </label>
        <input type="submit" name="findKoresp" class="ui-btn1 ui-btn-succes" value="Найти">

    </form>
    <button class="ui-btn1 ui-btn-succes download-excel1" onclick="$('.bit-order-project').tableExport({type:'excel'});">Скачать Excel</button>
</div>
        
<div class="bit-order-project main">
  <? if(isset($_GET['findKoresp'])){ ?>

    <table class="main_table">
        <th>ФИО автора</th>
        <th>Дата получения</th>
        <th>Дата утверждения</th>
        <th>Дата реализации</th>
        <th>Отделение</th>
        <th>Наименование Предложения по УМШ</th>
        <th>Статус</th>
        <th>Исполнитель</th>
        <th>Эксперт 1</th>
        <th>Резолюция</th>
        <th>Комментарий</th>
        <th>Директор 1</th>
        <th>Резолюция</th>
        <th>Комментарий</th>
        <th>Эксперт 2</th>
        <th>Резолюция</th>
        <th>Комментарий</th>
        <th>Директор 2</th>
        <th>Резолюция</th>
        <th>Комментарий</th>
        <th>Резолюция Проектного комитета</th>
        <th>№ протокола ПК</th>
        <th>Фактический исполнитель</th>
        <th>Прямой эффект от внедрения</th>
        <? 

            $resv = getDealYMSh();

        while ($res = $resv->GetNext()) {   
            $resChto = getExpertAndDirectChto($res['UF_CRM_1629968878']);
            $resys = getYS($res['ID']);
       //$res['UF_CRM_1565079473'] = 'test';
       //$upRes = $cDeal->Update($res['ID'], $res, true, true, $arOptions = array('CURRENT_USER' => 1, 'DISABLE_USER_FIELD_CHECK' => true));

        ?> <pre><tr> <?
        ?> <td> <? 
            print_r($res['CREATED_BY_LAST_NAME'].' '.$res['CREATED_BY_NAME'].' '.$res['CREATED_BY_SECOND_NAME']);
        ?></td><td><?
           // print_r('<a href="https://bitrix.company-dis.ru/company/personal/user/22/tasks/task/view/' .$dID['id'].'/">'.$dID['title'].  '</a>'); 
            print_r(date('d-m-Y', strtotime($res['DATE_CREATE'])));
        ?></td><td><?
                print_r($resys['DATA_UTVERZHDENIYA']['VALUE']);
        ?></td><td><?
                print_r($resys['DATA_REALIZATSII']['VALUE']);
        ?></td><td><?
                print_r(getField($res["UF_CRM_1628144100"])); //
        ?></td><td><?
                print_r($res['UF_CRM_1628143208']);
        ?></td><td><?
                print_r(getField($res['UF_CRM_1628158761'])); //getField
        ?></td><td><?
            $arUser = CUser::GetByID($resChto['PROPERTY_197_VALUE'])->Fetch();
            print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);
        ?></td><td><?
            $arUser = CUser::GetByID($resys['EKSPERT_1']['VALUE'])->Fetch();
            print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);    
        ?></td><td><?
            print_r($resys['REZOLYUTSIYA_EKSPERTA_1']['VALUE']); 
        ?></td><td><?
            print_r($resys['KOMMENTARIY_EKSPERTA_1']['VALUE']); 
        ?></td><td><?
            $arUser = CUser::GetByID($resys['DIREKTOR_1']['VALUE'])->Fetch();
            print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);    
        ?></td><td><?
            print_r($resys['REZOLYUTSIYA_DIREKTORA_1']['VALUE']); 
        ?></td><td><?
            print_r($resys['KOMMENTARIY_DIREKTORA_1']['VALUE']); 
        ?></td><td><?
            $arUser = CUser::GetByID($resys['EKSPERT_2']['VALUE'])->Fetch();
            print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);    
        ?></td><td><?
            print_r($resys['REZOLYUTSIYA_EKSPERTA_2']['VALUE']); 
        ?></td><td><?
            print_r($resys['KOMMENTARIY_EKSPERTA_2']['VALUE']);
        ?></td><td><?
            $arUser = CUser::GetByID($resys['DIREKTOR_2']['VALUE'])->Fetch();
            print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);    
        ?></td><td><?
            print_r($resys['REZOLYUTSIYA_DIREKTORA_2']['VALUE']); 
        ?></td><td><?
            print_r($resys['KOMMENTARIY_DIREKTORA_2']['VALUE']); 
        ?></td><td><?
            print_r($resys['REZOLYUTSIYA_PROEKTNOGO_KOMITETA']['VALUE']);      
        ?></td><td><?
                print_r($res['UF_CRM_1628669688']);
        ?></td><td><?
            $arUser = CUser::GetByID($res['UF_CRM_1628669838'])->Fetch();
                print_r($arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME']);
        ?></td><td><?
                print_r($res['UF_CRM_1628669920']);
    ?> </td></tr></pre> 
    <?}?>
    </table>
    
    <?}?>
</div>
        
    
    <?
    
    function init_form() {
        $data = CUser::GetList(($by="LAST_NAME"), ($order="ASC"),
            array('ACTIVE' => 'Y', ) //'WORK_DEPARTMENT'=>'_%', 'PERSONAL_BIRTHDAY' => false, 'LAST_NAME'=>'_%', 'WORK_COMPANY'=>'_%'
        );
        $alUser = array();
         while($arUser = $data->Fetch()) {
             $alUser[$arUser['ID']] = $arUser['LAST_NAME'].' '.$arUser['NAME'].' '.$arUser['SECOND_NAME'] ;
         }
        return($alUser);
    }
    
    function getDealYMSh() {
        if($_REQUEST['dateC'] == '') $dateC = date('d.m.Y 00:00:00',strtotime('01.01.0001 00:00:00'));
        else $dateC = date('d.m.Y 00:00:00',strtotime($_REQUEST['dateC']));
        if($_REQUEST['datePo'] == '') $datePo = date('d.m.Y 23:59:59',strtotime(date('d.m.Y 23:59:59')));
        else $datePo = date('d.m.Y 23:59:59',strtotime($_REQUEST['datePo']));
        $nameuser = $_REQUEST['nameuser'];        
        $status = $_REQUEST['status'];
        $otdel = $_REQUEST['otdel'];
        $obCrmRes = null;
        if(CModule::IncludeModule("crm")) {
            if($nameuser=='') {
                $cDeal = new \CCrmDeal(false);
                $obCrmRes = CCrmDeal::getListEx(
                    array('DATE_CREATE' => 'DESC'),
                    array('CATEGORY_ID' => 2, 'CHECK_PERMISSIONS' => 'N', ">=DATE_CREATE"=>$dateC, "<=DATE_CREATE"=>$datePo, 'UF_CRM_1628144100'=>$otdel, 'UF_CRM_1628158761'=>$status),
                    false, false, array('*', 'UF_*')
                    );
            }else {
                $cDeal = new \CCrmDeal(false);
                $obCrmRes = CCrmDeal::getListEx(
                    array('DATE_CREATE' => 'DESC'),
                    array('CATEGORY_ID' => 2, 'CHECK_PERMISSIONS' => 'N', ">=DATE_CREATE"=>$dateC, "<=DATE_CREATE"=>$datePo, 'CREATED_BY_ID'=>$nameuser, 'UF_CRM_1628144100'=>$otdel, 'UF_CRM_1628158761'=>$status),
                    false, false, array('*', 'UF_*')
                    );
            }
        }
        return($obCrmRes);
        
    }
    
    function getField($idField) {
        
        $rsGender = CUserFieldEnum::GetList(array(), array("ID" => $idField));
        if ($arCat = $rsGender->GetNext())
            return $arCat["VALUE"];
        else return '';
    }
    
 
    
    function getExpertAndDirectChto($idEl) {
        $arSelect = Array("ID", "IBLOCK_ID", "NAME", "DATE_ACTIVE_FROM", 'PROPERTY_197', 'PROPERTY_198');
        $arFilter = Array("IBLOCK_ID"=>'66',  "ID"=>$idEl,);  
        $res = CIBlockElement::GetList(Array("ID"=>"ASC",), $arFilter, $arSelect);

        if($resv = $res->GetNext())
        return $resv;
    }
    
    function getYS($idEl) {
        
        $arFilter = Array("IBLOCK_ID"=>'63',  "NAME"=>$idEl);  
        $res = CIBlockElement::GetList(Array("ID"=>"ASC"), $arFilter);

        if($resel = $res->GetNextElement()) $resv = $resel->GetProperties();
        return $resv;
    }
      
   
    function ZaprocQueryData($queryUrl, $queryData) {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_SSL_VERIFYHOST => FALSE,
                CURLOPT_POST => 1,
                CURLOPT_HEADER => 0,
                CURLOPT_RETURNTRANSFER => 1,
                CURLOPT_URL => $queryUrl,
                CURLOPT_POSTFIELDS => $queryData,
            ));
            if(!$result = curl_exec($curl))
                {
                    $result = curl_error($curl);
                    console.error($result); // вывод ошибки
                }
                curl_close($curl);

                return(json_decode($result, true));
        }
    

    
    ?>
    
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>


