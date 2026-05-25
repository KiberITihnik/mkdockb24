<?


namespace ChelBit\TaskDocTemplates\Integration\Oracle;

class DogMKD {
    public static function getDataByLS(string $ls) : array {
        if(empty($ls))
            return [];

        if(!\Bitrix\Main\Loader::includeModule('chelbit.oracleintegration'))
            throw new \Exception("chelbit.oracleintegration module is not installed");

        $connection = \Bitrix\Main\Application::getInstance()->getConnectionPool()->getConnection('oracle');

        $line = $connection->query("SELECT t.*, TO_CHAR(t.BIRTHDATE, 'DD.MM.YYYY') as BIRTHDATE FROM DOG_MKD t WHERE t.LS = '$ls' OR t.LS LIKE '%' || '$ls'")->fetch();

        return $line ?: [];
    }
}