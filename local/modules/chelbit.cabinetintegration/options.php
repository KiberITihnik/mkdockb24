<?php
use Bitrix\Main\Localization\Loc;
use    Bitrix\Main\HttpApplication;
use Bitrix\Main\Loader;
use Bitrix\Main\Config\Option;
use \Bitrix\Im\Integration\Intranet\Department;

Loc::loadMessages(__FILE__);

$request = HttpApplication::getInstance()->getContext()->getRequest();
$backUrl = $request->get('back_url_settings');
$module_id = htmlspecialcharsbx($request["mid"] != "" ? $request["mid"] : $request["id"]);

Loader::includeModule($module_id);
Loader::includeModule('im');
Loader::includeModule('iblock');
Loader::includeModule('highloadblock');

$arAllOptions =
	array(
        array("CABINET_API_URL", "CABINET_API_URL", "", array("text",)),
        array("CABINET_API_LOGIN", "CABINET_API_LOGIN", "", array("text",)),
        array("CABINET_API_PASSWORD", "CABINET_API_PASSWORD", "", array("text",)),
        array("CABINET_INPUT_LOGIN", "CABINET_INPUT_LOGIN", "", array("text",)),
        array("CABINET_INPUT_PASSWORD", "CABINET_INPUT_PASSWORD", "", array("text",)),
    );

$arIblocksDBResult = \CIBlock::GetList([],[
	'TYPE' => 'lk',
]);
$arIblocks = [];

while($iblock = $arIblocksDBResult -> Fetch()) {

	$arIblocks[$iblock["ID"]] = $iblock["NAME"];
}

$arHLblocksDBResult = \Bitrix\Highloadblock\HighloadBlockTable::getList([
]);
$arHLblocks = [];

while($hlblock = $arHLblocksDBResult -> fetch()) {

	$arHLblocks[$hlblock["ID"]] = $hlblock["NAME"];
}




$postRight = $APPLICATION->GetGroupRight($module_id);
$aTabs = [
    [
        'DIV' => 'edit',
        'TAB' => Loc::getMessage('OPTIONS_TAB_NAME'),
        'TITLE' => Loc::getMessage('OPTIONS_TAB_NAME'),
        'OPTIONS' => [
            [
                "CABINET_API_URL",
                Loc::getMessage("OPTIONS_OPTION_CABINET_API_URL"),
                "",
                array("text")
            ],
            [
                "CABINET_API_LOGIN",
                Loc::getMessage("OPTIONS_OPTION_CABINET_API_LOGIN"),
                "",
                array("text")
            ],
            [
                "CABINET_API_PASSWORD",
                Loc::getMessage("OPTIONS_OPTION_CABINET_API_PASSWORD"),
                "",
                array("text")
            ],
            [
                "CABINET_INPUT_LOGIN",
                Loc::getMessage("OPTIONS_OPTION_CABINET_INPUT_LOGIN"),
                "",
                array("text")
            ],
            [
                "CABINET_INPUT_PASSWORD",
                Loc::getMessage("OPTIONS_OPTION_CABINET_INPUT_PASSWORD"),
                "",
                array("text")
            ],
        ]
    ],
];


$Update = $Update ?? '';
$Apply = $Apply ?? '';

$tabControl = new CAdminTabControl(
    "tabControl",
    $aTabs
);

// сохранение настроек
if($request->isPost() 
&& check_bitrix_sessid()
&& $Update . $Apply <> '')
{
	if(strlen($RestoreDefaults)>0)
	{
		COption::RemoveOption($module_id);
	}
	else
	{
		foreach ($aTabs as $aTab)
		{
			__AdmSettingsSaveOptions($module_id, $aTab['OPTIONS']);
		}
	}

	ob_start();
	$Update = $Update.$Apply;	
	ob_end_clean();

	if(strlen($_REQUEST["back_url_settings"]) > 0)
	{
		if((strlen($Apply) > 0) || (strlen($RestoreDefaults) > 0))
			LocalRedirect($APPLICATION->GetCurPage()."?mid=".urlencode($module_id)."&lang=".urlencode(LANGUAGE_ID)."&back_url_settings=".urlencode($_REQUEST["back_url_settings"])."&".$tabControl->ActiveTabParam());
		else
			LocalRedirect($_REQUEST["back_url_settings"]);
	}
	else
	{
		LocalRedirect($APPLICATION->GetCurPage()."?mid=".urlencode($module_id)."&lang=".urlencode(LANGUAGE_ID)."&".$tabControl->ActiveTabParam());
	}
}


?>

<form action="<? echo($APPLICATION->GetCurPage()); ?>?mid=<? echo($module_id); ?>&lang=<? echo(LANG); ?>" method="post">
    
  <?
   $tabControl->Begin();
   foreach($aTabs as $aTab){

       if($aTab["OPTIONS"]){

         $tabControl->BeginNextTab();
		 


		/*
		<tr>
		<td valign="top" width="50%"><?php echo Loc::getMessage("OPTIONS_OPTION_PROPERTIES_TO_COMBINE")?></td>
		<td valign="top" width="50%">
		<select name="PROPERTIES_TO_COMBINE" multiple size="5">
		<?foreach($properties as $prop):?>
			<option value="<?=$prop['CODE']?>" <?=(array_search($prop['CODE'], array_values($propertiesSelected)) ? ' selected':'')?>><?= '['.mb_strtolower($prop['CODE']).'] '.$prop['NAME']?></option>
			<?endforeach;?>
			</select>
			</td>
			</tr>
			*/
         __AdmSettingsDrawList($module_id, $aTab["OPTIONS"]);
      }
   }

   	$tabControl->BeginNextTab();

    $tabControl->Buttons();
	?>
	<input <?php if ($postRight < 'W') echo 'disabled="disabled"' ?> type="submit" name="Update" value="<?= Loc::getMessage('MAIN_SAVE')?>" title="<?= Loc::getMessage('MAIN_OPT_SAVE_TITLE')?>" />
	<input <?php if ($postRight < 'W') echo 'disabled="disabled"' ?> type="submit" name="Apply" value="<?= Loc::getMessage('MAIN_OPT_APPLY')?>" title="<?= Loc::getMessage('MAIN_OPT_APPLY_TITLE')?>" />
	<?php if ($backUrl <> ''):?>
		<input <?php if ($postRight < 'W') echo 'disabled="disabled"' ?> type="button" name="Cancel" value="<?= Loc::getMessage('MAIN_OPT_CANCEL')?>" title="<?= Loc::getMessage('MAIN_OPT_CANCEL_TITLE')?>" onclick="window.location='<?= \htmlspecialcharsbx(CUtil::addslashes($backUrl))?>'" />
		<input type="hidden" name="back_url_settings" value="<?=\htmlspecialcharsbx($backUrl)?>" />
	<?php endif?>
	<?=bitrix_sessid_post()?>
	<?php $tabControl->End()?>
</form>

