<?

namespace ChelBit\Base\Option;

use ValidateException;

class NumberOption extends BaseOption {

    public int|float $minValue;
    public int|float $maxValue;

    const MIN_VALUE_ERROR = 'MIN_VALUE_ERROR';
    const MAX_VALUE_ERROR = 'MAX_VALUE_ERROR';

    protected array $validationMethods = [
        [self::class, 'validateType'],
        [self::class, 'validateMinValue'],
        [self::class, 'validateMaxValue'],
    ];

    private function validateType($value) {
        if (!is_int($value) && !is_float($value)) {
            throw new ValidateException('Value must be a number', self::TYPE_ERROR, isCritical: true);
        }
    }

    private function validateMinValue(int|float $value) {
        if (!empty($this->minValue) && $value < $this->minValue) {
            throw new ValidateException("Value must be greater or equal than $this->minValue", self::MIN_VALUE_ERROR);
        }
    }

    private function validateMaxValue(int|float $value) {
        if (!empty($this->maxValue) && $value > $this->maxValue) {
            throw new ValidateException("Value must be less or equal than $this->maxValue", self::MAX_VALUE_ERROR);
        }
    }
}