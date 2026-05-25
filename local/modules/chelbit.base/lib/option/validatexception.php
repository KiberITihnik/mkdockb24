<?

namespace ChelBit\Base\Option;

class ValidateException extends \Exception {

    protected bool $isCritical;
    protected string $type;
    public function isCritical() : bool {
        return $this->isCritical;
    }

    public function getType() : string {
        return $this->type;
    }

    public function __construct(string $message = "", string $type = '', bool $isCritical = false, int $code = 0, ?Throwable $previous = null)
    {
        $this->isCritical = $isCritical;
        $this->type = $type;
        parent::__construct($message, $code, $previous);
    }
}