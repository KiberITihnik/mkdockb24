<?php

namespace Local\Integrations\zup;

use Bitrix\Intranet\UserAbsence;
use Bitrix\Intranet\Util;
use Bitrix\Main\ArgumentNullException;
use Bitrix\Main\ArgumentOutOfRangeException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Mail\Event;
use Bitrix\Main\ObjectException;
use Bitrix\Main\SystemException;
use Bitrix\Main\Type\Date;
use Bitrix\Main\UserTable;
use CIBlockElement;
use CIBlockPropertyEnum;
use CIBlockResult;
use CIBlockSection;
use Local\Integrations\Tools\Loggers\LogToFile;
use SoapClient;
use SoapFault;

class ZupIntegration
{
    private const WS_METOD_NAME = 'SendData';
    // private const WS_HOST_URL = 'http://rds1c.corp.uralsbyt.ru:82/zup_pap/ws/ZUP_B24'; тестовая ссылка, использовалась при разработке
    private const WS_HOST_URL = 'http://chsr-1capp:81/zup_work/ws/ZUP_B24';
    private const WS_WSDL_URL = self::WS_HOST_URL . '?wsdl';
    private const WS_LOCATION = self::WS_HOST_URL . '/' . self::WS_METOD_NAME;
    private const WS_LOGIN = 'b24';
    private const WS_PASSW = 'QPYDvfgWywnRV5ZgWNnr7pGuH';

    /** @var int Идентификатор типа отсутствия "Работа". */
    private const ABSENCE_TYPE_ID_WORK = 309;
    /** @var int Идентификатор типа отсутствия "Увольнение". */
    private const ABSENCE_TYPE_ID_DISMISSAL = 310;
    /** @var int Идентификатор типа отсутствия "Другое". */
    private const ABSENCE_TYPE_ID_OTHER = 13;
    /** @var int Идентификатор значения "Да" свойства "Интегрировано с 1С:ЗУП". */
    private const ZUP_INTEGRATION_ID_TRUE = 288;
    /** @var int Идентификатор свойства "Пользователь" инфоблока "График отсутствий". */
    private const PROPERTY_ID_USER = 1;
    /** @var int Идентификатор свойства "Тип отсутствия" инфоблока "График отсутствий". */
    private const PROPERTY_ID_ABSENCE_TYPE = 7;
    /** @var int Идентификатор свойства "Интегрировано с 1С:ЗУП" инфоблока "График отсутствий". */
    private const PROPERTY_ID_ZUP_INTEGRATION = 503;

    private Date $currentDate;
    private array $absencesTypes;
    private int $absenceIblockId;

    private LogToFile $errorsLog;
    private LogToFile $integrationLog;

    public function __construct()
    {

        $this->errorsLog = new LogToFile('/home/bitrix/www/local/log/integrations/zup/integration/integration_errors');
        $this->integrationLog = new LogToFile('/home/bitrix/www/local/log/integrations/zup/integration/integration_log');
        $this->currentDate = new Date();
    }

