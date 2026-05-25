<?php
namespace Local\ActionFilter;

use Bitrix\Main\Context;
use Bitrix\Main\Error;
use Bitrix\Main\Engine\ActionFilter\Base;

class TokenAuth extends Base
{
    private $secretKey = 'ddrr0b18g6or84rfymosecui5csmzhru0d3yq4y0ad1u58p9ogcn9a15f9ot8oy6';

    public function onBeforeAction(\Bitrix\Main\Event $event)
    {
        $request = Context::getCurrent()->getRequest();
        // Ищем токен в заголовке X-API-KEY
        $token = $request->getHeader('X-API-KEY');

        if ($token !== $this->secretKey) {
            $this->addError(new Error('Invalid or missing API token.', 'access_denied'));
            return new \Bitrix\Main\EventResult(\Bitrix\Main\EventResult::ERROR, null, null, $this);
        }

        return null;
    }
}
