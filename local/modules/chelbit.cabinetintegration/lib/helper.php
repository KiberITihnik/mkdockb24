<?

namespace ChelBit\CabinetIntegration;

class Helper {

    public static function getModuleDir() {
        return __DIR__.'/../';
    }

    public static function getModuleId() {
        return GetModuleID(__DIR__);
    }

    public static function getLogDir() {
        return $_SERVER["DOCUMENT_ROOT"].Dictionary::LOG_FOLDER;
    }
}