    /**
     * Запускает интеграцию с 1С:ЗУП
     *
     * 1. Получаем подразделения, участвующие в интеграции.
     * 2. Получаем пользователей, участвующих в интеграции, по подразделениям.
     * 3. Формируем строку запроса для отправки в 1С:ЗУП.
     * 4. Отправляем запрос в 1С:ЗУП.
     * 5. Разбираем полученный от 1С:ЗУП ответ на "Отсутствия".
     * 6. Добавляем полученные "Отсутствия" в "График отсутствий".
     *
     * @return bool
     */
    public function startIntegration(): bool
    {
        // Получаем идентификатор инфоблока "График отсутствий".
        if (!$this->setAbsenceIblockId()) return false;

        // Получаем существующие типы отсутствий.
        if (!$this->setAbsencesTypes()) return false;

        // Получаем подразделения, участвующие в интеграции.
        try {
            $integratedDepartments = $this->getIntegratedDepartments();
        } catch (SystemException $e) {
            $this->errorsLog->logData($e->getMessage());
            return false;
        }

        // Получаем пользователей, участвующих в интеграции, по подразделениям.
        try {
            $integratedUsers = $this->getIntegratedUsers($integratedDepartments);
        } catch (SystemException $e) {
            $this->errorsLog->logData($e->getMessage());
            return false;
        }
        unset($integratedDepartments);

        // Формируем строку запроса для отправки в 1С:ЗУП.
        $requestData = $this->buildRequestData($integratedUsers);
        unset($integratedUsers);
        try {
            $response = $this->sendDataToZUP($requestData);
        } catch (SoapFault $e) {
            $this->errorsLog->logData($e->getMessage());
            return false;
        }

        // Разбираем полученный от 1С:ЗУП ответ на "Отсутствия".
        try {
            if (empty($absenceParameters = $this->parsingResponse($response))) {
                return false;
            }
        } catch (SystemException $e) {
            $this->errorsLog->logData($e->getMessage());
            return false;
        }

        // Добавляем полученные "Отсутствия" в "График отсутствий".
        $this->addNewAbsence($absenceParameters);
        return true;
    }

    /**
     * @return bool
     */
    private function setAbsencesTypes(): bool
    {
        $resProperty = CIBlockPropertyEnum::GetList(['SORT' => 'ASC'], ['PROPERTY_ID' => self::PROPERTY_ID_ABSENCE_TYPE]);
        while ($arrProperty = $resProperty->Fetch()) {
            $result[$arrProperty['ID']] = mb_strtolower(trim($arrProperty['VALUE']), 'UTF-8');
        }
        if (empty($result)) {
            $this->errorsLog->logData('Пустой массив типов отсутствий.');
            return false;
        }
        $this->absencesTypes = $result;
        return true;
    }

    /**
     * Получаем и записываем в переменную идентификатор инфоблока "График отсутствий".
     *
     * @return bool
     */
    private function setAbsenceIblockId(): bool
    {
        try {
            Loader::includeModule('intranet');
        } catch (LoaderException $e) {
            $this->errorsLog->logData('При подключении модуля intranet произошла ошибка: ' . $e->getMessage());
            return false;
        }
        /*try {
            $iblockId = UserAbsence::getIblockId();
        } catch (ArgumentNullException|ArgumentOutOfRangeException $e) {
            $this->errorsLog->logData('При получении идентификатора инфоблока "График отсутствий" произошла ошибка: ' . $e->getMessage());
            return false;
        }
        if (empty($iblockId)) {
            $this->errorsLog->logData('Было получено пустое значение идентификатора инфоблока "График отсутствий"');
            return false;
        }*/
        $this->absenceIblockId = 3;
        return true;
    }

    /**
     * Возвращает массив подразделений, участвующих в интеграции.
     *
     * @return array
     * @throws SystemException
     */
    private function getIntegratedDepartments(): array
    {
        $resDepartments = CIBlockSection::GetList(['ID' => 'ASC'], ['IBLOCK_ID' => 1, 'UF_IBLOCK_1_SECTION_ZUP_INTEGRATION' => true], false, ['ID']);
        while ($arrDepartment = $resDepartments->Fetch()) {
            $result[] = $arrDepartment['ID'];
        }
        if (empty($result)) {
            throw new SystemException('Пустой массив типов подразделений, участвующих в интеграции.');
        }
        return $result;
    }

    /**
     * Возвращает массив идентификаторов пользователей, участвующих в интеграции.
     *
     * @param array $integratedDepartments
     * @return array
     * @throws SystemException
     */
    private function getIntegratedUsers(array $integratedDepartments): array
    {
        $integratedUsers = Util::getDepartmentEmployees([
            'DEPARTMENTS' => $integratedDepartments,
            'RECURSIVE' => 'N',
            'SELECT' => ['ID', 'EMAIL']
        ]);
        while ($user = $integratedUsers->fetch()) {
            if (!empty($user['EMAIL'])) {
                $result[$user['ID']] = $user['EMAIL'];
            }
        }
        if (empty($result)) {
            throw new SystemException('Пустой массив идентификаторов пользователей, участвующих в интеграции.');
        }
        return $result;
    }

