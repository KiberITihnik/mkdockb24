<?php
namespace Local\Tools\DB;

use Bitrix\Main\DB\Connection;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\ORM\Fields\ScalarField;

/**
 * Class PostgreConnection
 *
 * Class for PostreSQL database connections.
 */
class PostgreSqlConnection extends Connection
{
    /**********************************************************
     * SqlHelper
     **********************************************************/

    /**
     * @inheritDoc
     */
    protected function createSqlHelper()
    {
        return new PostgreSqlHelper($this);
    }
    /***********************************************************
     * Connection and disconnection
     ***********************************************************/

    /**
     * Establishes a connection to the database.
     * Includes php_interface/after_connect_d7.php on success.
     * Throws exception on failure.
     *
     * @return void
     * @throws \Bitrix\Main\DB\ConnectionException
     */
    protected function connectInternal()
    {
        if ($this->isConnected)
            return;
        $connectionStr = 'host='.$this->host.' port=5000 dbname='.$this->database.' user='.$this->login.' password='.$this->password;
        if (($this->options & self::PERSISTENT) != 0)
            $connection = pg_connect($connectionStr);
        else
            $connection = pg_connect($connectionStr);

        if (!$connection) {
            // Достаем системную ошибку
            $phpError = error_get_last();
            $systemMsg = $phpError ? $phpError['message'] : 'Unknown error';

            // Формируем "говорящее" сообщение: добавляем ХОСТ и ПОРТ
            $detailedError = sprintf(
                "Connection failed to [%s:%s]. System message: %s",
                $this->host,
                $this->port ?? '5000', // указываем порт из свойств класса
                $systemMsg
            );

            throw new \Bitrix\Main\DB\ConnectionException(
                'Postgresql connect error',
                $detailedError
            );
        }

        $this->isConnected = true;
        $this->resource = $connection;

        $this->afterConnected();
    }

    /**
     * Disconnects from the database.
     * Does nothing if there was no connection established.
     *
     * @return void
     */
    protected function disconnectInternal()
    {
        if (!$this->isConnected)
            return;

        $this->isConnected = false;
        pg_close($this->resource);
    }
    /*********************************************************
     * Query
     *********************************************************/

    /**
     * @inheritDoc
     */
    protected function queryInternal($sql, array $binds = null, \Bitrix\Main\Diag\SqlTrackerQuery $trackerQuery = null)
    {
        $this->connectInternal();

        if ($trackerQuery != null)
            $trackerQuery->startQuery($sql, $binds);
        $result = pg_query($this->resource, $sql);

        if ($trackerQuery != null)
            $trackerQuery->finishQuery();

        $this->lastQueryResult = $result;

        if (!$result)
            throw new SqlQueryException('PostgresSql query error', $this->getErrorMessage(), $sql);

        return $result;
    }

    /**
     * @inheritDoc
     */
    protected function createResult($result, \Bitrix\Main\Diag\SqlTrackerQuery $trackerQuery = null)
    {
        return new PostgreSqlResult($result, $this, $trackerQuery);
    }
    /**
     * @inheritDoc
     */
    public function query($sql)
    {
        $this->connectInternal();
        //var_dump($this->resource);
        return pg_query($this->resource, $sql);
    }

    public function getInsertedId()
    {
        // TODO: Implement getInsertedId() method.
    }

    public function getAffectedRowsCount()
    {
        // TODO: Implement getAffectedRowsCount() method.
    }

    public function isTableExists($tableName)
    {
        // TODO: Implement isTableExists() method.
    }

    public function isIndexExists($tableName, array $columns)
    {
        // TODO: Implement isIndexExists() method.
    }

    public function getIndexName($tableName, array $columns, $strict = false)
    {
        // TODO: Implement getIndexName() method.
    }

    public function getTableFields($tableName)
    {
        // TODO: Implement getTableFields() method.
    }

    public function createTable($tableName, $fields, $primary = array(), $autoincrement = array())
    {
        // TODO: Implement createTable() method.
    }

    public function renameTable($currentName, $newName)
    {
        // TODO: Implement renameTable() method.
    }

    public function dropTable($tableName)
    {
        // TODO: Implement dropTable() method.
    }

    public function startTransaction()
    {
        // TODO: Implement startTransaction() method.
    }

    public function commitTransaction()
    {
        // TODO: Implement commitTransaction() method.
    }

    public function rollbackTransaction()
    {
        // TODO: Implement rollbackTransaction() method.
    }

    public function getType()
    {
        return "postgresql";
    }

    public function getVersion()
    {
        // TODO: Implement getVersion() method.
    }

    public function getErrorMessage()
    {
        // TODO: Implement getErrorMessage() method.
    }
}