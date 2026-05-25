<?

namespace ChelBit\OracleIntegration;

class Helper {

    public static function getModuleDir() {
        return __DIR__.'/../';
    }

    public static function getModuleId() {
        return GetModuleID(__DIR__);
    }
}