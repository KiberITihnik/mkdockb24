<?

namespace Chelbit\CabinetIntegration;

class LogParser
{
    protected $fileName;
    protected $logPattern = '/\[(?<level>\w+)\]\s(?<date>\d{2}\.\d{2}\.\d{4})\s(?<time>\d{2}:\d{2}:\d{2}):\s(?<message>.*)/';
    public function __construct(string $fileName)
    {
        $this->fileName = $fileName;
    }

    public function parseToArray()
    {
        $log = file_get_contents($this->fileName);

        $logStrings = [];
        $currentLineIndex = 0;
        foreach (explode("\n", $log) as $index => $line) {
            if (strpos($line, '[') === 0) {
                preg_match($this->logPattern, $line, $matches);
                $logData = [
                    'level' => $matches['level'],
                    'date' => $matches['date'],
                    'time' => $matches['time'],
                    'message' => $matches['message'],
                ];

                $currentLineIndex = $index;
                $logStrings[$currentLineIndex] = $logData;
            } else {
                $logStrings[$currentLineIndex]['message'] .= "\n$line";
            }
        }

        return $logStrings;
    }
}