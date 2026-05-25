<?
use Bitrix\Main\Page\Asset;
use Bitrix\Tasks\Internals\TaskTable;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetTitle("Отчеты по проектам");
//$APPLICATION->AddHeadScript("/bit-otchety-po-proektam/script.js");
Asset::getInstance()->addJs("/bit-otchety-po-proektam/script.js");
?>

<?
if(CModule::IncludeModule("socialnetwork")&&CModule::IncludeModule("iblock")&&CModule::IncludeModule("tasks")){
	$resListGroups = CSocNetGroup::GetList(array(),array(
		"PROJECT" => "Y"
	));
	$arrGroups = array();
	while($arrListGroups = $resListGroups->GetNext()){
		$arrGroup = CSocNetGroup::GetByID($arrListGroups["ID"]);
		$arrGroup["DATE_CREATE"] = date("d.m.Y",strtotime($arrGroup["DATE_CREATE"]));
		$arrGroup["PROJECT_DATE_START"] = (!empty($arrGroup["PROJECT_DATE_START"]))?date("d.m.Y",strtotime($arrGroup["PROJECT_DATE_START"])):"";
		$arrGroup["PROJECT_DATE_FINISH"] = (!empty($arrGroup["PROJECT_DATE_FINISH"]))?date("d.m.Y",strtotime($arrGroup["PROJECT_DATE_FINISH"])):"";
		$iblock = CIBlock::GetList(array(),array("CODE"=>"progect_status"))->Fetch();
		$elemIblock = CIBlockElement::GetList(array(),array("IBLOCK_CODE"=>"progect_status","PROPERTY_185_VALUE" => $arrGroup["ID"]))->Fetch();
		if(!empty($elemIblock)){
			$valueElemIblock = CIBlockElement::GetProperty($iblock["ID"],$elemIblock["ID"],array(),array("CODE"=>"PROGECT_STATUS"))->Fetch();
			$arrGroup["STATUS"] = $valueElemIblock["VALUE_ENUM"];
			$arrGroup["STATUS_CODE"] = $valueElemIblock["VALUE_XML_ID"];
			$arrGroup["NAME"] = str_replace("- ".$arrGroup["STATUS"],"",$arrGroup["NAME"]);
			$valueElemIblock = CIBlockElement::GetProperty($iblock["ID"],$elemIblock["ID"],array(),array("CODE"=>"DATE_OF_CLOSED"))->Fetch();
			$arrGroup["DATE_OF_CLOSED"] = $valueElemIblock["VALUE"];
		}
		if($_GET["bit_filter_status_project"]&&$_GET["bit_filter_status_project"]!=$arrGroup["STATUS_CODE"]){
			continue;
		}
		$resTasks = CTasks::GetList(array(),array("GROUP_ID"=>$arrGroup["ID"]));
		$arrTasks = array();
		$arrKeyTasks = array();
		$arrDeadlinedTasks = array();
		$arrDeadlinedKeyTasks = array();
		$arrComplitedTasks = array();
		$arrComplitedKeyTasks = array();
		while($arrItem = $resTasks->GetNext()){
			if (!Bitrix\Main\Loader::includeModule('tasks') && $_REQUEST['taskID']) die();
			$task = TaskTable::getById($arrItem["ID"])->Fetch();
			if($task["UF_AUTO_273971825114"]){
				array_push($arrKeyTasks,$arrItem);
				if($arrItem["STATUS"]==-1){
					array_push($arrDeadlinedKeyTasks,$arrItem);
				}
				if($arrItem["STATUS"]==5){
					array_push($arrComplitedKeyTasks,$arrItem);
				}
			}
			array_push($arrTasks,$arrItem);
			if($arrItem["STATUS"]==-1){
				array_push($arrDeadlinedTasks,$arrItem);
			}
			if($arrItem["STATUS"]==5){
				array_push($arrComplitedTasks,$arrItem);
			}
		}
		$arrGroup["ALL_TASKS"] = count($arrTasks);
		$arrGroup["DEADLINED_TASKS"] = count($arrDeadlinedTasks);
		$arrGroup["ALL_KEY_TASKS"] = count($arrKeyTasks);
		$arrGroup["DEADLINED_KEY_TASKS"] = count($arrDeadlinedKeyTasks);
		if(count($arrTasks)!=0){
			$successfulProcent = round(count($arrComplitedTasks)/count($arrTasks)*100);
		}else{
			$successfulProcent = 0;
		}
		if(count($arrKeyTasks)!=0){
			$successfulProcentKey = round(count($arrComplitedKeyTasks)/count($arrKeyTasks)*100);
		}else{
			$successfulProcentKey = 0;
		}
		$arrGroup["SUCCESSFUL_PROCENT"] = $successfulProcent."%";
		$arrGroup["SUCCESSFUL_PROCENT_KEY"] = $successfulProcentKey."%";
		$owner = CUser::GetByID($arrGroup["OWNER_ID"])->Fetch();
		$arrGroup["OWNER"] = $owner["LAST_NAME"]." ".$owner["NAME"];
		if($_GET["bit_filter_status_project"]){
			//echo $_GET["bit_filter_status_project"]." == ".$arrGroup["VALUE_XML_ID"]."<br>";
			if($_GET["bit_filter_status_project"] == $arrGroup["STATUS_CODE"]){
				array_push($arrGroups,$arrGroup);
			}
		}else{
			array_push($arrGroups,$arrGroup);
		}
	}
	//echo "<pre>";
    //print_r($valueElemIblock);
    //echo "</pre>";

}

