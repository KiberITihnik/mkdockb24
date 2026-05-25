<?
namespace Bit\FileDownloads;
use \Bitrix\Main\Context;

class EventManager {

    static function onProlog() {
        if(Context::getCurrent()->getRequest()->isAdminSection() === false) {
            \CJSCore::registerExt(
                "bit.filedownloads",
                [
                    "js" => "/local/js/bit.filedownloads/script.js",
                    "css" => "/local/js/bit.filedownloads/style.css",
                    "rel" => ["ui", "ui.entity-selector", "ajax", "popup", "jquery"]
                ]
            );
    
            \CJSCore::init("bit.filedownloads");
        }
    }

    public static function cleanZipDir() {
        $dirPath = $_SERVER["DOCUMENT_ROOT"] . '/upload/zip/';
        if(is_dir($dirPath)) {
            if($dir = opendir($dirPath)) {
                while ($file = readDir($dir)) {
                    if(in_array($file, ['.', '..']))
                        continue;
                    unlink($_SERVER["DOCUMENT_ROOT"] . '/upload/zip/'.$file);
                }
            }
        }
        return '\Bit\FileDownloads\EventManager::cleanZipDir();';
    }

}
?>