<?php
namespace Local\Integrations\Tools\Messengers;

use Local\Integrations\Tools\Messengers\Viber\Redsms;

class ViberService
{
    private static $apiLogin = 'uralsbyt';
    private static $apiKey = 'tLNzjWeJDfLkvfxmRoHiYjIb';
    private static $viberSenderName = 'ЕРЦ УРАЛЭНЕРГОСБЫТ';

    protected $svRedsms;

    public function __construct()
    {
        $this->svRedsms = new Redsms\RedsmsApiSimple(self::$apiLogin, self::$apiKey);
    }

    public function sendOneViberMessage($to, $text)
    {
        $from = self::$viberSenderName;

        try {
            $result = $this->svRedsms->sendViber($to, $text, $from, '', '', '');
        } catch (\Exception $err) {
            $result = false;
        }

        return $result;
    }

    public function getMessageInfoByUuid($uuid)
    {
        return $this->svRedsms->messageInfo($uuid);
    }

}

