<?

namespace ChelBit\CabinetIntegration\Integration;

use Bitrix\Crm\ContactTable;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Diag\Debug;
use Bitrix\Tasks\TaskTable;
use ChelBit\CabinetIntegration\Dictionary;
use ChelBit\CabinetIntegration\Entity\LkFlApiTable;
use \ChelBit\CabinetIntegration\Helper;
use Chelbit\CabinetIntegration\Logger;
use Stringable;

class Lk {
    protected static Logger $logger;

    public static function getLkUrl() : string|false {
        return Option::get(Helper::getModuleId(), 'CABINET_API_URL', false);
    }

    protected static function getAuthParams() : array {
        return [Option::get(Helper::getModuleId(), 'CABINET_API_LOGIN', false), Option::get(Helper::getModuleId(), 'CABINET_API_PASSWORD', false),];
    }

    protected static function log($level, string|Stringable $message) {
        if(empty(static::$logger)) {
            static::$logger = \ChelBit\CabinetIntegration\Logger::get();
        }

        static::$logger->log($level, $message);
    }

    /**
     * @throws ShowableException
     * @throws \Exception
     */
    public static function sendECPSignedRequest(int $taskId, int $fileId) {
        $link = static::getLkUrl() ?: throw new ShowableException("Не найден путь для запроса в ЛК. Обратитесь к системному администратору");

        $task = static::getTaskData($taskId) ?: throw new ShowableException('Задача не найдена');
        $dealData = static::getDealData($task['UF_CRM_TASK']) ?: throw new ShowableException("Обращение не найдено");

        $requestParams = ['result' => [static::getRequestParams($dealData, $fileId)]];
        $lkFlId = static::addLkFl(current($requestParams['result']));

        LkFlApiTable::setSending($lkFlId);
        $response = json_decode(static::sendPostRequest($link, $requestParams));
        $paramsString = implode(', ', array_map(function ($key, $value) {
            return "{$key}: {$value}";
        }, array_keys(current($requestParams['result'])), current($requestParams['result'])));

        if(!$response || $response->result?->STATUS === 'false') {
            $responseBody = sprintf(
                "STATUS=%s, ERROR=%s",
                $response->result->STATUS ?? 'null',
                $response->result->ERROR ?? 'none'
            );
            $reason = $response->result->ERROR ?: 'не указаны';
            static::log('error', "Не удалось отправить запрос {$lkFlId} по ссылке {$link}, детали ошибки: {$reason}, параметры запроса ({$paramsString}), ответ ({$responseBody})");
            LkFlApiTable::setNotSended($lkFlId);
            return "Не удалось отправить запрос в личный кабинет";
        }

        static::log('info', "Успешно отправлен запрос {$lkFlId} по ссылке {$link}, параметры запроса ({$paramsString}), задача {$taskId}, обращение {$dealData['ID']}");
        LkFlApiTable::setSended($lkFlId);
        return "Успешно отправлен запрос в личный кабинет";
    }

    /**
     * @throws \Exception
     */
    protected static function addLkFl(array $requestParams) {
        $addResult = LkFlApiTable::add([
            'ID_DEAL' => $requestParams['ID_DEAL'],
            Dictionary::DEAL_USER_ACCOUNT_FIELD => $requestParams[Dictionary::DEAL_USER_ACCOUNT_FIELD],
            'DOWNLOAD_URL' => $requestParams['DOWNLOAD_URL'],
            'PHONE' => $requestParams['PHONE'],
            'EMAIL' => $requestParams['EMAIL'],
            'SENDING' => 'N',
            'DATE_CREATE' => new \Bitrix\Main\Type\Date($requestParams['DATE_CREATE'], 'd.m.Y'),
        ]);

        return $addResult->isSuccess() ? $addResult->getId() : throw new \Exception("Не удалось сохранить запись в таблице ЛК ФЛ, {$addResult->getErrorMessages()}");
    }

    /**
     * @throws ShowableException
     */
    protected static function getRequestParams(array $dealData, int $documentId): array
    {
        $phone = $dealData[Dictionary::DEAL_PHONE_FIELD] ?? null;
        $email = $dealData[Dictionary::DEAL_EMAIL_FIELD] ?? null;

        return [
            'ID_DEAL' => $dealData["ID"],
            Dictionary::DEAL_USER_ACCOUNT_FIELD => $dealData[Dictionary::DEAL_USER_ACCOUNT_FIELD] ?: throw new ShowableException("Не заполнено поле \"Лицевой счёт\""),
            'DOWNLOAD_URL' => static::getFileLink($documentId) ?: throw new ShowableException("Не найден документ"),
            'PHONE' => $phone,
            'EMAIL' => $email,
            'DATE_CREATE' => (new \Bitrix\Main\Type\Date())->format('d.m.Y'),
        ] + (empty($phone) && empty($email) ? throw new ShowableException("Необходимо заполнить одно из полей «Телефон  клиента», «E-mail клиента». Задача не завершится, пока не будет заполнено одно из полей") : []);
    }

    protected static function getFileLink(int $fileId) : string|false {
        $file = \Bitrix\Disk\File::getById($fileId, array('STORAGE'));
        if(!$file instanceof \Bitrix\Disk\File)
            return false;

        $fileData = $file->getFile();

        return !empty($id = intval($fileData['ID'])) && $id > 0 ? \CFile::GetPath($id) : false;
    }

    protected static function getTaskData(int $taskId) : array {
        return TaskTable::getList([
            'filter' => ['ID' => TaskTable::getList([
                    'filter' => ['ID' => $taskId],
                    'select' => ['PARENT_ID']
                ])->fetch()['PARENT_ID'] ?? 0],
            'select' => ['UF_CRM_TASK', 'UF_*']
        ])->fetch() ?: [];
    }

    protected static function getDealData(mixed $UF_CRM_TASK) : array
    {
        foreach ($UF_CRM_TASK as $entity) {
            $type = preg_replace('/\d/', '', $entity);
            $id = preg_replace('/\D/', '', $entity);

            $factory = null;

            switch ($type) {
                case \CCrmOwnerTypeAbbr::Deal . '_':
                    [$factory, $entityKey] = [\ChelBit\Base\Entity\Deal::getFactory(), 'DEAL'];
                    break;
            }

            if (empty($factory) || empty($entityKey)) {
                continue;
            }

            $item = $factory->getItem($id);
            return $item->getData();
        }
        return [];
    }

    protected static function sendPostRequest(string $url, array $parameters = []) {
        $httpClient = static::getHttpClient();
        $httpClient->setHeader('Content-Type', 'application/json', true);
        $httpClient->setRedirect(true);
        $httpClient->post($url, json_encode($parameters));

        return $httpClient->getResult();
    }

    protected static function getHttpClient() {
        $httpClient = new \Bitrix\Main\Web\HttpClient();

        [$login, $password] = static::getAuthParams();
        if($login && $password)
            $httpClient->setAuthorization($login, $password);

        return $httpClient;
    }
}

class ShowableException extends \Exception {}