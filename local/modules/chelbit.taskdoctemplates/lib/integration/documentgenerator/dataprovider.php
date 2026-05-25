<?

namespace ChelBit\TaskDocTemplates\Integration\DocumentGenerator;

\Bitrix\Main\Loader::includeModule('documentgenerator');

use \Bitrix\DocumentGenerator\DataProvider\EntityDataProvider;
use \Bitrix\Tasks\TaskTable;

class DataProvider extends EntityDataProvider
{
    public function __construct($data)
    {
        parent::__construct($data);
    }

    protected function getTableClass()
    {
        return TaskTable::class;
    }
}