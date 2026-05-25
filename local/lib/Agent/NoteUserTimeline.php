<?php

namespace Lib\Agent;

use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\DateTime;
use Bitrix\Crm\Service\Container;
use Lib\Handler;

class NoteUserTimeline
{
    public static Container $container;
    public static array $listDynamicTypes;
    private static string $position = 'Эксперт по организационному развитию';
    private static array $stageComment = ['PREPAYMENT_INVOICE', 'EXECUTING', 'FINAL_INVOICE', '1', '3'];
    /**
     * @throws LoaderException
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public static function getUserNoteTimelineYmsh(): string
    {
        Loader::includeModule("iblock");
        $elements = \Bitrix\Iblock\Elements\ElementTimelineTable::getList([
            'select'    => ['ID', 'NAME', 'ID_DEAL_' => 'ID_DEAL', 'COMMENT_' => 'COMMENT', 'POST_' => 'POST'],
            'filter'    => ['POST_VALUE' => 'N', '<=DATE_CREATE' =>(new DateTime())->add('-1 hour')]
        ])->fetchAll();
        if($elements){
            $idSmartAndDeal = self::sortIdDealAndSmart(array_column($elements, 'ID_DEAL_VALUE'));

            if($idSmartAndDeal['DEAL'] || $idSmartAndDeal['SMART']){
                $idUser = [];
                Loader::includeModule('crm');
                self::$container = Container::getInstance();
                if($idSmartAndDeal['DEAL'])
                    $idUser = self::getDealFioInitiator($idSmartAndDeal['DEAL']);

                if($idSmartAndDeal['SMART'])
                    $idUser += self::getSmartFioInitiator($idSmartAndDeal['SMART']);


                $userMail = self::getUserPosition($idUser);
                Loader::includeModule('im');
                $obParser = new \CTextParser;
                foreach ($elements as $element) {
                    $smartType = false;
                    $element['COMMENT_VALUE'] = $obParser->convert4mail($element['COMMENT_VALUE']);

                    if(!is_numeric($element['ID_DEAL_VALUE'])){
                        $smartType = true;
                        $element['ID_DEAL_VALUE'] = preg_replace("/^T\d+_/", "", $element['ID_DEAL_VALUE']);
                    }
                    $urlDetail = $smartType ? '/crm/type/'.self::$listDynamicTypes['ENTITY_TYPE_ID'].'/details/'.$element['ID_DEAL_VALUE'].'/' : "/crm/deal/details/{$element['ID_DEAL_VALUE']}/";
                    Event::send(array(
                        "EVENT_NAME" => "NOTIFY_TIMELINE",
                        "LID" => 's1',
                        "C_FIELDS" => [
                            "EMAIL_USER" => implode(',', $userMail['USER']),
                            "ID" => $element['ID_DEAL_VALUE'],
                            'COMMENT' => $element['COMMENT_VALUE'],
                            'URL' => $urlDetail
                        ],
                    ));
                    \CIMMessenger::Add([
                        "NOTIFY_TITLE" => "Документ УМШ №{$element['ID_DEAL_VALUE']} – добавлен новый комментарий", //заголовок
                        "MESSAGE" => "<a href='$urlDetail'>Документ УМШ №{$element['ID_DEAL_VALUE']}</a>. Комментарий: {$element['COMMENT_VALUE']}",
                        "MESSAGE_OUT" => '#SKIP#',
                        "MESSAGE_TYPE" => IM_MESSAGE_SYSTEM,
                        "TO_USER_ID" => $idUser[($smartType ? 'S' : 'D').$element['ID_DEAL_VALUE']],
                        "NOTIFY_TYPE" => IM_NOTIFY_SYSTEM,
                        "NOTIFY_MODULE" => "main",
                        "NOTIFY_EVENT" => "manage",
                    ]);
                    \CIMMessenger::Add([
                        "NOTIFY_TITLE" => "Документ УМШ №{$element['ID_DEAL_VALUE']} – добавлен новый комментарий", //заголовок
                        "MESSAGE" => "<a href='$urlDetail'>Документ УМШ №{$element['ID_DEAL_VALUE']}</a>. Комментарий: {$element['COMMENT_VALUE']}",
                        "MESSAGE_OUT" => '#SKIP#',
                        "MESSAGE_TYPE" => IM_MESSAGE_SYSTEM,
                        "TO_USER_ID" => $userMail['EXPERT']['ID'],
                        "NOTIFY_TYPE" => IM_NOTIFY_SYSTEM,
                        "NOTIFY_MODULE" => "main",
                        "NOTIFY_EVENT" => "manage",
                    ]);
                    if($idUser[($smartType ? 'S' : 'D').$element['ID_DEAL_VALUE'].'_STAGE']){
                        \CIMMessenger::Add([
                            "NOTIFY_TITLE" => "Документ УМШ №{$element['ID_DEAL_VALUE']} – добавлен новый комментарий", //заголовок
                            "MESSAGE" => "<a href='$urlDetail'>Документ УМШ №{$element['ID_DEAL_VALUE']}</a>. Комментарий: {$element['COMMENT_VALUE']}",
                            "MESSAGE_OUT" => '#SKIP#',
                            "MESSAGE_TYPE" => IM_MESSAGE_SYSTEM,
                            "TO_USER_ID" => $idUser[($smartType ? 'S' : 'D').$element['ID_DEAL_VALUE'].'_STAGE'],
                            "NOTIFY_TYPE" => IM_NOTIFY_SYSTEM,
                            "NOTIFY_MODULE" => "main",
                            "NOTIFY_EVENT" => "manage",
                        ]);
                    }


                    \CIBlockElement::SetPropertyValuesEx($element['ID'], false, array('POST' => "Y"));
                }
            }
        }

        return self::returnAgentFunction();
    }

    /**
     * @param array $id
     * @return array
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private static function getUserPosition(array $id): array
    {
        $users = \Bitrix\Main\UserTable::getList([
            'filter' => [
                [
                    'LOGIC' => 'OR',
                    ['ID' => array_values($id)],
                    ['=WORK_POSITION' => self::$position]
                ],
                 "ACTIVE" => 'Y'
            ],
            'select' => ['EMAIL', 'ID', 'WORK_POSITION']
        ])->fetchAll();
        $result = [];
        if($users){
            foreach ($users as $user) {
                $result['USER'][$user['ID']] = $user['EMAIL'];
                if($user['WORK_POSITION'] == self::$position){
                    $result['EXPERT']['EMAIL'] = $user['EMAIL'];
                    $result['EXPERT']['ID'] = $user['ID'];
                }
            }
        }
        return $result;
    }

    private static function returnAgentFunction(): string
    {
        return static::class.'::getUserNoteTimelineYmsh();';
    }

    private static function sortIdDealAndSmart(array $listIds): array
    {
        $result = [];
        foreach ($listIds as $item){
            if (is_numeric($item)) {
                $result['DEAL'][] = $item;
            } else{
                $result['SMART'][] = $item;
            }
        }
        return $result;
    }

    private static function getDealFioInitiator(array $id) : array
    {
        $idUser = [];
        $factory = self::$container->getFactory(\CCrmOwnerType::Deal);
        $items = $factory->getItems(
            [
                'select' => ['ID','UF_CRM_1628143991'],
                'filter' => ['ID' => $id, 'CATEGORY_ID' => 2],
            ]
        );

        foreach ($items as $item) {
            $idUser['D'.$item->getId()] = $item->getUfCrm_1628143991();
        }

        return $idUser;
    }

    private static function getSmartFioInitiator(array $id): array
    {
        $idUser = [];
        $typeDataClass = self::$container->getDynamicTypeDataClass();
        self::$listDynamicTypes = $typeDataClass::getList([
            'select' => ['ENTITY_TYPE_ID'],
            'filter' => ['NAME' => 'UMSH'],
            'limit' => 1
        ])->fetch();

        $id = array_map(function ($item) {
            return preg_replace("/^T\d+_/", "", $item);
            }, $id);

        $factory = self::$container->getFactory(self::$listDynamicTypes['ENTITY_TYPE_ID']);
        $items = $factory->getItems(
            [
                'select' => ['ID','UF_CRM_6_1628143991','STAGE_ID', 'ASSIGNED_BY_ID'],
                'filter' => ['ID' => $id],
            ]
        );

        foreach ($items as $item) {
            $idUser['S'.$item->getId()] = $item->getUfCrm_6_1628143991();
            if(in_array(str_replace(('DT'.self::$listDynamicTypes['ENTITY_TYPE_ID'].'_26:'), '', $item->getStageId()), self::$stageComment)){
                $idUser['S'.$item->getId().'_STAGE'] = $item->getAssignedByID();
            }
        }

        return $idUser;
    }
}