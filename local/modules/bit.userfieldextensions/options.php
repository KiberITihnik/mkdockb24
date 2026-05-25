<?php
use \Bitrix\Main\Localization\Loc;
use \Bitrix\Main\HttpApplication;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Config\Option;
use \Bitrix\Iblock\IblockTable;

$request = HttpApplication::getInstance()->getContext()->getRequest();
$backUrl = $request->get('back_url_settings');
$module_id = htmlspecialcharsbx($request["mid"] != "" ? $request["mid"] : $request["id"]);

Loader::includeModule($module_id);
Loader::includeModule('iblock');
Loc::loadMessages(__FILE__);

$arAllOptions =
	array(
		array("USERFIELD_FILE_NAMES_IBLOCK_ID", "USERFIELD_FILE_NAMES_IBLOCK_ID", "", array("integer", 100)),
    );

$arLists = IblockTable::getList(['filter' => [
    'IBLOCK_TYPE_ID' => 'lists',
]]) -> fetchAll();

foreach($arLists as $key => $list) {
    $arLists[$list["ID"]] = $list["NAME"];
    unset($arLists[$key]);
}

$postRight = $APPLICATION->GetGroupRight($module_id);
$aTabs = [
    [
        'DIV' => 'edit',
        'TAB' => Loc::getMessage('OPTIONS_TAB_NAME'),
        'TITLE' => Loc::getMessage('OPTIONS_TAB_NAME'),
        'OPTIONS' => [
            [
                "USERFIELD_FILE_NAMES_IBLOCK_ID",
                Loc::getMessage("OPTIONS_OPTION_USERFIELD_FILE_NAMES_IBLOCK_ID"),
                null,
                [
					"selectbox",
					$arLists
				],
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
         __AdmSettingsDrawList($module_id, $aTab["OPTIONS"]);
      }
   }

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
