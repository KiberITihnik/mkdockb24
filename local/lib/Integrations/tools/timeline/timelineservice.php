<?php
namespace Local\Integrations\Tools\Timeline;

use Bitrix\Crm;

class TimelineService
{
    public function __construct()
    {

    }

    public function commentToDeal($dealID, $message, $userId)
    {
        $entryID = \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => $message,
                'SETTINGS' => ['HAS_FILES' => 'N'],
                'AUTHOR_ID' => $userId,
                'BINDINGS' => [array('ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealID)]
            )
        );
        return $entryID;
    }
    
}