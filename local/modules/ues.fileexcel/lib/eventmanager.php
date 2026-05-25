<?php
namespace Ues\FileExcel;
use \Bitrix\Main\Context;

class EventManager {

    static function onProlog() {
        if(Context::getCurrent()->getRequest()->isAdminSection() === false) {
            \CJSCore::registerExt(
                "ues.fileexcel",
                [
                    "js" => "/local/js/ues.fileexcel/script.js",
                    "css" => "/local/js/ues.fileexcel/style.css",
                    "rel" => ["ui", "ui.entity-selector", "ajax", "popup", "jquery"]
                ]
            );

            \CJSCore::init("ues.fileexcel");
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

        return '\Ues\FileExcel\EventManager::cleanZipDir();';
    }

}
?>
