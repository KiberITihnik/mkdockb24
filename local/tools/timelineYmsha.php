<?php
use Bitrix\Main\Application;
use \Bitrix\Crm\Service;

require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");
Bitrix\Main\Loader::IncludeModule('crm');
Bitrix\Main\Loader::IncludeModule('iblock');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList()->toArray();

if($post['id'] > 0 && $post['message'] <> ''){
    $iblock = \Bitrix\Iblock\IblockTable::getList([
        'filter' => ['CODE' => 'timeline'],
        'select' => ['ID']
    ])->fetch();
    $el = new CIBlockElement;

    if($post['category'] == 26){
        $container = Service\Container::getInstance();
        $typeDataClass = $container->getDynamicTypeDataClass();

        $listDynamicTypes = $typeDataClass::getList([
            'select' => ['ENTITY_TYPE_ID'],
            'filter' => ['NAME' => 'UMSH'],
            'limit' => 1
        ])->fetch();
        $post['id'] = \CCrmOwnerTypeAbbr::ResolveByTypeID($listDynamicTypes['ENTITY_TYPE_ID']).'_'.$post['id'];
    }

    $arLoadProductArray = Array(
        "IBLOCK_ID"         => $iblock['ID'],
        "NAME"              => ("Комментарий - ".$post['id']),
        "PROPERTY_VALUES"   => [
            'ID_DEAL' => $post['id'],
            'COMMENT' => $post['message'],
            'POST' => 'N'
        ]
    );
    $el->Add($arLoadProductArray);
}