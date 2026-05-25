<?

namespace ChelBit\OracleIntegration;

use Bitrix\Main\DB\ConnectionException;
use Bitrix\Main\DB\OracleConnection;

class Connection extends OracleConnection
{
    /**
     * Establishes a connection to the database.
     * Includes php_interface/after_connect_d7.php on success.
     * Throws exception on failure.
     *
     * @return void
     * @throws ConnectionException
     */
    protected function connectInternal()
    {
        if ($this->isConnected)
            return;

        if (($this->options & self::PERSISTENT) != 0)
            $connection = oci_pconnect($this->login, $this->password, $this->database, $this->options["charset"] ?: 'AL32UTF8');
        else
            $connection = oci_new_connect($this->login, $this->password, $this->database, $this->options["charset"] ?: 'AL32UTF8');

        if (!$connection)
            throw new ConnectionException('Oracle connect error', $this->getErrorMessage());

        $this->isConnected = true;
        $this->resource = $connection;

        $this->afterConnected();
    }
}
//{
//    private bool $connected = false;
//    private $connection;
//    private array $connectionErrors;
//
//
//    public function __construct(
//        public string $login,
//        public string $password,
//        public string $url
//    )
//    {
//
//    }
//
//    public function connect()
//    {
//        $this->connectionErrors = [];
//
//        $this->connected = ($this->connection = oci_pconnect($this->login, $this->password, $this->url, 'AL32UTF8')) !== false;
//        if(!$this->connection)
//            $this->connectionErrors = oci_error() ?: [];
//
//        return $this->connection ?: false;
//    }
//
//    public function isConnected(): bool {
//        return $this->connected;
//    }
//
//    /**
//     * @return mixed
//     */
//    public function getConnectionErrors()
//    {
//        return $this->connectionErrors;
//    }
//}