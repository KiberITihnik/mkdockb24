<?

namespace ChelBit\Base\Option;

use ValidateException;

class FloatOption extends NumberOption {

    public function validateType($value) {
        if (!is_float($value)) {
            throw new ValidateException('Value must be a float', self::TYPE_ERROR, isCritical: true);
        }
    }
}