    /**
     * Формирует строку запроса для 1С:ЗУП - эл. почты пользователей, участвующих
     * в интеграции. Разделитель точка с запятой.
     *
     * @param array $emails
     * @return string
     */
    private function buildRequestData(array $emails): string
    {
        $result = '';
        foreach ($emails as $email) {
            if (key($emails) == array_key_first($emails)) {
                $result .= $email;
            } else {
                $result .= ';' . $email;
            }
            next($emails);
        }
        $this->integrationLog->logData('Почты, которые будут переданы в 1С:ЗУП: ' . $result . '.');
        return $result;
    }

    /**
     * Отправляет запрос в 1С:ЗУП.
     * Запрос содержит массив ['PersEmail' => $data].
     * Где $data - строка полученная методом buildRequestData.
     *
     * @param string $data
     * @return array
     * @throws SoapFault
     */
    private function sendDataToZUP(string $data): array
    {
        $soapClient = new SoapClient(self::WS_WSDL_URL,
            [
                'location' => self::WS_LOCATION,
                'login' => self::WS_LOGIN,
                'password' => self::WS_PASSW,
                'soap_version' => SOAP_1_2,
                'cache_wsdl' => WSDL_CACHE_NONE,
                'trace' => true,
                'features' => SOAP_USE_XSI_ARRAY_TYPE
            ]
        );
        $result = $soapClient->{self::WS_METOD_NAME}(['PersEmail' => $data]);
        unset($soapClient);
        $jsonResult = $result->return;
        unset($result);
        $arDataResult = json_decode($jsonResult, true);
        $this->integrationLog->logData('Полученный из 1С:ЗУП ответ:', $arDataResult);
        return $arDataResult;
    }


    /**
     * @throws SystemException
     */
    private function parsingResponse(array $arrResponse): array
    {
        $result = [];
        $exceptionsEmails = [];
        $relevantAbsences = [];

        foreach ($arrResponse as $arrAbsence1) {
            $sameAbsences = [];
            foreach ($arrResponse as $arrAbsence2) {
                if ($arrAbsence1['PersEmail'] == $arrAbsence2['PersEmail']) {
                    $sameAbsences[] = $arrAbsence2;
                }
            }
            if (count($sameAbsences) > 1) {
                $exceptionsEmails[] = $arrAbsence1['PersEmail'];
            } else {
                $relevantAbsences[] = $arrAbsence1;
            }
        }

        if (!empty($exceptionsEmails)) {
            $this->integrationLog->logData('Почты исключения:', $exceptionsEmails);
            Event::send([
                'EVENT_NAME' => 'ZUP_INTEGRATION_EXCEPTION_EMAILS',
                'LID' => 's1',
                'C_FIELDS' => [
                    'EXCEPTION_EMAILS' => print_r($exceptionsEmails, true),
                    //'TEXT' => "В рамках интеграции с 1С:ЗУП по пользователям, указанным ниже, была получена задублированная информация.".PHP_EOL.
                    //"Отсутствия указанных пользователей необходимо обработать вручную.".PHP_EOL.print_r($exceptionsEmails, true),
                ],
            ]);
        }
        unset($exceptionsEmails);
        unset($sameAbsences);

        $relevantEmails = array_column($relevantAbsences, 'PersEmail');
        if (empty($relevantEmails)) {
            throw new SystemException('Был получен пустой массив релевантных почт.');
        }
        $resUsers = UserTable::getList(['select' => ['ID', 'EMAIL'], 'filter' => ['=ACTIVE' => true, 'EMAIL' => $relevantEmails]]);
        unset($relevantEmails);
        while ($arrUser = $resUsers->fetch()) {
            $arrUsers[$arrUser['ID']] = $arrUser['EMAIL'];
        }
        unset($resUsers);
        unset($arrUser);
        if (empty($arrUsers)) {
            throw new SystemException('Был получен пустой массив пользователей.');
        }

        foreach ($relevantAbsences as $absence) {
            if (empty($userId = array_search($absence['PersEmail'], $arrUsers))) continue;

            $absenceTypeId = $this->getAbsenceTypeId(mb_strtolower(trim($absence['Absence']), 'UTF-8'));
            if ($absenceTypeId == self::ABSENCE_TYPE_ID_DISMISSAL) continue;

            if (!empty($absence['StartDate'])) {
                try {
                    $startDate = new Date($absence['StartDate']);
                } catch (ObjectException $e) {
                    $this->errorsLog->logData($e->getMessage());
                    continue;
                }
            } else {
                if ($absenceTypeId == self::ABSENCE_TYPE_ID_WORK) {
                    $startDate = null;
                } else {
                    continue;
                }
            }

            if (!empty($absence['PlanEndDate'])) {
                try {
                    $planEndDate = new Date($absence['PlanEndDate']);
                } catch (ObjectException $e) {
                    $this->errorsLog->logData($e->getMessage());
                    continue;
                }
            } else {
                if ($absenceTypeId == self::ABSENCE_TYPE_ID_WORK) {
                    $planEndDate = null;
                } else {
                    continue;
                }
            }

            $result[] = ['name' => $absence['Absence'],'userID' => $userId, 'startDate' => $startDate, 'planEndDate' => $planEndDate, 'absence' => $absenceTypeId];
        }
        return $result;
    }

