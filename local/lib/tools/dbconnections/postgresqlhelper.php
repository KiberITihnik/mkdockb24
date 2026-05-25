<?php
namespace Local\Tools\DB;

use Bitrix\Main;
use Bitrix\Main\DB\SqlHelper;
use Bitrix\Main\Type;
use Bitrix\Main\ORM;
use Bitrix\Main\ORM\Fields\ScalarField;

class PostgreSqlHelper extends SqlHelper
{
    /**
     * Returns an identificator escaping left character.
     *
     * @return string
     */
    public function getLeftQuote()
    {
        return '"';
    }

    /**
     * Returns an identificator escaping right character.
     *
     * @return string
     */
    public function getRightQuote()
    {
        return '"';
    }

    /**
     * Escapes special characters in a string for use in an SQL statement.
     *
     * @param string $value Value to be escaped.
     * @param integer $maxLength Limits string length if set.
     *
     * @return string
     */
    function forSql($value, $maxLength = 0)
    {
        if ($maxLength > 0)
        {
            $value = mb_substr($value, 0, $maxLength);
        }
        $value = str_replace("'", "''", $value);
        $value = str_replace("\x00", "", $value);
        return $value;
    }
    /**
     * Returns callback to be called for a field value on fetch.
     * Used for soft conversion. For strict results @see ORM\Query\Result::setStrictValueConverters()
     *
     * @param ScalarField $field Type "source".
     *
     * @return false|callback
     */
    public function getConverter($field)
    { var_dump($field);
        if ($field instanceof ORM\Fields\DatetimeField)
        {
            return array($this, "convertFromDbDateTime");
        }
        elseif ($field instanceof ORM\Fields\TextField)
        {
            return array($this, "convertFromDbText");
        }
        elseif ($field instanceof ORM\Fields\StringField)
        {
            return array($this, "convertFromDbString");
        }
        else
        { var_dump(123);
            return parent::getConverter($field);
        }
    }


    public function getAliasLength()
    {
        // TODO: Implement getAliasLength() method.
    }

    public function getQueryDelimiter()
    {
        // TODO: Implement getQueryDelimiter() method.
    }

    public function getCurrentDateTimeFunction()
    {
        // TODO: Implement getCurrentDateTimeFunction() method.
    }

    public function getCurrentDateFunction()
    {
        // TODO: Implement getCurrentDateFunction() method.
    }

    public function addSecondsToDateTime($seconds, $from = null)
    {
        // TODO: Implement addSecondsToDateTime() method.
    }

    public function getDatetimeToDateFunction($value)
    {
        // TODO: Implement getDatetimeToDateFunction() method.
    }

    public function formatDate($format, $field = null)
    {
        // TODO: Implement formatDate() method.
    }

    public function getConcatFunction()
    {
        // TODO: Implement getConcatFunction() method.
    }

    public function getIsNullFunction($expression, $result)
    {
        // TODO: Implement getIsNullFunction() method.
    }

    public function getLengthFunction($field)
    {
        // TODO: Implement getLengthFunction() method.
    }

    public function getCharToDateFunction($value)
    {
        // TODO: Implement getCharToDateFunction() method.
    }

    public function getDateToCharFunction($fieldName)
    {
        // TODO: Implement getDateToCharFunction() method.
    }

    public function castToChar($fieldName)
    {
        // TODO: Implement castToChar() method.
    }

    public function softCastTextToChar($fieldName)
    {
        // TODO: Implement softCastTextToChar() method.
    }

    public function getTopSql($sql, $limit, $offset = 0)
    {
        // TODO: Implement getTopSql() method.
    }

    public function prepareMerge($tableName, array $primaryFields, array $insertFields, array $updateFields)
    {
        // TODO: Implement prepareMerge() method.
    }

    public function getColumnTypeByField(ORM\Fields\ScalarField $field)
    {
        // TODO: Implement getColumnTypeByField() method.
    }

    public function getFieldByColumnType($name, $type, array $parameters = null)
    {
        // TODO: Implement getFieldByColumnType() method.
    }
}