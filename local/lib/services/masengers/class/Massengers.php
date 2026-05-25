<?php
namespace SendMassengers;
use Bitrix\Iblock\ElementTable;
use \Bitrix\Main\Loader;
use \Bitrix\Main;
use \Bitrix\Crm;
use CIBlockElement;
use Exception;


class Massengers
{
    const IblockTheme = 159;
    const Select = [
        "ID", "IBLOCK_ID", "NAME", "PREVIEW_TEXT"
    ];


    public static function ThemeList(){
        if(Loader::IncludeModule('iblock')){
            return ElementTable::getList([
                'filter' => ['IBLOCK.CODE' => 'theme_massendgers'],
                'select' => self::Select,
            ])->fetchAll();
        }
    }

    /**
     * Отправляет SMS сообщение через внешний сервис
     *
     * @param array $arParam Массив с параметрами для отправки SMS
     *    Структура массива:
     *    [
     * *       'send_method' => string,  // Метод отправки (по умолчанию 'sms')
     * *      'idDeal' => int,          // ID сделки в Битрикс24
     * *       'phone' => string,        // Номер телефона получателя (обязательно)
     * *       'message' => string,      // Текст сообщения
     * *       'api_key' => string      // Какой апи ключ использовать
     *    ]
     *
     * @return bool|string Ответ от SMS сервиса
     *    Успешный ответ: ['response' => string]
     *    Ошибка: выбрасывается Exception
     *
     * @throws Exception При ошибке отправки через CURL или от API
     *
     * @example
     * SendSms([
     *     'idDeal' => 12345,
     *     'phone' => '+7 (912) 345-67-89',
     *     'message' => 'Ваш заказ готов',
     *     'send_method' => 'sms'
     * ]);
     */
    public static function SendSms($arParam)
    {
        if (empty($arParam['phone'])) {
            throw new Exception('Отсутствуют обязательные параметры: phone');
        }

        $config = self::getSmsConfig();

        $normalizedPhone = self::normalizePhoneNumber($arParam['phone']);

        $postData = [
            'phone' => $normalizedPhone,
            'text' => $arParam['message'],
            'track' => self::generateTrackId($arParam['idDeal'])
        ];

        if (!empty($config['sms_service'])) {
            $postData['service'] = $config['sms_service'];
        }

        $response = self::sendSmsRequest($config, $postData, $arParam);

        self::CommentSenderMassengers($arParam['idDeal'], $arParam['message'], $arParam['send_method'], $arParam['phone']);
        return $response;

    }

    private static function getSmsConfig(): array
    {
        return [
            'api_url' => 'https://smscallback.uralsbyt.ru/send',
            'api_key' => [
                'bitrticket' => 'da9f8fed9457a15d3999bf8953dd7183',
                'bitrfeedbackul' => '6971ac394d2700f93d236e39c89eee78',
                'bitrnotify' => '38efbd169f1d76c217a1448a374bdc34'
            ],
            'username' => 'bitrfeeatbackul',
            'password' => '9jnuuHHj349',
            'use_basic_auth' => false,
            'sms_service' => '', //"test-bitrix"
        ];
    }

    /**
     * Нормализует номер телефона
     */
    private static function normalizePhoneNumber($phone): string
    {
        //Отрубаем всё, что идет после точки с запятой, запятой или пробела (берем только 1-й номер)
        //Строка "+79995707777;+7999123123" превратится в "+79995707777"
        $parts = preg_split('/[;,\/]/', (string)$phone);
        $firstPhone = trim($parts[0]);

        //Вырезаем вообще всё, кроме самих цифр (даже невидимые символы)
        $cleanPhone = preg_replace('/[^\d]/', '', $firstPhone);

        //Если номер состоит из 11 цифр и начинается на 8 - меняем восьмерку на семерку
        if (strlen($cleanPhone) === 11 && $cleanPhone[0] === '8') {
            $cleanPhone[0] = '7';
        }

        //Если введен номер без +7/8 (например 10 цифр 9123456789) - добавляем 7
        if (strlen($cleanPhone) === 10 && $cleanPhone[0] === '9') {
            $cleanPhone = '7' . $cleanPhone;
        }

        return $cleanPhone;
    }
    /**
     * Генерирует уникальный track ID
     */
    private static function generateTrackId($dealId = 0): string
    {
        return 'deal-' . $dealId . '-' . time() . '-' . rand(1000, 9999);
    }

    /**
     * Отправляет запрос к SMS API
     * @throws Exception
     */
    private static function sendSmsRequest($config, $postData, $arParam)
    {
        $curl = curl_init();

        $headers = [
            'Content-Type: application/json',
        ];

        // Добавляем авторизацию
        if (!empty($config['use_basic_auth']) && !empty($config['username']) && !empty($config['password'])) {
            $credentials = base64_encode($config['username'] . ':' . $config['password']);
            $headers[] = 'Authorization: Basic ' . $credentials;
        }

        // Добавляем API ключ если используется
        $apiKey = $config['api_key'][$arParam['api_key']] ?? current($config['api_key']);
        if (!empty($apiKey)) {
            $headers[] = 'x-api-key: ' . $apiKey;
        }

        curl_setopt_array($curl, [
            CURLOPT_URL => $config['api_url'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($postData, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => $headers,
        ]);

        $response = curl_exec($curl);
        $error = curl_error($curl);
        $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($error) {
            throw new Exception('Ошибка при отправке SMS: ' . $error);
        }

        // Проверяем HTTP код ответа
        if ($httpCode >= 400) {
            throw new Exception('SMS API вернуло ошибку. HTTP код: ' . $httpCode . ' ' . $apiKey);
        }

        return $response;
    }

    public static function SendVK($arParam){

    }

    public static function SendTelegramm($arParam){

    }

    public static function CommentSenderMassengers($dealId, $text, $type, $phone){

        $authorID = '3073';
        $text = str_replace("<br>", " ", $text);
        $entryID = \Bitrix\Crm\Timeline\CommentEntry::create(
            array(
                'TEXT' => '✋ Отправлено '.$type.' сообщение на '.$phone.': '. $text,

                'AUTHOR_ID' => $authorID,
                'BINDINGS' => array(array('ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $dealId))
            )
        );
    }

}