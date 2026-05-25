<?php
namespace Local\Tools\DB;

use Bitrix\Main\DB\Connection;
use Bitrix\Main\DB\Result;

class PostgreSqlResult extends Result
{
    /** @var \Bitrix\Main\ORM\Fields\ScalarField[]  */
    private $resultFields = null;
    /**
     * @param resource $result Database-specific query result.
     * @param Connection $dbConnection Connection object.
     * @param \Bitrix\Main\Diag\SqlTrackerQuery $trackerQuery Helps to collect debug information.
     */
    public function __construct($result, Connection $dbConnection = null, \Bitrix\Main\Diag\SqlTrackerQuery $trackerQuery = null)
    {
        parent::__construct($result, $dbConnection, $trackerQuery);
    }

    public function getFields()
    {
        if ($this->resultFields == null)
        {
            $this->resultFields = array();
            if (is_resource($this->resource))
            {
                $numFields = pg_num_fields($this->resource);
                if ($numFields > 0 && $this->connection)
                {
                    $helper = $this->connection->getSqlHelper();
                    for ($i = 1; $i <= $numFields; $i++)
                    {
                        $name = pg_field_name($this->resource, $i);
                        $type = pg_field_type($this->resource, $i);
                        $parameters = array(
                            "size" => pg_field_size($this->resource, $i),
                        );

                        $this->resultFields[$name] = $helper->getFieldByColumnType($name, $type, $parameters);
                    }
                }
            }
        }

        return $this->resultFields;
    }

    /**
    * Returns the number of rows in the result.
    *
    * @return integer
    */
    public function getSelectedRowsCount()
    {
        return pg_num_rows($this->resource);
    }

    /**
     * Returns next result row or false.
     *
     * @return array|false
     */
    protected function fetchRowInternal()
    {
        return pg_fetch_array($this->resource, $row = 0, PGSQL_BOTH);
    }
}