    /**
     * Возвращает идентификатор типа отсутствия по его названию.
     * Если тип отсутствия по названию найти не удалось, то
     * возвращает self::ABSENCE_TYPE_ID_OTHER.
     *
     * @param string $absenceName
     * @return int
     */
    private function getAbsenceTypeId(string $absenceName): int
    {
        $result = array_search($absenceName, $this->absencesTypes);
        if (empty($result)) $result = self::ABSENCE_TYPE_ID_OTHER;
        return $result;
    }

    private function addNewAbsence(array $parameterSet): void
    {
        $absence = new CIBlockElement();

        foreach ($parameterSet as $parameters) {
            if ($this->doesSuchAbsenceAlreadyExist($parameters)) {
                $this->errorsLog->logData('Отсутствие пользователя ' . $parameters['userID'] . ' с датой окончания ' . $parameters['planEndDate']->format('d.m.Y') . ' и типом ' . $parameters['absence'] . ' уже существует.');
                continue;
            }
            if ($this->isActualAbsence($parameters)) {
                $resCurrentAbsences = $this->getCurrentAbsencesByUserId($parameters['userID']);
                while ($arrCurrentAbsence = $resCurrentAbsences->Fetch()) {
                    try {
                        $dateActiveFrom = new Date($arrCurrentAbsence['DATE_ACTIVE_FROM']);
                    } catch (ObjectException $e) {
                        $this->errorsLog->logData($e->getMessage());
                        continue;
                    }
                    $yesterdayDate = $this->currentDate->add('-1d');
                    if (strtotime($dateActiveFrom->format('d.m.Y')) >= strtotime($yesterdayDate->format('d.m.Y'))) {
                        $deleteResult = $absence->Delete($arrCurrentAbsence['ID']);
                        if (!$deleteResult) {
                            $this->errorsLog->logData('Не удалось удалить отсутствие с ID: ' . $arrCurrentAbsence['ID'] . '.');
                        }
                    } else {
                        $updateResult = $absence->Update($arrCurrentAbsence['ID'], ['ACTIVE_FROM' => $dateActiveFrom, 'ACTIVE_TO' => $yesterdayDate]);
                        if (!$updateResult) {
                            $this->errorsLog->logData('Не удалось обновить отсутствие с ID: ' . $arrCurrentAbsence['ID'] . '.');
                        }
                    }
                    unset($yesterdayDate);
                }
                if ($parameters['absence'] != self::ABSENCE_TYPE_ID_WORK) {
                    if ($newAbsenceID = $absence->Add([
                        'IBLOCK_ID' => $this->absenceIblockId,
                        'PROPERTY_VALUES' =>
                            [
                                self::PROPERTY_ID_USER => $parameters['userID'],
                                self::PROPERTY_ID_ABSENCE_TYPE => $parameters['absence'],
                                self::PROPERTY_ID_ZUP_INTEGRATION => self::ZUP_INTEGRATION_ID_TRUE
                            ],
                        'NAME' => $parameters['name'],
                        'ACTIVE_FROM' => $parameters['startDate'],
                        'ACTIVE_TO' => $parameters['planEndDate']
                    ])) {
                        $this->integrationLog->logData('ID нового отсутствия: ' . $newAbsenceID . '.');
                    } else {
                        $this->errorsLog->logData('Ошибка при добавлении отсутствия: ' . $absence->LAST_ERROR);
                    }

                }
            } else {
                $this->errorsLog->logData('Отсутствие пользователя ' . $parameters['userID'] . ' с датой окончания ' . $parameters['planEndDate'] . ' и типом ' . $parameters['absence'] . ' неактуально.');
            }
        }
    }

