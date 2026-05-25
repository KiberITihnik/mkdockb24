<?php
/*
ЗНИ 3376199
Добавлен инфоблок из которого будет браться название и в local/js/tabs.js,
создается строка которая подставляется в название шаблона отправки письма по Email
*/
use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\Web\Json;
use Bitrix\Iblock\IblockTable;

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

$context = Application::getInstance()->getContext();
$request = $context->getRequest();

if ($request->isPost() && $request->getPost("iblockCode")) {
    $iblockCode = htmlspecialchars($request->getPost("iblockCode")); // Защита от XSS

    if (Loader::includeModule("iblock")) {
        $iblock = IblockTable::getList([
            'filter' => ['CODE' => $iblockCode],
            'select' => ['ID'],
            'limit' => 1
        ])->fetch();

        if ($iblock) {
            $iblockId = $iblock['ID'];

            $elements = \Bitrix\Iblock\ElementTable::getList([
                'filter' => ['IBLOCK_ID' => $iblockId],
                'select' => ['ID', 'NAME']
            ]);

            $names = [];
            while ($element = $elements->fetch()) {
                $names[] = $element['NAME'];
            }

            echo Json::encode($names);
        } else {
            echo Json::encode(['error' => 'Infoblock not found']);
        }
    } else {
        echo Json::encode(['error' => 'Module iblock is not included']);
    }
} else {
    echo Json::encode(['error' => 'Invalid request']);
}

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_after.php");
?>
