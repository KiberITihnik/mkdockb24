<?php

namespace Lib\Agent;

use Bitrix\Main\Mail\Internal as MailInternal;
use Lib\Handler;
use Local\Integrations\Tools;

class EventSend
{
    private static $svViber;

    public static function getListEventSend(int $id): string
    {
        $lastId = $id;
        $result = MailInternal\EventTable::getlist([
            'filter' => ['!SUCCESS_EXEC' => 'N', '>ID' => $id, 'EVENT_NAME' => 'ANSWERING_MACHINE']
        ])->fetchAll();

        if($result){
            foreach ($result as $item) {
                $lastId = $item['ID'];
                if($item['SUCCESS_EXEC'] == 'Y'){
                    Handler::addCommentTask($item['C_FIELDS']['TASK_ID'], Handler::statusSuccessComment);
                }/*else{
                    if($item['C_FIELDS']['PHONE']){
                        self::$svViber = new Tools\Messengers\ViberService();
                        $start = self::$svViber->sendOneViberMessage($item['C_FIELDS']['PHONE'], str_replace('#MESSAGE#', $item['C_FIELDS']['MESSAGE'], Handler::messageViber));
                        Handler::checkStatusViber($start['items'][0]['uuid'], $item['C_FIELDS']['TASK_ID'], self::$svViber);
                    }
                }*/
            }
        }

        return self::returnAgentFunction($lastId);
    }

    private static function returnAgentFunction(int $id): string
    {
        return static::class.'::getListEventSend('.$id.');';
    }
}