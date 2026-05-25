<?php
namespace Lib\Agent;

use Bitrix\Crm\Service\Container;
use Bitrix\Main\Loader;
use Bitrix\Main\Mail\Event;

class Remark
{
    public static function getRemarkYmsh()
    {
        Loader::includeModule('crm');
        $container = Container::getInstance();
        $typeDataClass = $container->getDynamicTypeDataClass();
        $listDynamicTypes = $typeDataClass::getList([
            'select' => ['ENTITY_TYPE_ID'],
            'filter' => ['NAME' => 'UMSH'],
            'limit' => 1
        ])->fetchObject();

        $factory = $container->getFactory($listDynamicTypes->getEntityTypeId());
        $items = $factory->getItems(
            [
                'select' => ['ID', 'CREATED_BY'],
                'filter' => ['STAGE_ID' => 'DT'.$factory->getEntityTypeId().'_26:6'],
            ]
        );

        foreach ($items as $item) {
            $users = \Bitrix\Main\UserTable::getList([
                'filter' => ['ID' =>$item->getCreatedBy()],
                'select' => ['EMAIL'],
                'limit' => 1
            ])->fetch();
            if($users['EMAIL']){
                Event::send(array(
                    "EVENT_NAME" => "NOTIFY_REMARK",
                    "LID" => 's1',
                    "C_FIELDS" => [
                        "EMAIL_USER" => $users['EMAIL'],
                        "ID" => $item->getID(),
                        'NAME' => $item->getTitle(),
                    ],
                ));
            }
        }
        return static::class.'::getRemarkYmsh();';
    }
}