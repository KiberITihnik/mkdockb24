<?
declare(strict_types=1);
namespace Bit\UserFieldExtensions\Controller;
use \Bitrix\Main\Engine\Controller;
use \Bitrix\Main\ErrorCollection;
use \Bitrix\Main\Error;
use \Bitrix\Main\Loader;
use \Bitrix\Main\Config\Option;
use \Bitrix\Main\Engine\ActionFilter;
use \Bitrix\Main\Engine\Response;
use \Bitrix\Main\Diag\Debug;
use \Bitrix\Main\Engine\Response\AjaxJson;
use \Bitrix\Iblock\ElementTable;
use \Bitrix\Iblock\SectionTable;

class UserFieldNamesController extends Controller {
    protected $moduleOptions = [];
    protected $errorCollection;
    public function configureActions(): array
	{
		return [];
	}

    public function __construct() {
        parent::__construct();
        $this->errorCollection = new ErrorCollection();

        $this->moduleOptions["iblockId"] = Option::get(GetModuleID(__DIR__), 'USERFIELD_FILE_NAMES_IBLOCK_ID', false);

    }

    public function isModuleSettingsFilled() : bool {
        return empty(array_search(false, $this->moduleOptions));
    }

    public function loadDialogItemsAction() : AjaxJson {
        if(!$this->isModuleSettingsFilled()){
            $this->errorCollection->setError(new Error('Не заполнены настройки модуля', '', 'Не заполнены настройки модуля'));
            return AjaxJson::createError($this->errorCollection);
        }

        $elements = ElementTable::getList(['filter' => [
            'IBLOCK_ID' => $this->moduleOptions["iblockId"],
        ]])->fetchAll();

        $elements = $this->createItems($elements);

        $sections = SectionTable::getList(["filter" => [
            'IBLOCK_ID' => $this->moduleOptions["iblockId"],
        ]])->fetchAll();
        
        $sections = $this->createTabs($sections);
        
        return AjaxJson::createSuccess([
            'tabs' => $sections,
            'items' => $elements,
        ]);
    }

    /**
     * Создание массива ui.dialog.item на основе данных из инфоблока
     * 
     * @param array $dialogData сформированный массив элементов инфоблока
     * @return array $items
     */
    private function createItems(array $dialogData): array
    {
        $items = [];
        foreach ($dialogData as $dialogItem) {
            $items[] = $this->createItem($dialogItem);
        }

        return $items;
    }

    /**
     * Создание ui.dialog.item соответствующей структуры 
     * @see https://dev.1c-bitrix.ru/api_d7/bitrix/ui/entity_selector/dialog/javascript_api/item.php
     * @param array $dialogItem массив информации элемента инфоблока
     * @return array $item
     */
    private function createItem(array $dialogItem): array
    {
        $item = [
            'id' => $dialogItem['ID'],
            'title' => $dialogItem['NAME'],
            'tabs' => $dialogItem['IBLOCK_SECTION_ID'] ?? '0',
            'entityId' => 'iblock_element',
            'customData' => [
                'text' => $dialogItem['DETAIL_TEXT'],
            ],
        ];

        return $item;
    }

    /**
     * Создание массива ui.dialog.tab
     * 
     * @param array $tabData Сформированный массив данных о разделах инфоблока
     * @return array $tabs Массив tab'ов
     */
    private function createTabs(array $tabData): array
    {
        $tabs = [];
        $tabs[] = $this->createTab(["ID" => '0', "NAME" => "Основные", "SORT" => 0]);
        foreach ($tabData as $tabItem) {
            $tabs[] = $this->createTab($tabItem);
        }

        return $tabs;
    }

    /**
     * Создание ui.dialog.tab
     * @see https://dev.1c-bitrix.ru/api_d7/bitrix/ui/entity_selector/dialog/javascript_api/tab.php
     * @param array $tabItem информация о разделе инфоблока
     * @return array $tab
     */
    private function createTab(array $tabItem): array
    {
        
        $tab = [
            'id' => $tabItem['ID'],
            'title' => $tabItem['NAME'],
            'sort' => $tabItem["SORT"],
            'itemOrder' => [
                'sort' => 'asc',
            ],
        ];
        
        if(!empty($tabItem["PICTURE"]) && $icon = \CFile::GetFileArray($tabItem["PICTURE"]))
            $tab['icon'] = $icon["SRC"];

        return $tab;
    }

}
?>