?>



<style>
	body{
		overflow-X:hidden;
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
	.bit-sort{
		display: inline-block;
		margin-left: 5px;
		color: rgba(10,10,10,0.5);
		position: absolute;
	}
	.bit-sort-asc{
		transform: rotate(-90deg);
	}
	.sort_desc{
		transform: rotate(90deg);
	}
	.bit-sort-desc{
		opacity: 0;
	}
	.bit-filter{
		padding:10px;
		font-size:20px;
	}
	.bit-filter label{
		font-size:16px;
	}
	.bit-button{

	}
	.bit-button__red{
		background-color: red;
		border: none;
		color: white;
	}
	.bit-button__red:hover{
		background-color: #fa5252;
		color:white;
	}
</style>
	<div class="bit-filter">
		<span> Фильтр:</span>
		<form style="display:inline-block;" method="get">
			<label>Статус проекта
			<select style="border-radius:2px; height:39px;font: var(--ui-btn-font-size)/calc(var(--ui-btn-height) - 2px) 'OpenSans-Bold', 'Helvetica Neue', Helvetica, Arial, sans-serif;" name="bit_filter_status_project">
				<option value="">Не выбрано</option>
				<option <?=($_GET["bit_filter_status_project"] == "ANALYSYS")?"selected":"";?> value="ANALYSYS">Анализ альтернатив</option>
				<option <?=($_GET["bit_filter_status_project"] == "DESIGN")?"selected":"";?> value="DESIGN">Детальное проектирование</option>
				<option <?=($_GET["bit_filter_status_project"] == "REALIZATION")?"selected":"";?> value="REALIZATION">Реализация</option>
				<option <?=($_GET["bit_filter_status_project"] == "VERIFICATION")?"selected":"";?> value="VERIFICATION">Верификация итогов</option>
				<option <?=($_GET["bit_filter_status_project"] == "SUCCESSFUL")?"selected":"";?> value="SUCCESSFUL">Завершен успешно</option>
				<option <?=($_GET["bit_filter_status_project"] == "FAILED")?"selected":"";?> value="FAILED">Завершен не успешно</option>
				<option <?=($_GET["bit_filter_status_project"] == "CLOSED")?"selected":"";?> value="CLOSED">Закрыт</option>
			</select>
			</label>
			<input class="ui-btn ui-btn-success" type="submit" value="Применить" />
		</form>
		<form style="display:inline-block;" method="get">
			<input name="BIT_RESET_FILTER" value="YES" type="text" style="display:none;"/>
			<input class="ui-btn ui-btn-success bit-button__red" type="submit" value="Сбросить" />
		</form>
		<button class="ui-btn ui-btn-success download-excel" onclick="$('.bit-order-project').tableExport({type:'excel'});">Скачать Excel</button>
	</div>
	<table class="bit-order-project">
		<tr>
			<th>ID<span class="bit-sort bit-sort-asc bit-sort-desc"></span></th>
			<th>Название<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Статус<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Руководитель<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Дата <br>создания<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Дата <br>начала<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Дата <br>окончания<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Дата <br>закрытия<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Всего задач<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th>Количество<br> просроченых<br> ключевых задач<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th style="white-space: nowrap;">% завершенности<br>по всем задачам<span class="bit-sort sort_desc bit-sort-desc"></span></th>
			<th style="white-space: nowrap;">% завершенности<br>по ключевым задачам<span class="bit-sort sort_desc bit-sort-desc"></span></th>
		</tr>
		<?
		foreach($arrGroups as $project){
			echo "<tr>";
			echo "<td>".$project["ID"]."</td>";
			echo "<td style='text-align:left;'>";
			if(CSocNetGroup::CanUserReadGroup($USER->GetID(),$project["ID"])){
				//Может просматривать группу
				echo "<a href='/workgroups/group/".$project["ID"]."/general/'>".$project["NAME"]."</a>";
			}else{
				echo $project["NAME"];
			}
			echo "</td>";
			echo "<td>".$project["STATUS"]."</td>";
			echo "<td>".$project["OWNER"]."</td>";
			echo "<td>".$project["DATE_CREATE"]."</td>";
			echo "<td>".$project["PROJECT_DATE_START"]."</td>";
			echo "<td>".$project["PROJECT_DATE_FINISH"]."</td>";
			echo "<td>".$project["DATE_OF_CLOSED"]."</td>";
			echo "<td>".$project["ALL_TASKS"]."</td>";
			echo "<td>".$project["DEADLINED_KEY_TASKS"]."</td>";
			echo "<td>".$project["SUCCESSFUL_PROCENT"]."</td>";
			echo "<td>".$project["SUCCESSFUL_PROCENT_KEY"]."</td>";
			echo "</tr>";
		}
		?>
	</table>


<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>