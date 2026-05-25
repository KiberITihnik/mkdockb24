<?

namespace ChelBit\Base\Option;

use ValidateException;

class IntOption extends NumberOption {
    private function validateType($value) {
        if (!is_int($value)) {
            throw new ValidateException('Value must be an integer', self::TYPE_ERROR, isCritical: true);
        }
    }
}