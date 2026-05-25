<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Bizproc\Activity\BaseActivity;
use Bitrix\Bizproc\FieldType;
use Bitrix\Main\ErrorCollection;
use Bitrix\Bizproc\Activity\PropertiesDialog;
Use Bitrix\Main\Loader;
use Bitrix\Main\Type\DateTime;
use Lib\Handler;

class CBPPrintreject extends BaseActivity
{
    /**
     * @see parent::_construct()
     * @param void
     */
    public function __construct($name)
    {
        parent::__construct($name);

        $this->arProperties = [
            "URL" => '',
            "LOGIN" => '',
            "PASS" => '',
            "ELS" => '',
            "MODE" => '',
        ];
    }

    /**
     * Return activity file path
     * @return string
     */
    protected static function getFileName(): string
    {
        return __FILE__;
    }

    /**
     * @param PropertiesDialog|null $dialog
     * @return array[]
     */
    public static function getPropertiesDialogMap(?PropertiesDialog $dialog = null): array
    {
        $map = [
            'URL' => [
                'Name' => 'Ссылка для отправки запроса',
                'FieldName' => 'url',
                'Type' => FieldType::STRING,
                'Required' => true,
                'Options' => [],
            ],
            'LOGIN' => [
                'Name' => 'Логин',
                'FieldName' => 'login',
                'Type' => FieldType::STRING,
                'Required' => true,
                'Options' => [],
            ],
            'PASS' => [
                'Name' => 'Пароль',
                'FieldName' => 'pass',
                'Type' => FieldType::STRING,
                'Required' => true,
                'Options' => [],
            ],
            'ELS' => [
                'Name' => 'ЕЛС',
                'FieldName' => 'els',
                'Type' => FieldType::STRING,
                'Required' => true,
                'Options' => [],
            ],
            'MODE' => [
                'Name' => 'Признак',
                'FieldName' => 'mode',
                'Type' => FieldType::STRING,
                'Required' => true,
                'Options' => [],
            ],
        ];
        return $map;
    }

    /**
     * @return ErrorCollection
     */
    protected function internalExecute(): ErrorCollection
    {
        $errors = parent::internalExecute();
        if ( !$this->URL || !$this->LOGIN || !$this->PASS || !$this->ELS || $this->MODE === null)
        {
            $errors->setError(
                new \Bitrix\Main\Error("Нету обязательных параметров для отправки запроса")
            );
            return $errors;
        }

        $params = [
            'els' => $this->ELS,
            'login' => 'Битрикс24',
            'mode' => $this->MODE
        ];
        $query = http_build_query($params);
        $url = $this->URL . '?' . $query;
        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_HTTPHEADER => [
                'Authorization: Basic ' . base64_encode("$this->LOGIN:$this->PASS")
            ],
            CURLOPT_FAILONERROR => true,
            CURLOPT_TIMEOUT => 10
        ]);
        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            $errors->setError(
                new \Bitrix\Main\Error(curl_error($ch))
            );
            return $errors;
        }
        curl_close($ch);

        $this->log($response);

        return $errors;
    }

}