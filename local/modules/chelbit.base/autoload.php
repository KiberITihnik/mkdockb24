<?
$moduleName = 'chelbit.base';
$moduleHolder = basename(dirname(__FILE__, 3)); // should return 'local' or 'bitrix'

$documentRoot = $documentRoot = rtrim($_SERVER["DOCUMENT_ROOT"], "/\\");
//register a PSR-4 base folder for the module
if (str_contains($moduleName, "."))
{
    //partner's module
    $baseName = str_replace(".", "\\", ucwords($moduleName, "."));
}

\Bitrix\Main\Loader::registerNamespace($baseName, $documentRoot . "/" . $moduleHolder . "/modules/" . $moduleName . "/lib");


