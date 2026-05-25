<?php

namespace Local\Integrations\Chib;

use DateTimeInterface;
use Exception;
use Local\Tools\WebService\CurlWebService;
use Local\services\chib\ChibService;
use RuntimeException;

class ChibIntegration
{
    const LOGIN = 'LK_UES';
    const PASSWORD = 'djil1#k_1k!'; //TODO битрикс91 1234
    const TOKEN_FILE_PATH = '/local/log/services/chib/token.txt';

    const URL_METHOD_ACCOUNT = 'https://lkextended.billing74.ru/Account'; //TODO битрикс91 https://test-lkextended.billing74.ru:8443/Account
    const URL_METHOD_CONTACTS = 'https://lkextended.billing74.ru/Account/contacts'; //TODO битрикс91 https://test-lkextended.billing74.ru:8443/Account/contacts
    const URL_METHOD_INFO = 'https://lkextended.billing74.ru/Account/info'; //TODO битрикс91 https://test-lkextended.billing74.ru:8443/Account/info
    const URL_METHOD_BYPERIOD = 'https://lkextended.billing74.ru/account/codes/byPeriod';

    /**
     * Отправляет запрос на внешний сервис через CURL для получения .
     */
    public static function postCurlTokenChib()
    {
        try {
            $data = array(
                "login" => self::LOGIN,
                "password" => self::PASSWORD
            );

            $webService = new CurlWebService();
            $webService->setUserAgent('YourUserAgent');
            $webService->setHeader('Content-Type', 'application/json');
            $response = $webService->request(self::URL_METHOD_ACCOUNT, json_encode($data), CurlWebService::METHOD_POST);
            $data = json_decode($response, true);

            if ($data === null || !isset($data['result']['authToken'])) {
                throw new Exception('Не удалось получить токен аутентификации.');
            }

            $authToken = $data['result']['authToken'];
            $directoryPath = dirname($_SERVER["DOCUMENT_ROOT"] . self::TOKEN_FILE_PATH);

            if (!file_exists($directoryPath)) {
                if (!mkdir($directoryPath, 0777, true)) {
                    throw new Exception('Не удалось создать директорию для файла токена.');
                }
            }

            $tokenFilePath = $_SERVER["DOCUMENT_ROOT"] . self::TOKEN_FILE_PATH;
            if (file_put_contents($tokenFilePath, $authToken . PHP_EOL, LOCK_EX) === false) {
                throw new Exception('Не удалось записать токен аутентификации в файл.');
            }

            return $authToken;

        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * Получение из чиба ID ЦН и емейлов с телефонами.
     *
     * @param string|null $valueLS Номер лицевого счёта.
     * @param string|null $objectId Идентификатор объекта.
     */
    public static function postContactCurlChib($valueLS, $objectId)
    {
        $tokenFilePath = $_SERVER["DOCUMENT_ROOT"] . self::TOKEN_FILE_PATH;
        $tokenContent = file_get_contents($tokenFilePath);

        $data = array(
            'accountNumber' => $valueLS,
        );

        $curl = new CurlWebService();
        $curl->setUserAgent('YourUserAgent');
        $curl->setHeader('Content-Type', 'application/json');
        $curl->setHeader('Authorization', trim($tokenContent));
        $method = CurlWebService::METHOD_POST;
        $response = $curl->request(self::URL_METHOD_CONTACTS, json_encode($data), $method);

        if ($curl->getStatusCode() == 200) {
            echo 'Request succeeded: ' . $response;
            return $response;
        } else {
            return 'Request failed with status code: ' . $curl->getStatusCode();
        }
    }

    /**
     * Получение из чиба информации по Лицевому счету контакта.
     *
     * @param string|null $valueLS Номер лицевого счёта.
     * @param string $token
     */
    public static function postInfoCurlChib($valueLS, string $token = '')
    {
        if ($token === '') {
            $tokenFilePath = $_SERVER["DOCUMENT_ROOT"] . self::TOKEN_FILE_PATH;
            $token = file_get_contents($tokenFilePath);
        }

        $data = array(
            'accountNumber' => $valueLS,
        );

        $curl = new CurlWebService();
        $curl->setUserAgent('YourUserAgent');
        $curl->setHeader('Content-Type', 'application/json');
        $curl->setHeader('Authorization', trim($token));
        $method = CurlWebService::METHOD_POST;
        $response = $curl->request(self::URL_METHOD_INFO, json_encode($data), $method);

        if ($curl->getStatusCode() == 200) {
            //echo 'Request succeeded: ' . $response;

            $data = json_decode($response, true);

            return $data;
        } else {
            return 'Request failed with status code: ' . $curl->getStatusCode();
        }
    }

    /**
     * Получение списка лицевых счетов (ЛС) из ЧИБ за указанный период.
     *
     * @param DateTimeInterface $today Дата окончания периода (dateTo).
     * @param DateTimeInterface $yesterday Дата начала периода (dateFrom).
     * @param string $token Авторизационный токен.
     *
     * @return array Ассоциативный массив с данными счетов.
     *
     * @throws RuntimeException Если запрос к API завершился неудачей.
     * @throws Exception        Если возникла ошибка при декодировании JSON или работе cURL.
     */
    public static function getChibLSByPeriod(
        DateTimeInterface $today,
        DateTimeInterface $yesterday,
        string            $token
    ): array
    {
        $data = [
            "dateFrom" => $yesterday->format('Y.m.d'),
            "dateTo" => $today->format('Y.m.d')
        ];

        $curl = new CurlWebService();
        $curl->setUserAgent('YourUserAgent');
        $curl->setHeader('Content-Type', 'application/json');
        $curl->setHeader('Authorization', trim($token));

        $method = CurlWebService::METHOD_POST;
        $response = $curl->request(self::URL_METHOD_BYPERIOD, json_encode($data), $method);

        if ($curl->getStatusCode() == 200) {
            $decodedData = json_decode($response, true);

            // Проверка на успешное декодирование JSON
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new RuntimeException('Failed to decode JSON response: ' . json_last_error_msg());
            }

            return is_array($decodedData) ? $decodedData : [];
        }

        // Вместо возврата строки выбрасываем исключение
        throw new RuntimeException(
            sprintf('Request to CHIB failed with status code: %d', $statusCode),
            $statusCode
        );
    }
}