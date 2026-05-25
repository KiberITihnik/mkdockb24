<?

namespace Chelbit\TaskDocTemplates;

use \Bitrix\Main\Config;
use \Bitrix\Main\DI;

class Logger extends \Bitrix\Main\Diag\Logger {

    protected $fileName;
    protected $maxSize = 1048576;


    /**
     * @param string $fileName Absulute path.
     * @param int|null $maxSize Maximum size of the log file.
     */
    public function __construct(string $fileName, int $maxSize = null)
    {
        $this->fileName = $fileName;

        if ($maxSize !== null)
        {
            $this->maxSize = $maxSize;
        }
    }

    protected function logMessage(string $level, string $message)
    {
        $current = ignore_user_abort(true);

        $levelName = $level && is_string($level) ? strtoupper($level) : 'UNKNOWN';
        $currentDateTime = (new \Bitrix\Main\Type\DateTime())->format('d.m.Y H:i:s');

        $message = htmlspecialchars($message, ENT_QUOTES);

        if ($fp = fopen($this->fileName, 'ab'))
        {
            if (flock($fp, LOCK_EX))
            {
                // need it for filesize()
                clearstatcache();
                $logSize = filesize($this->fileName);

                if ($this->maxSize > 0 && $logSize > $this->maxSize)
                {
                    $this->rotateLog();
                    ftruncate($fp, 0);
                }

                fwrite($fp, "[$levelName] $currentDateTime: $message\n");
                fflush($fp);
                flock($fp, LOCK_UN);
            }
            fclose($fp);
        }

        ignore_user_abort($current);
    }

    protected function rotateLog()
    {
        $historyNameExistsCount = 1;
        $historyName = $this->fileName . '_old'.$historyNameExistsCount.'.log';

        while(file_exists($historyName))
        {
            $historyName = $this->fileName . '_old'.(++$historyNameExistsCount).'.log';
        }

        copy($this->fileName, $historyName);
    }

    public static function create(string $id, $params = [])
    {
        $configuration = \Bitrix\Main\Config\Configuration::getInstance(GetModuleID(__DIR__));
        $loggersConfig = $configuration->get('loggers');

        $logger = null;

        if (isset($loggersConfig[$id]))
        {
            $config = $loggersConfig[$id];

            if (isset($config['className']))
            {
                $class = $config['className'];

                $args = $config['constructorParams'] ?? [];
                if ($args instanceof \Closure)
                {
                    $args = $args();
                }

                $logger = new $class(...array_values($args));
            }
            elseif (isset($config['constructor']))
            {
                $closure = $config['constructor'];
                if ($closure instanceof \Closure)
                {
                    $logger = $closure(...array_values($params));
                }
            }

            if ($logger instanceof static)
            {
                if (isset($config['level']))
                {
                    $logger->setLevel($config['level']);
                }

                if (isset($config['formatter']))
                {
                    $serviceLocator = DI\ServiceLocator::getInstance();
                    if ($serviceLocator->has($config['formatter']))
                    {
                        $logger->setFormatter($serviceLocator->get($config['formatter']));
                    }
                }
            }
        }

        return $logger;
    }

    public static function write(string $level, string $message) {
        $logger = static::create('chelbit.taskdoctemplates');
        if ($logger) {
            $logger->log($level, $message);
        }
    }

}