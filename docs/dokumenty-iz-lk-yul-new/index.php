<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/intranet/public/docs/shared/index.php");
$APPLICATION->SetTitle("Документы из ЛК ЮЛ new");
$APPLICATION->AddChainItem($APPLICATION->GetTitle(), "/docs/dokumenty-iz-lk-yul-new/");
?><?$APPLICATION->IncludeComponent(
	"bitrix:disk.common",
	".default",
	Array(
		"SEF_FOLDER" => "/docs/dokumenty-iz-lk-yul-new/",
		"SEF_MODE" => "Y",
		"STORAGE_ID" => "5871"
	)
);?><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>