    /**
     * Возвращает true, если в графике отсутствий существует похожее
     * отсутствие.
     *
     * @param $params
     * @return bool
     */
    private function doesSuchAbsenceAlreadyExist($params): bool
    {
        if (
            empty($params['startDate']) ||
            empty($params['planEndDate']) ||
            empty($params['userID']) ||
            empty($params['absence']) ||
            $params['absence'] == self::ABSENCE_TYPE_ID_WORK
        ) {
            return false;
        }
        $absenceList = CIBlockElement::GetList(
            [
                'ID' => 'DESC'
            ],
            [
                'IBLOCK_ID' => $this->absenceIblockId,
                'DATE_ACTIVE_FROM' => $params['startDate']->format('d.m.Y'),
                'DATE_ACTIVE_TO' => $params['planEndDate']->format('d.m.Y'),
                'PROPERTY_' . self::PROPERTY_ID_USER => $params['userID'],
                'PROPERTY_' . self::PROPERTY_ID_ABSENCE_TYPE => $params['absence'],
                'PROPERTY_' . self::PROPERTY_ID_ZUP_INTEGRATION => self::ZUP_INTEGRATION_ID_TRUE
            ], false, false, ['ID']);
        if ($absenceList->Fetch()) {
            return true;
        } else {
            return false;
        }
    }

    private function getCurrentAbsencesByUserId(int $userId): CIBlockResult|int
    {
        return CIBlockElement::GetList(
            [
                'ID' => 'DESC'
            ],
            [
                '=IBLOCK_ID' => $this->absenceIblockId,
                '=PROPERTY_' . self::PROPERTY_ID_USER => $userId,
                '=PROPERTY_' . self::PROPERTY_ID_ZUP_INTEGRATION => self::ZUP_INTEGRATION_ID_TRUE,
                '>=DATE_ACTIVE_TO' => $this->currentDate->format('d.m.Y'),
                '<=DATE_ACTIVE_FROM' => $this->currentDate->format('d.m.Y')
            ],
            false,
            false,
            ['ID', 'DATE_ACTIVE_TO', 'DATE_ACTIVE_FROM']
        );
    }

    private function isActualAbsence($parameters): bool
    {
        if ($parameters['absence'] == self::ABSENCE_TYPE_ID_WORK || $parameters['absence'] == self::ABSENCE_TYPE_ID_DISMISSAL) {
            return true;
        } elseif (empty($parameters['planEndDate']) || empty($parameters['startDate'])) {
            return false;
        }

        if (
            strtotime($this->currentDate->format('d.m.Y')) <= strtotime($parameters['planEndDate']->format('d.m.Y'))
            &&
            strtotime($this->currentDate->format('d.m.Y')) >= strtotime($parameters['startDate']->format('d.m.Y'))
        ) {
            return true;
        } else {
            return false;
        }
    }
}