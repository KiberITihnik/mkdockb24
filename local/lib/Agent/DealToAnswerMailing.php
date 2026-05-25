<?php

namespace Lib\Agent;

class DealToAnswerMailing
{
    public static function sendFirst()
    {
        $obAnswer = new \Local\Integrations\DealAutoAnswerTask\DealAutoAnswerFirst();
        $obAnswer->execute();

        return static::class.'::sendFirst();';
    }

    public static function sendSecond()
    {
        $obAnswer = new \Local\Integrations\DealAutoAnswerTask\DealAutoAnswerSecond();
        $obAnswer->execute();

        return static::class.'::sendSecond();';
    }
}