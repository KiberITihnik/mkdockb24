<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/intranet/public/docs/shared/index.php");
$APPLICATION->SetTitle("ivr");
$APPLICATION->AddChainItem($APPLICATION->GetTitle(), "/docs/ivr/");
?><?$APPLICATION->IncludeComponent(
	"bitrix:disk.common",
	".default",
	Array(
		"SEF_FOLDER" => "/docs/ivr/",
		"SEF_MODE" => "Y",
		"STORAGE_ID" => "5835"
	)
);?><?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>