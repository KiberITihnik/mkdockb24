<?
namespace Bit\UserFieldExtensions;
use \Bitrix\Main\Context;

class EventManager {

    static function onProlog() {
        if(Context::getCurrent()->getRequest()->isAdminSection() === false) {
            \CJSCore::registerExt(
                "bit.userfieldextensions",
                [
                    "js" => "/local/js/bit.userfieldextensions/script.js",
                    "css" => "/local/js/bit.userfieldextensions/style.css",
                    "rel" => ["ui", "ui.entity-selector", "ajax", "popup", "jquery"]
                ]
            );
    
            \CJSCore::init("bit.userfieldextensions");
        }
    }

}
?>