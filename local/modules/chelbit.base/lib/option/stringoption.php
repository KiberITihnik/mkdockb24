<?

namespace ChelBit\Base\Option;

use ValidateException;

class StringOption extends BaseOption {

    public int $minLength;
    public int $maxLength;
    public string $regex;
    protected array $validationMethods = [
        [self::class, 'validateType'],
        [self::class, 'validateMinLength'],
        [self::class, 'validateMaxLength'],
        [self::class, 'validateRegex']
    ];

    protected const MIN_LENGTH_ERROR = 'MIN_LENGTH_ERROR';
    protected const MAX_LENGTH_ERROR = 'MAX_LENGTH_ERROR';
    protected const REGEX_ERROR = 'REGEX_ERROR';

    private function validateType($value) {
        if (gettype($value) !== 'string') {
            throw new ValidateException('Value must be a string', self::TYPE_ERROR, isCritical: true);
        }
    }

    private function validateMinLength($value) {
        if (!empty($this->minLength) && !empty($value) && strlen($value) < $this->minLength) {
            throw new ValidateException("Minimum length is $this->minLength", self::MIN_LENGTH_ERROR);
        }
    }

    private function validateMaxLength($value) {
        if (!empty($this->maxLength) && !empty($value) && strlen($value) > $this->maxLength) {
            throw new ValidateException("Maximum length is $this->maxLength", self::MAX_LENGTH_ERROR);
        }
    }

    private function validateRegex($value) {
        if (!empty($this->regex) && !empty($value) && !preg_match($this->regex, $value)) {
            throw new ValidateException("String doesn't match regex $this->regex", self::REGEX_ERROR);
        }
    }

}