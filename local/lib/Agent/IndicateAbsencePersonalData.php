<?php
namespace Lib\Agent;

class IndicateAbsencePersonalData
{
    /**
     * @return string
     */
    public static function run(): string
    {
        $ob = new \Lib\Handlers\Company\IndicationAbsencePersonalData();
        $ob->execute();

        return static::class . '::run();';
    }

}