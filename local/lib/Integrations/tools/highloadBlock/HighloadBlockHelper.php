<?php
namespace Local\Integrations\Tools\HighloadBlock;

use Bitrix\Main\Loader;
use Bitrix\Highloadblock as HL;
use Bitrix\Main\Entity;

class HighloadBlockHelper
{
    private $entityDataClass;

    public function __construct(string $blockName)
    {
        if (!Loader::includeModule('highloadblock')) {
            throw new \Exception('Модуль highloadblock не установлен');
        }

        $hlblock = HL\HighloadBlockTable::getList([
            'filter' => ['=NAME' => $blockName]
        ])->fetch();

        if (!$hlblock) {
            throw new \Exception('Хайлоад-блок с таким названием не найден');
        }

        $entity = HL\HighloadBlockTable::compileEntity($hlblock);
        $this->entityDataClass = $entity->getDataClass();
    }

    /**
     * Получение списка элементов хайлоад блока с заданными параметрами.
     *
     * @param string $blockName Название хайлоад блока
     * @param array $params Параметры запроса (select, filter, order, group, runtime, offset, limit, count_total) (optional)
     * @return array Массив элементов хайлоад блока
     * @throws Exception
     */
    public function getList(array $params = []): array
    {
        $allowedParams = [
            'select' => ['*'],
            'filter' => [],
            'order' => [],
            'group' => [],
            'runtime' => [],
            'offset' => 0,
            'limit' => 0,
            'count_total' => false
        ];

        $queryParams = array_merge($allowedParams, $params);

        foreach ($queryParams['runtime'] as $runtimeField) {
            if ($runtimeField instanceof Entity\ExpressionField) {
                $entity = $this->entityDataClass::getEntity();
                $entity->addField($runtimeField);
            }
        }

        $result = $this->entityDataClass::getList($queryParams);
        $items = [];
        while ($item = $result->fetch()) {
            $items[] = $item;
        }

        return $items;
    }
}
?>
