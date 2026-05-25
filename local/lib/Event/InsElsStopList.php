<?php

namespace Lib\Event;

use Bitrix\Crm\Service\Container;
use Bitrix\Iblock\Iblock;
use Bitrix\Main\Application;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use CCrmOwnerType;
use Exception;

class InsElsStopList
{
    /** @var string Содержит экземпляр Oracle для подключения */
    private const CONN_STRING = '10.88.66.10:1521/dbia.ad.uralsbyt.ru';
    /** @var string Имя пользователя Oracle */
    private const USERNAME = 'sm_sdz';
    /** @var string Пароль пользователя Oracle */
    private const PASSWORD = 'smart_dz_74';
    /** @var string Имя хранимой процедуры */
    private const STORED_PROCEDURE = 'INS_ELS_STOP_LIST';

    /** @var int[] Используемые коды услуг */
    private const REQUIRED_SERVICE_CODES = [
        120, // ЭЭ ФЛ
        121 // ТЭ ФЛ
    ];
    /** @var int ID универсального списка "Тема обращения" */
    public const DEAL_THEMES_LIST_ID = 55;
    private const INFO_MESSAGE_LEVEL = 0;
    private const ERROR_MESSAGE_LEVEL = 1;

    /** @var string Путь до директории с логами */
    private static string $logDirectory;
    /** @var string Путь до файла с логом выполнения скрипта */
    private static string $logFilePath;
    /** @var string Описание ошибки при выполнении процедуры */
    public static string $procedureErrorMessage;
    /** @var int ID текущего обращения */
    private static int $dealId;

    public static function handleOnAfterCrmDealAdd(array &$fields): bool
    {
        self::$dealId = $fields['ID'];

        if ($fields['CATEGORY_ID'] != 0) {
            return true;
        }

        if (!self::prepareLogDirectory()) {
            return true;
        }

        self::logMessage(self::INFO_MESSAGE_LEVEL, '----- Обращение #' . self::$dealId . ' -----', false);

        if (!self::checkProdServer()) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Скрипт запущен не на продуктивном сервере.', true);
            return true;
        }

