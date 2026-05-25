<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\Helpers;

use BIT\QuickPhrases\Helpers\RightsManager;
use BIT\QuickPhrases\Helpers\QuickPhrasesIblock;

class DialogHelper
{
    private array $dialogData = [];

    public function __construct()
    {
        $manager = new RightsManager();

        $userGroups = $manager->getUserGroups();

        $this->dialogData = QuickPhrasesIblock::getData($userGroups);
    }

    /**
     * Получение сформированного массива Tab'ов
     * 
     * @return array $tabs
     */
    public function getTabs(): array
    {
        $sectionIds = array_column($this->dialogData, 'IBLOCK_SECTION_ID');

        $sectionsData = QuickPhrasesIblock::getSectionsData($sectionIds);

        $tabs = $this->createTabs($sectionsData);
        
        return $tabs;
    }


    /**
     * Создание Tab'ов для дальнейшей передачи BX.UI.EntitySelector.Dialog
     * 
     * @param array $tabData Сформированный массив данных о разделах инфоблока
     * @return array $tabs Массив tab'ов
     */
    private function createTabs(array $tabData): array
    {
        $tabs = [];
        foreach ($tabData as $key => $tabItem) {
            $tabs[] = $this->createTab($tabItem);
        }

        return $tabs;
    }

    /**
     * Создание Tab'a для BX.UI.EntitySelector.Dialog
     * @see https://dev.1c-bitrix.ru/api_d7/bitrix/ui/entity_selector/dialog/javascript_api/tab.php
     * @param array $tabItem информация о разделе инфоблока
     * @return array $tab
     */
    private function createTab(array $tabItem): array
    {
        $tab = [
            'id' => $tabItem['ID'],
            'title' => $tabItem['NAME'],
            'itemOrder' => [
                'title' => 'asc',
            ],
        ];

        return $tab;
    }

    /**
     * Формирование массива Item'ов для дальнейшей передачи BX.UI.EntitySelector.Dialog
     * 
     * @return array $dialogItems
     */
    public function getDialogItems(): array
    {
        $dialogItems = $this->createItems($this->dialogData);

        return $dialogItems;
    }

    /**
     * Создание item'ов на основе данных из инфоблока
     * 
     * @param array $dialogData сформированный массив элементов инфоблока
     * @return array $items
     */
    private function createItems(array $dialogData): array
    {
        $items = [];
        foreach ($dialogData as $key => $dialogItem) {
            $items[] = $this->createItem($dialogItem);
        }

        return $items;
    }

    /**
     * Создание Item, соответствующей структуры 
     * @see https://dev.1c-bitrix.ru/api_d7/bitrix/ui/entity_selector/dialog/javascript_api/item.php
     * @param array $dialogItem массив информации элемента инфоблока
     * @return array $item
     */
    private function createItem(array $dialogItem): array
    {
        $item = [
            'id' => $dialogItem['ID'],
            'title' => $dialogItem['NAME'],
            'tabs' => $dialogItem['IBLOCK_SECTION_ID'],
            'entityId' => 'quickphrases',
            'customData' => [
                'text' => $dialogItem['DETAIL_TEXT'],
            ],
        ];

        return $item;
    }
}