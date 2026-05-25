<?php
namespace Local\Integrations\Tools\Loggers;

class LogToFile
{
    private $fileToLogs = '';

    public function __construct($file)
    {
        $this->fileToLogs = $file.'_'.date('Y-m-d').'.log';
    }

    public function logData($text, $arFields = [], $final = false)
    {
        $f = fopen($this->fileToLogs, 'ab');
        if (!$f) {
            // Optionally log the error or throw an exception
            error_log("Could not open log file: {$this->fileToLogs}");
            return;
        }

        $message = date('d-m-Y H:i:s').'  |  '.$text.PHP_EOL;
        fwrite($f, $message);

        if (!empty($arFields)) {
            fwrite($f, print_r([$arFields], true));
            fwrite($f, PHP_EOL);
        }

        if ($final) {
            fwrite($f, PHP_EOL);
            fwrite($f, str_repeat('-', 60).PHP_EOL.PHP_EOL);
        }

        fclose($f);
    }
}