        if (empty($companyId = $fields['COMPANY_ID'])) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Пустой ID компании в обращении.', true);
            return true;
        }
        try {
            $udzCategoryId = self::getUdzCategoryId(intval($fields['UF_CRM_THEME_OBRASHCHENIYA']));
        } catch (Exception $e) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, $e->getMessage(), true);
            return true;
        }

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Не удалось получить фабрику компании.', true);
            return true;
        }

        $companyData = $companyFactory->getItem($companyId, ['UF_CRM_1614705167584', 'PARENT_ID_136']);
        if (empty($companyData)) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Не удалось получить объект по его ID: ' . $companyId . '.', true);
            return true;
        }

        try {
            $serviceCode = $companyData->get('UF_CRM_1614705167584');
        } catch (ArgumentException $e) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, $e->getMessage(), true);
            return true;
        }
        if (!in_array($serviceCode, self::REQUIRED_SERVICE_CODES)) {
            return true;
        }
        if (empty($elsId = $companyData['PARENT_ID_136'])) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Пустой ЕЛС (СП) в компании [' . $companyId . '].', true);
            return true;
        }

        $elsFactory = Container::getInstance()->getFactory(136);
        if (empty($elsFactory)) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Ошибка! Не удалось получить фабрику ЕЛС.', true);
            return true;
        }

        $elsItem = $elsFactory->getItem($elsId, ['TITLE']);
        if (empty($elsItem)) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Не удалось получить ЕЛС (СП) по ID: ' . $elsId . '.', true);
            return true;
        }
        $els = $elsItem->getTitle();
        if (empty($els)) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Получен пустой номер ЕЛС по ID: ' . $elsId . '.', true);
            return true;
        }

        self::logMessage(self::INFO_MESSAGE_LEVEL, 'Данные для отправки в стоп-лист УДЗ: ' . print_r(['ID обращения' => $fields['ID'], 'ЕЛС' => $els, 'ID категории УДЗ' => $udzCategoryId, 'Дата' => date('Y-m-d')], true), false);

        try {
            $result = self::beginProcedure($els, $udzCategoryId, date('Y-m-d'));
        } catch (Exception $e) {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, $e->getMessage(), true);
            return true;
        }

        if ($result) {
            self::logMessage(self::INFO_MESSAGE_LEVEL, 'Процедура успешно выполнена.', true);
        } else {
            self::logMessage(self::ERROR_MESSAGE_LEVEL, 'Ошибка при выполнении процедуры: ' . self::$procedureErrorMessage, true);
        }

        return true;
    }

    /**
     * Проверяет, что скрипт выполняется на промышленном сервере.
     * @return bool
     */
    private static function checkProdServer(): bool
    {
        $httpHost = Application::getInstance()->getContext()->getServer()->getHttpHost();
        if (empty($httpHost)) {
            if ($_SERVER['HOSTNAME'] === 'bitrix') {
                return true;
            } else {
                return false;
            }
        } elseif (str_contains($httpHost, 'intranet.uralsbyt.ru')) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Возвращает ID категории УДЗ по идентификатору темы обращения Битрикс24.
     * @param int $themeId
     * @return int
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private static function getUdzCategoryId(int $themeId): int
    {
        Loader::requireModule('iblock');

        $objIblock = Iblock::wakeUp(self::DEAL_THEMES_LIST_ID);
        $elementData = $objIblock->getEntityDataClass()::getRow(
            [
                'filter' => ['=ID' => $themeId],
                'select' => ['UDZ_CATEGORY_ID_' => 'UDZ_CATEGORY_ID']
            ]
        );
        if (empty($elementData['UDZ_CATEGORY_ID_VALUE'])) throw new SystemException('Не найден ID категории УДЗ для темы обращения');

        return $elementData['UDZ_CATEGORY_ID_VALUE'];
    }

    /**
     * Выполняет процедуру в УДЗ.
     * @param string $els
     * @param int $elsType
     * @param string $dateBeg
     * @return bool
     * @throws Exception
     */
    private static function beginProcedure(string $els, int $elsType, string $dateBeg): bool
    {
        self::$procedureErrorMessage = '';

        // Подключение к базе данных Oracle
        $objConnection = oci_connect(self::USERNAME, self::PASSWORD, self::CONN_STRING);

        if (!$objConnection) {
            $e = oci_error();
            throw new Exception(htmlentities($e['message'], ENT_QUOTES));
        }

        // Подготовка вызова процедуры
        $statementId = oci_parse($objConnection, "BEGIN " . self::STORED_PROCEDURE . "(:paramEls, :paramElsType, TO_DATE('$dateBeg', 'YYYY-MM-DD')); END;");
        if (!$statementId) {
            $e = oci_error($objConnection);
            throw new Exception(htmlentities($e['message'], ENT_QUOTES));
        }

        // Привязка параметров
        oci_bind_by_name($statementId, ':paramEls', $els);
        oci_bind_by_name($statementId, ':paramElsType', $elsType);

        // Выполнение процедуры
        $result = oci_execute($statementId);

        if (!$result) {
            $e = oci_error($statementId);
            self::$procedureErrorMessage = htmlentities($e['message'], ENT_QUOTES);
        }

        oci_free_statement($statementId);
        oci_close($objConnection);

        return $result;
    }

    /**
     * Проверяет, существует ли директория для логов
     * и если нет, создаёт её.
     * @return bool
     */
    private static function prepareLogDirectory(): bool
    {
        self::$logDirectory = '/home/bitrix/www/local/log/services/ins_els_stop_list/' . date('Y') . '/' . date('m') . '/' . date('d');
        self::$logFilePath = self::$logDirectory . '/execution.log';

        if (!is_dir(self::$logDirectory)) {
            if (mkdir(self::$logDirectory, 0755, true)) {
                file_put_contents(self::$logFilePath, '[' . date('D, d M Y H:i:s') . '] Папка "' . self::$logDirectory . '" успешно создана.' . PHP_EOL, FILE_APPEND);
                return true;
            } else {
                return false;
            }
        } else {
            return true;
        }
    }

    /**
     * @param int $level
     * @param string $message
     * @param bool $end
     * @return void
     */
    private static function logMessage(int $level, string $message, bool $end): void
    {
        $levelText = '';
        if ($level === self::INFO_MESSAGE_LEVEL) {
            $levelText = '[INFO] ';
        }
        if ($level === self::ERROR_MESSAGE_LEVEL) {
            $levelText = '[ERROR] ';
        }

        $message = '[' . date('D, d M Y H:i:s') . '] ' . $levelText . $message;
        file_put_contents(self::$logFilePath, $message . PHP_EOL, FILE_APPEND);
        if ($end) {
            file_put_contents(self::$logFilePath, '[' . date('D, d M Y H:i:s') . '] [INFO] ----- Обращение #' . self::$dealId . ' -----' . PHP_EOL . PHP_EOL, FILE_APPEND);
        }
    }
}
