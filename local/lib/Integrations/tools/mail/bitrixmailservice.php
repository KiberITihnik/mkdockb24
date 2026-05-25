<?php
namespace Local\Integrations\Tools\Mail;

use Bitrix\Main;

class BitrixMailService
{
    const MAIL_SEND_KEY_SUCCESS = 'Y';

    public function __construct()
    {

    }

    public static function getMailTemplateIdByName($name = '')
    {
        if ($name === '') return false;
        $id = \CEventMessage::GetList($by = 'id', $order = 'desc', $filter = ['TYPE_ID' => $name])->Fetch()['ID'];

        if (!$id) return false;
        return $id;
    }

    public static function sendMailMessageByTemplateName($template = '', $theme = '', $email = '')
    {
        if ($template === '' || $theme === '' || $email === '') return false;

        $res = \Bitrix\Main\Mail\Event::sendImmediate(array(
            'EVENT_NAME' => $template,
            'LID' => 's1',
            'C_FIELDS' => [
                'THEME' => $theme,
                'EMAIL_TO' => $email,
            ],
        ));
        if ($res !== self::MAIL_SEND_KEY_SUCCESS) return false;

        return true;
    }

}

