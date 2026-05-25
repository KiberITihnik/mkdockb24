<?

namespace ChelBit\Base\Option;

use Bitrix\Main\Config\Option;

interface IOption {
    public function getValue(string $moduleId, string $defaultValue = null, string $siteId = '');

    public function setValue(string $moduleId, mixed $value = null, string $siteId = '');
}
