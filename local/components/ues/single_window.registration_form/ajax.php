<?php

use Bitrix\Crm\Service\Container;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\Application;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Data\ManagedCache;
use Bitrix\Main\DB\SqlQueryException;
use Bitrix\Main\Engine\Response\AjaxJson;
use Bitrix\Main\IO\File;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Request;
use Bitrix\Main\Loader;
use Bitrix\Main\Engine\Controller;
use Local\Tools\WebService\CurlWebService;
use Bitrix\Crm\Field;
use Bitrix\Main\UI\FileInput;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

require_once(Application::getDocumentRoot() . '/local/components/ues/single_window.registration_form/logger.php');

class SingleWindowRegistrationFormAjaxController extends Controller
{
    /** @var string Код услуги */
    private const SERVICE_CODE_FIELD_NAME = 'UF_CRM_1614705167584';
    /** @var string Документы к обращению */
    private const DOCUMENTS_FOR_DEAL_FIELD_NAME = 'UF_CRM_1615486334735';
    private const ELS_ENTITY_TYPE_ID = 136;
    /** @var int[] ID групп тем для ФЛ. */
    private const NP_GROUP_IDS = [
        3098630, // ФЛ Общее
        3098631, // ФЛ Взыскание
        3098632, // ФЛ Дог-Расч
        3098633, // ФЛ Оплата, Долг
        3098634, // ФЛ Энергоучет
    ];
    /** @var int[] ID групп тем для ЮЛ. */
    private const LE_GROUP_IDS = [
        3439061, // ЮЛ Энергоучет
        3439060, // ЮЛ Оплата, Долг, Пени
        3439059, // ЮЛ Общее
        3439058, // ЮЛ Дог-Расч
        3439057, // ЮЛ Взыскание
    ];
    /** @var int[] ID групп тем для услуг. */
    private const SE_GROUP_IDS = [
        3520774, // Поверка
    ];
    private const FILE_INPUT_NAME = 'FILES[n#IND#]';
    /** @var int ID Highload-блока "Верификация номера телефона". */
    private const VERIFICATION_HL_BLOCK_ID = 5;

    /**
     * @throws LoaderException
     */
    public function __construct(Request $request = null)
    {
        parent::__construct($request);

        Loader::includeModule('iblock');
        Loader::includeModule('crm');
        Loader::includeModule('highloadblock');
    }

    private function summarizeFormData(array $formData): array
    {
        return [
            'theme_group' => $formData['theme-group'] ?? null,
            'theme' => $formData['theme'] ?? null,
            'principals_count' => is_array($formData['principals'] ?? null) ? count($formData['principals']) : 0,
            'contact_persons_count' => is_array($formData['contact-person-ids'] ?? null) ? count($formData['contact-person-ids']) : 0,
            'has_response_method' => !empty($formData['response-method']),
            'has_additional_themes' => !empty($formData['additional-themes']),
            'has_avelana_request_id' => !empty($formData['avelana-request-id']),
            'avelana_channel_id' => $formData['avelana-channel-id'] ?? null,
            'FILES' => $formData['FILES'] ?? [],
        ];
    }

    /**
     * Возвращает HTML блока Bitrix FileInput с уже предзагруженными файлами.
     *
     * @param array $fileIds
     * @return AjaxJson
     */
    public function renderFileInputAction(array $fileIds = []): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in renderFileInputAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        $normalizedFileIds = array_values(array_filter(array_map('intval', $fileIds), static function ($fileId) {
            return $fileId > 0;
        }));

        SingleWindowRegistrationFormLogger::debug('files', 'renderFileInputAction called', [
            'input_count' => count($fileIds),
            'normalized_count' => count($normalizedFileIds),
        ]);

        SingleWindowRegistrationFormLogger::info('files', 'File input HTML rendered', [
            'preloaded_files_count' => count($normalizedFileIds),
        ]);

        return AjaxJson::createSuccess([
            'html' => $this->renderFileInputHtml($this->buildPreloadedFiles($normalizedFileIds)),
        ]);
    }

    /**
     * Преобразует массив [123, 456] в формат,
     * который понимает FileInput::show():
     * [
     *   'FILES[k0]' => 123,
     *   'FILES[k1]' => 456,
     * ]
     *
     * @param array $fileIds
     * @return array
     */
    private function buildPreloadedFiles(array $fileIds): array
    {
        $result = [];

        foreach ($fileIds as $index => $fileId) {
            $result['FILES[k' . $index . ']'] = $fileId;
        }

        return $result;
    }

    /**
     * Серверный рендер HTML для блока загрузки файлов.
     *
     * @param array $preloadedFiles
     * @return string
     */
    private function renderFileInputHtml(array $preloadedFiles = []): string
    {
        return FileInput::createInstance([
            'name' => self::FILE_INPUT_NAME,
            'description' => true,
            'upload' => true,
            'medialib' => true,
            'fileDialog' => true,
            'cloud' => true,
            'delete' => true,
            'edit' => true,
        ])->show($preloadedFiles);
    }

    public function getThemesByGroupIdAction($groupId): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getThemesByGroupIdAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        SingleWindowRegistrationFormLogger::debug('component', 'getThemesByGroupIdAction started', [
            'group_id' => $groupId,
        ]);

        if (empty($groupId)) return AjaxJson::createError(null, 'Идентификатор группы тем не может быть пустым');

        $themes = CIBlockElement::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 55, 'PROPERTY_GRUPPA_TEM' => $groupId, 'PROPERTY_AKTUALNOST' => 151], false, false, ['ID', 'NAME']);
        $result = [];
        while ($theme = $themes->Fetch()) {
            $result[] = [
                'id' => $theme['ID'],
                'name' => $theme['NAME'],
            ];
        }

        if (empty($result)) {
            SingleWindowRegistrationFormLogger::warning('component', 'No themes found for group', [
                'group_id' => $groupId,
            ]);
        } else {
            SingleWindowRegistrationFormLogger::info('component', 'Themes loaded by group', [
                'group_id' => $groupId,
                'count' => count($result),
            ]);
        }

        return AjaxJson::createSuccess($result);
    }

    /**
     * @param string $objectNumber
     * @param string $objectType
     * @return AjaxJson
     */
    public function getServiceCodesAction(string $objectNumber, string $objectType): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getServiceCodesAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (empty($objectNumber)) return AjaxJson::createError(null, 'Номер объекта Avelana не может быть пустым.');
        if (empty($objectType)) return AjaxJson::createError(null, 'Тип объекта Avelana не может быть пустым.');

        SingleWindowRegistrationFormLogger::debug('service_codes', 'getServiceCodesAction started', [
            'object_number' => $objectNumber,
            'object_type' => $objectType,
        ]);

        switch ($objectType) {
            case 'ЕЛС':
                try {
                    $serviceCodes = $this->getObjectByEls($objectNumber);
                } catch (Exception $e) {
                    SingleWindowRegistrationFormLogger::exception('service_codes', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'resolver' => 'getObjectByEls',
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }
                break;
            case 'ID':
                try {
                    $serviceCodes = $this->getObjectById($objectNumber);
                } catch (Exception $e) {
                    SingleWindowRegistrationFormLogger::exception('service_codes', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'resolver' => 'getObjectById',
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }
                break;
            case 'Номер договора':
                try {
                    $serviceCodes = $this->getObjectByContractNumber($objectNumber);
                } catch (Exception $e) {
                    SingleWindowRegistrationFormLogger::exception('service_codes', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'resolver' => 'getObjectByContractNumber',
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }
                break;
            case 'ЛС':
                try {
                    $serviceCodes = $this->getObjectByPersonalAccountNumber($objectNumber);
                } catch (Exception $e) {
                    SingleWindowRegistrationFormLogger::exception('service_codes', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'resolver' => 'getObjectByPersonalAccountNumber',
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }
                break;
            default:
                return AjaxJson::createError(null, 'Получен некорректный тип объекта Avelana: ' . $objectType . '.');
        }

        SingleWindowRegistrationFormLogger::info('service_codes', 'Service codes loaded', [
            'object_number' => $objectNumber,
            'object_type' => $objectType,
            'count' => count($serviceCodes),
        ]);
        return AjaxJson::createSuccess($serviceCodes);
    }

    /**
     * @param int $elsNumber
     * @return array
     * @throws Exception
     */
    private function getObjectByEls(int $elsNumber): array
    {
        SingleWindowRegistrationFormLogger::debug('service_codes', 'getObjectByEls started', [
            'els_number' => $elsNumber,
        ]);

        $elsFactory = Container::getInstance()->getFactory(self::ELS_ENTITY_TYPE_ID);
        if (empty($elsFactory)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get ELS factory', [
                'els_number' => $elsNumber,
            ]);
            throw new Exception('Не удалось получить фабрику ЕЛС (СП).');
        }

        $elsItem = $elsFactory->getItems(['order' => ['ID' => 'ASC'], 'filter' => ['TITLE' => $elsNumber], 'select' => ['ID'], 'limit' => 1])[0];
        unset($elsFactory);

        if (!empty($elsItem)) {
            $elsId = $elsItem->getId();
            unset($elsItem);
        } else {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to find ELS by number', [
                'els_number' => $elsNumber,
            ]);
            throw new Exception('Не удалось найти ЕЛС по номеру: ' . $elsNumber . '.');
        }

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get company factory', [
                'els_number' => $elsNumber,
            ]);
            throw new Exception('Не удалось получить фабрику компании.');
        }

        $companyItems = $companyFactory->getItems(['order' => ['ID' => 'ASC'], 'filter' => ['PARENT_ID_' . self::ELS_ENTITY_TYPE_ID => $elsId], 'select' => ['ID', self::SERVICE_CODE_FIELD_NAME]]);
        unset($companyFactory);

        $serviceCodeIds = [];
        foreach ($companyItems as $companyItem) {
            $serviceCodeIds[$companyItem->get(self::SERVICE_CODE_FIELD_NAME)] = $companyItem->getId();
        }
        unset($companyItems);

        if (empty($serviceCodeIds)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get service code IDs by ELS ID', [
                'els_number' => $elsNumber,
            ]);
            throw new Exception('Не удалось получить ID кодов услуг с помощью ЕЛС ID: ' . $elsId . '.');
        }

        $serviceCodes = [];
        $userFieldEnums = CUserFieldEnum::GetList(['ID' => 'ASC'], ['ID' => array_keys($serviceCodeIds)]);
        while ($userFieldEnum = $userFieldEnums->Fetch()) {
            $serviceCodes[] = [
                'id' => $userFieldEnum['ID'],
                'name' => $userFieldEnum['VALUE'],
                'company' => $serviceCodeIds[$userFieldEnum['ID']]
            ];
        }

        SingleWindowRegistrationFormLogger::info('service_codes', 'getObjectByEls finished', [
            'els_number' => $elsNumber,
            'count' => count($serviceCodes),
        ]);

        return $serviceCodes;
    }

    /**
     * @param int $id
     * @return array
     * @throws Exception
     */
    private function getObjectById(int $id): array
    {
        SingleWindowRegistrationFormLogger::debug('service_codes', 'getObjectById started', [
            'object_id' => $id,
        ]);

        if ($id === 2054455) {
            SingleWindowRegistrationFormLogger::info('service_codes', 'Special object ID mapping used', [
                'object_id' => $id,
            ]);
            return [
                [
                    'id' => 119,
                    'name' => 'ЭЭ ЮЛ',
                    'company' => 2054455
                ],
                [
                    'id' => 122,
                    'name' => 'ТЭ ЮЛ',
                    'company' => 2054460
                ],
                [
                    'id' => 123,
                    'name' => 'НЭСК',
                    'company' => 2266565
                ]
            ];
        }

        if ($id === 2054454) {
            SingleWindowRegistrationFormLogger::info('service_codes', 'Special object ID mapping used', [
                'object_id' => $id,
            ]);
            return [
                [
                    'id' => 120,
                    'name' => 'ЭЭ ФЛ',
                    'company' => 2054454
                ],
                [
                    'id' => 121,
                    'name' => 'ТЭ ФЛ',
                    'company' => 2054459
                ],
                [
                    'id' => 725,
                    'name' => 'МУП КС(Отопление,ГВС)',
                    'company' => 2442177
                ],
                [
                    'id' => 717,
                    'name' => 'МУП Водоканал ВГО(ХВС,Водоотведение)',
                    'company' => 2409222
                ],
                [
                    'id' => 1307,
                    'name' => 'МУП Водоканал-Коркино (ХВС,ВО)',
                    'company' => 2717807
                ],
                [
                    'id' => 629,
                    'name' => 'ХВС РВС',
                    'company' => 2219591
                ],
                [
                    'id' => 696,
                    'name' => 'ООО КИТ',
                    'company' => 2377888
                ],
                [
                    'id' => 692,
                    'name' => 'ЖКХ ЛГО',
                    'company' => 2348905
                ],
                [
                    'id' => 721,
                    'name' => 'МУП Балык(ХВС,Водоотведение,ЖБО,ТЭ)',
                    'company' => 2435980
                ],
                [
                    'id' => 1088,
                    'name' => 'Партнер (ХВС, Водоснабжение, ЖБО)',
                    'company' => 2529592
                ],
                [
                    'id' => 1211,
                    'name' => 'УК-5 КГО (Содержание жилья и т.п.)',
                    'company' => 2637741
                ],
                [
                    'id' => 1207,
                    'name' => 'ЖУК КГО (Содержание жилья и т.п.)',
                    'company' => 2637737
                ],
                [
                    'id' => 1209,
                    'name' => 'УК-10 КОПЕЙСК-ЦЕНТР (Содержание жилья и т.п.)',
                    'company' => 2637739
                ],
                [
                    'id' => 676,
                    'name' => 'КАС ЖКХ',
                    'company' => 2299142
                ],
                [
                    'id' => 713,
                    'name' => 'КУМИ АМР–(Соц.найм Аша)',
                    'company' => 2403794
                ],
                [
                    'id' => 1089,
                    'name' => 'Новое ЖКХ (Содержание и ремонт)',
                    'company' => 2529593
                ],
                [
                    'id' => 844,
                    'name' => 'ООО Партнёр-Газ',
                    'company' => 2510587
                ],
                [
                    'id' => 1301,
                    'name' => 'Сервисная компания (Отопление)',
                    'company' => 2697343
                ],
                [
                    'id' => 709,
                    'name' => 'УИЗП КМР (Соц.найм Карталы)',
                    'company' => 2392354
                ],
                [
                    'id' => 732,
                    'name' => 'УК Забота(Содержание и ремонт ОИ)',
                    'company' => 2479051
                ],
                [
                    'id' => 1311,
                    'name' => 'УК Скаут (Комплексное обслуживание)',
                    'company' => 2802941
                ],
                [
                    'id' => 1443,
                    'name' => 'МУП ДолгодеревенскоеВиВ (ХВС,ВО)',
                    'company' => 2828311
                ],
            ];
        }

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get company factory', [
                'object_id' => $id,
            ]);
            throw new Exception('Не удалось получить фабрику компании.');
        }

        $companyItems = $companyFactory->getItems(['order' => ['ID' => 'ASC'], 'filter' => ['=ID' => $id], 'select' => ['ID', self::SERVICE_CODE_FIELD_NAME], 'limit' => 1]);
        unset($companyFactory);

        $serviceCodeIds = [];
        foreach ($companyItems as $companyItem) {
            $serviceCodeIds[$companyItem->get(self::SERVICE_CODE_FIELD_NAME)] = $companyItem->getId();
        }
        unset($companyItems);

        if (empty($serviceCodeIds)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get service code IDs by object ID', [
                'object_id' => $id,
            ]);
            throw new Exception('Не удалось получить ID кодов услуг по ID объекта: ' . $id . '.');
        }

        $serviceCodes = [];
        $userFieldEnums = CUserFieldEnum::GetList(['ID' => 'ASC'], ['ID' => array_keys($serviceCodeIds)]);
        while ($userFieldEnum = $userFieldEnums->Fetch()) {
            $serviceCodes[] = [
                'id' => $userFieldEnum['ID'],
                'name' => $userFieldEnum['VALUE'],
                'company' => $serviceCodeIds[$userFieldEnum['ID']]
            ];
        }

        SingleWindowRegistrationFormLogger::info('service_codes', 'getObjectById finished', [
            'object_id' => $id,
            'count' => count($serviceCodes),
        ]);
        return $serviceCodes;
    }

    /**
     * @param string $contractNumber
     * @return array
     * @throws Exception
     */
    private function getObjectByContractNumber(string $contractNumber): array
    {
        SingleWindowRegistrationFormLogger::debug('service_codes', 'getObjectByContractNumber started', [
            'contract_number' => $contractNumber,
        ]);

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get company factory', [
                'contract_number' => $contractNumber,
            ]);
            throw new Exception('Не удалось получить фабрику компании.');
        }

        $companyItems = $companyFactory->getItems([
            'order' => ['ID' => 'ASC'],
            'filter' => ['=UF_CRM_1614707290191' => $contractNumber],
            'select' => ['ID', self::SERVICE_CODE_FIELD_NAME],
            'limit' => 1
        ]);
        unset($companyFactory);

        $serviceCodeIds = [];
        foreach ($companyItems as $companyItem) {
            $serviceCodeIds[$companyItem->get(self::SERVICE_CODE_FIELD_NAME)] = $companyItem->getId();
        }
        unset($companyItems);

        if (empty($serviceCodeIds)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to resolve service codes by contract number', [
                'contract_number' => $contractNumber,
            ]);
            throw new Exception('Не удалось получить ID кодов услуг по номеру договора: ' . $contractNumber . '.');
        }

        $serviceCodes = [];
        $userFieldEnums = CUserFieldEnum::GetList(['ID' => 'ASC'], ['ID' => array_keys($serviceCodeIds)]);
        while ($userFieldEnum = $userFieldEnums->Fetch()) {
            $serviceCodes[] = [
                'id' => $userFieldEnum['ID'],
                'name' => $userFieldEnum['VALUE'],
                'company' => $serviceCodeIds[$userFieldEnum['ID']]
            ];
        }

        SingleWindowRegistrationFormLogger::info('service_codes', 'getObjectByContractNumber finished', [
            'contract_number' => $contractNumber,
            'count' => count($serviceCodes),
        ]);
        return $serviceCodes;
    }

    /**
     * @param string $personalAccountNumber
     * @return array
     * @throws Exception
     */
    private function getObjectByPersonalAccountNumber(string $personalAccountNumber): array
    {
        SingleWindowRegistrationFormLogger::debug('service_codes', 'getObjectByPersonalAccountNumber started', [
            'personal_account_number' => $personalAccountNumber,
        ]);

        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to get company factory', [
                'personal_account_number' => $personalAccountNumber,
            ]);
            throw new Exception('Не удалось получить фабрику компании.');
        }

        $companyItems = $companyFactory->getItems([
            'order' => ['ID' => 'ASC'],
            'filter' => ['=UF_CRM_1613818666735' => $personalAccountNumber],
            'select' => ['ID', self::SERVICE_CODE_FIELD_NAME],
            'limit' => 1
        ]);
        unset($companyFactory);

        $serviceCodeIds = [];
        foreach ($companyItems as $companyItem) {
            $serviceCodeIds[$companyItem->get(self::SERVICE_CODE_FIELD_NAME)] = $companyItem->getId();
        }
        unset($companyItems);

        if (empty($serviceCodeIds)) {
            SingleWindowRegistrationFormLogger::error('service_codes', 'Failed to resolve service codes by personal account number', [
                'personal_account_number' => $personalAccountNumber,
            ]);
            throw new Exception('Не удалось получить ID кодов услуг по ЛС: ' . $personalAccountNumber . '.');
        }

        $serviceCodes = [];
        $userFieldEnums = CUserFieldEnum::GetList(['ID' => 'ASC'], ['ID' => array_keys($serviceCodeIds)]);
        while ($userFieldEnum = $userFieldEnums->Fetch()) {
            $serviceCodes[] = [
                'id' => $userFieldEnum['ID'],
                'name' => $userFieldEnum['VALUE'],
                'company' => $serviceCodeIds[$userFieldEnum['ID']]
            ];
        }

        SingleWindowRegistrationFormLogger::info('service_codes', 'getObjectByPersonalAccountNumber finished', [
            'personal_account_number' => $personalAccountNumber,
            'count' => count($serviceCodes),
        ]);
        return $serviceCodes;
    }

    /**
     * @param string $pathToFile
     * @return AjaxJson
     */
    public function getFileImageByPathAction(string $pathToFile): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getFileImageByPathAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (extension_loaded('imagick') === false) {
            SingleWindowRegistrationFormLogger::warning('files', 'Imagick extension is not loaded in getFileImageByPathAction');
            return AjaxJson::createError();
        }

        SingleWindowRegistrationFormLogger::debug('files', 'getFileImageByPathAction started', [
            'path_to_file' => $pathToFile,
        ]);

        try {
            $imagick = new Imagick('/home/bitrix/.bx_temp/siteadmin' . $pathToFile);
            $imagick->setFormat('png');
            $imageBlob = $imagick->getImageBlob();
            $imageHeight = $imagick->getImageHeight();
            $imageWidth = $imagick->getImageWidth();
        } catch (ImagickException $e) {
            SingleWindowRegistrationFormLogger::exception('files', $e, [
                'path_to_file' => $pathToFile,
            ]);
            return AjaxJson::createError(null, $e->getMessage());
        }

        SingleWindowRegistrationFormLogger::info('files', 'File preview generated', [
            'path_to_file' => $pathToFile,
            'width' => $imageWidth,
            'height' => $imageHeight,
        ]);

        return AjaxJson::createSuccess(
            [
                'image' => base64_encode($imageBlob),
                'size' => [
                    'height' => $imageHeight,
                    'width' => $imageWidth
                ]
            ]
        );
    }

    public function renameUploadedFileAction($fileId, $newFileName): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in renameUploadedFileAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        $fileId = (int)$fileId;
        $newFileName = trim((string)$newFileName);

        if ($fileId <= 0 || $newFileName === '') {
            SingleWindowRegistrationFormLogger::warning('files', 'Invalid rename parameters', [
                'file_id' => $fileId,
                'new_name' => $newFileName,
            ]);
            return AjaxJson::createError(null, 'Некорректные параметры переименования.');
        }

        $renameResult = $this->renameFile($fileId, $newFileName);

        if ($renameResult === false) {
            SingleWindowRegistrationFormLogger::error('files', 'File rename failed', [
                'file_id' => $fileId,
                'new_name' => $newFileName,
            ]);
            return AjaxJson::createError(null, 'Не удалось переименовать файл.');
        }

        SingleWindowRegistrationFormLogger::info('files', 'File renamed successfully', [
            'file_id' => $fileId,
            'file_name' => $renameResult['fileName'],
            'old_path' => $renameResult['oldPath'],
            'new_path' => $renameResult['newPath'],
        ]);

        return AjaxJson::createSuccess([
            'fileId' => $fileId,
            'fileName' => $renameResult['fileName'],
            'oldPath' => $renameResult['oldPath'],
            'newPath' => $renameResult['newPath'],
        ]);
    }

    public function createDealAction(): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in createDealAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        $request = Application::getInstance()->getContext()->getRequest();
        $formData = $request->getPostList()->toArray();
        unset($formData['sessid']);

        SingleWindowRegistrationFormLogger::info('deal', 'createDealAction started', [
            'form' => $this->summarizeFormData($formData),
        ]);

        if (empty($formData['principals']) || !is_array($formData['principals'])) {
            SingleWindowRegistrationFormLogger::warning('deal', 'No principals selected', [
                'form' => $this->summarizeFormData($formData),
            ]);
            return AjaxJson::createError(null, 'Необходимо выбрать хотя бы один код услуги.');
        }

        try {
            $resultData = $this->createDeals($formData);

            SingleWindowRegistrationFormLogger::info('deal', 'createDealAction finished', [
                'is_fully_successful' => (bool)($resultData['isFullySuccessful'] ?? false),
                'messages_count' => count($resultData['messages'] ?? []),
            ]);
        } catch (Throwable $e) {
            SingleWindowRegistrationFormLogger::exception('deal', $e, [
                'form' => $this->summarizeFormData($formData),
            ]);
            return AjaxJson::createError(null, $e->getMessage());
        }

        return AjaxJson::createSuccess($resultData);
    }

    /**
     * @throws Exception
     */
    private function createDeals(array $formData): array
    {
        $dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
        if (empty($dealFactory)) {
            throw new Exception('Не удалось получить фабрику сделок.');
        }

        SingleWindowRegistrationFormLogger::debug('files', 'deleteMarkedFiles before cleanup', [
            'files_count' => is_array($formData['FILES'] ?? null) ? count($formData['FILES']) : 0,
            'files_del_count' => is_array($formData['FILES_del'] ?? null) ? count($formData['FILES_del']) : 0,
        ]);

        $this->deleteMarkedFiles($formData);

        SingleWindowRegistrationFormLogger::debug('files', 'deleteMarkedFiles after cleanup', [
            'files_count' => is_array($formData['FILES'] ?? null) ? count($formData['FILES']) : 0,
        ]);

        $fileIds = [];
        if (!empty($formData['FILES']) && is_array($formData['FILES'])) {
            $fileFieldObject = $dealFactory->getFieldsCollection()->getField(self::DOCUMENTS_FOR_DEAL_FIELD_NAME);
            $fileIds = $this->saveFiles($fileFieldObject, $formData['FILES']);
        }

        $additionalFields = $this->getAdditionalFieldsMap();
        $channelReference = $this->getChannelReferenceMap();

        $messages = [];
        $errorMessages = [];

        foreach ($formData['principals'] as $principal) {
            SingleWindowRegistrationFormLogger::info('deal', 'Deal creation attempt', [
                'principal' => (int)$principal,
                'theme_group' => $formData['theme-group'] ?? null,
                'theme' => $formData['theme'] ?? null,
                'files_count' => count($fileIds),
            ]);

            $dealItem = $dealFactory->createItem();

            $dealItem->set('UF_CRM_GROUP_THEME', $formData['theme-group'] ?? null);
            $dealItem->set('UF_CRM_THEME_OBRASHCHENIYA', $formData['theme'] ?? null);

            if (!empty($formData['additional-themes'])) {
                $dealItem->set('UF_DEAL_ADDITIONAL_THEMES_LIST', $formData['additional-themes']);
            }

            foreach ($additionalFields as $additionalField) {
                $htmlId = $additionalField['HTML_ID'] ?? '';
                $bx24Id = $additionalField['BX24_ID'] ?? '';

                if ($htmlId !== '' && $bx24Id !== '' && !empty($formData[$htmlId])) {
                    $dealItem->set($bx24Id, $formData[$htmlId]);
                }
            }

            if (!empty($fileIds)) {
                $dealItem->set(self::DOCUMENTS_FOR_DEAL_FIELD_NAME, $fileIds);
            }

            if (!empty($formData['response-method'])) {
                $dealItem->set('UF_CRM_FORM_RESPONSE', $formData['response-method']);
            }

            if (($formData['applied-after-auto-informing'] ?? null) === 'on') {
                $dealItem->set('UF_CRM_1626863804409', true);
            }

            if (($formData['denial-of-registration-in-the-pa'] ?? null) === 'on') {
                $dealItem->set('UF_CRM_1616673580309', true);
            }

            if (($formData['registration-in-a-new-pa'] ?? null) === 'on') {
                $dealItem->set('UF_CRM_DEAL_NEW_ACCOUNT_REGISTRATION', true);
            }

            if (!empty($formData['avelana-request-id'])) {
                $dealItem->set('UF_CRM_DEAL_CASCANA_ID', $formData['avelana-request-id']);
            }

            if (!empty($formData['avelana-channel-id'])) {
                $sourceId = $channelReference[$formData['avelana-channel-id']] ?? null;
                if ($sourceId) {
                    $dealItem->setSourceId($sourceId);
                }
            }

            if (!empty($formData['contact-person-ids']) && is_array($formData['contact-person-ids'])) {
                $dealItem->setContactIds($formData['contact-person-ids']);
                $this->verifyContacts($formData['contact-person-ids']);
            }

            $dealItem->setCategoryId(0);
            $dealItem->setCompanyId((int)$principal);
            $dealItem->setAssignedById(3507);
            $dealItem->setUpdatedBy(3507);
            $dealItem->set('IS_NEW', true);

            $addOperation = $dealFactory->getAddOperation($dealItem);
            $result = $addOperation->launch();

            if ($result->isSuccess()) {
                $dealItem->fill();

                $messages[] = 'Обращение успешно создано!' . PHP_EOL
                    . 'Номер обращения: <span style="color: darkgreen;font-weight: bold;">'
                    . $dealItem->getId()
                    . '</span>. Код услуги: <span style="color: darkgreen;font-weight: bold;">'
                    . $dealItem->get('UF_CRM_1615483178917')
                    . '</span>.';

                SingleWindowRegistrationFormLogger::info('deal', 'Deal created', [
                    'deal_id' => $dealItem->getId(),
                    'principal' => (int)$principal,
                    'service_code' => $dealItem->get('UF_CRM_1615483178917'),
                ]);
            } else {
                $currentErrors = $result->getErrorMessages();
                $errorMessages = array_merge($errorMessages, $currentErrors);

                SingleWindowRegistrationFormLogger::warning('deal', 'Deal creation failed', [
                    'principal' => (int)$principal,
                    'errors' => $currentErrors,
                ]);
            }
        }

        if (empty($messages) && !empty($errorMessages)) {
            throw new Exception(implode('<br>', $errorMessages));
        }

        if (!empty($errorMessages)) {
            $messages = array_merge($messages, $errorMessages);
        }

        return [
            'messages' => $messages,
            'isFullySuccessful' => empty($errorMessages),
        ];
    }

    /**
     * @param array $contactIds
     * @return void
     * @throws Exception
     */
    private function verifyContacts(array $contactIds): void
    {
        $contactFactory = Container::getInstance()->getFactory(CCrmOwnerType::Contact);
        if (empty($contactFactory)) {
            SingleWindowRegistrationFormLogger::error('contact_verification', 'Failed to get contact factory in verifyContacts');
            throw new Exception('Не удалось получить фабрику контакта.');
        }

        $hlData = HighloadBlockTable::getById(self::VERIFICATION_HL_BLOCK_ID)->fetch();
        if (empty($hlData)) {
            SingleWindowRegistrationFormLogger::error('contact_verification', 'Failed to get highload block data in verifyContacts');
            throw new Exception('Не удалось получить информацию о Highload-блоке из базы данных.');
        }

        $hlEntity = HighloadBlockTable::compileEntity($hlData);
        $entityDataClass = $hlEntity->getDataClass();

        foreach ($contactIds as $contactId) {
            if (empty($contactId) || !is_numeric($contactId)) {
                SingleWindowRegistrationFormLogger::warning('contact_verification', 'Incorrect contact ID', [
                    'contact_id' => $contactId
                ]);
                continue;
            }

            $contactItem = $contactFactory->getItem($contactId);
            if (empty($contactItem)) {
                SingleWindowRegistrationFormLogger::warning('contact_verification', 'Failed to get contact item by ID', [
                    'contact_id' => $contactId
                ]);
                continue;
            }

            $fieldMulti = $contactItem->getFm();
            if (empty($fieldMulti)) continue;

            foreach ($fieldMulti as $field) {
                if ($field->getTypeId() !== CCrmFieldMulti::PHONE && $field->getTypeId() !== CCrmFieldMulti::EMAIL) {
                    continue;
                }

                $elements = $entityDataClass::getList(
                    [
                        'filter' => [
                            '=UF_CONTACT_ID' => $contactItem->getId(),
                            '=UF_VALUE' => $field->getValue(),
                            '=UF_TYPE' => $field->getTypeId()
                        ],
                        'select' => ['ID', 'UF_VERIFY']
                    ]
                )->fetchAll();

                if (count($elements) === 0) {
                    $elementData = [
                        'UF_TYPE' => $field->getTypeId(),
                        'UF_VERIFY' => true,
                        'UF_CONTACT_ID' => $contactItem->getId(),
                        'UF_VALUE' => $field->getValue(),
                        'UF_VALUE_ID' => $field->getId()
                    ];

                    $addResult = $entityDataClass::add($elementData);

                    if ($addResult->isSuccess()) {
                        SingleWindowRegistrationFormLogger::info('contact_verification', 'Verification data added successfully', $elementData);
                    } else {
                        SingleWindowRegistrationFormLogger::warning('contact_verification', 'Failed to add verification data', $addResult->getErrorMessages());
                    }
                } else {
                    foreach ($elements as $element) {
                        if ($element['UF_VERIFY']) {
                            SingleWindowRegistrationFormLogger::info('contact_verification', 'Contact has already been verified', ['element_id' => $element['ID'], 'contact_id' => $contactItem->getId()]);
                            continue;
                        }

                        $updateResult = $entityDataClass::update($element['ID'], ['UF_VERIFY' => true]);

                        if ($updateResult->isSuccess()) {
                            SingleWindowRegistrationFormLogger::info('contact_verification', 'Verification data updated successfully', ['element_id' => $element['ID'], 'contact_id' => $contactItem->getId()]);
                        } else {
                            SingleWindowRegistrationFormLogger::warning('contact_verification', 'Failed to update verification data', $updateResult->getErrorMessages());
                        }
                    }
                }
            }
        }
    }

    private function deleteMarkedFiles(array &$formData): void
    {
        $deletedKeys = [];
        if (!empty($formData['FILES']) && !empty($formData['FILES_del'])) {
            foreach ($formData['FILES_del'] as $key => $value) {
                if ($value === 'Y') {
                    $deletedKeys[] = $key;
                    unset($formData['FILES'][$key]);
                }
            }
        }

        if (!empty($deletedKeys)) {
            SingleWindowRegistrationFormLogger::info('files', 'Marked files removed from form data', [
                'deleted_keys' => $deletedKeys,
                'deleted_count' => count($deletedKeys),
            ]);
        }
    }

    /**
     * @param Field $field
     * @param array $files
     * @return array
     */
    private function saveFiles(Field $field, array $files): array
    {
        SingleWindowRegistrationFormLogger::debug('files', 'saveFiles started', [
            'files_count' => count($files),
        ]);

        $fileUploader = Container::getInstance()->getFileUploader();

        $fileIds = [];
        foreach ($files as $key => $fileData) {
            if (is_array($fileData) && !empty($fileData['tmp_name'])) {
                $tempPath = '/home/bitrix/.bx_temp/siteadmin' . $fileData['tmp_name'];

                if (!is_file($tempPath)) {
                    SingleWindowRegistrationFormLogger::warning('files', 'Temporary file not found in saveFiles', [
                        'key' => $key,
                        'tmp_name' => $fileData['tmp_name'],
                        'temp_path' => $tempPath,
                    ]);
                    continue;
                }

                $fileData['tmp_name'] = $tempPath;
                $fileData['MODULE_ID'] = 'main';

                $fileId = $fileUploader->saveFilePersistently($field, $fileData);
                if (!empty($fileId)) {
                    $fileIds[] = $fileId;

                    SingleWindowRegistrationFormLogger::info('files', 'Temporary file saved in saveFiles', [
                        'key' => $key,
                        'file_id' => $fileId,
                        'name' => $fileData['name'] ?? null,
                    ]);
                } else {
                    SingleWindowRegistrationFormLogger::warning('files', 'saveFilePersistently returned empty result in saveFiles', [
                        'key' => $key,
                        'name' => $fileData['name'] ?? null,
                    ]);
                }
            } elseif (!empty($fileData) && is_numeric($fileData)) {
                SingleWindowRegistrationFormLogger::info('files', 'Existing file registered in saveFiles', [
                    'key' => $key,
                    'file_id' => $fileData,
                ]);

                $fileUploader->registerFileId($field, $fileData);
                $fileIds[] = $fileData;
            } else {
                SingleWindowRegistrationFormLogger::warning('files', 'Unknown file payload skipped in saveFiles', [
                    'key' => $key,
                    'file_data' => $fileData,
                ]);
            }
        }

        SingleWindowRegistrationFormLogger::debug('files', 'saveFiles finished', [
            'saved_files_count' => count($fileIds),
        ]);

        return $fileIds;
    }

    private function getAdditionalFieldsMap(): array
    {
        SingleWindowRegistrationFormLogger::debug('component', 'getAdditionalFieldsMap started');

        $formBxFieldList = CIBlockElement::GetList(
            null,
            ['IBLOCK_CODE' => 'matching_form_and_bx_fields'],
            null,
            null,
            ['PROPERTY_HTML_ID', 'PROPERTY_BX24_ID']
        );

        $result = [];
        while ($formBxField = $formBxFieldList->Fetch()) {
            $result[] = [
                'HTML_ID' => $formBxField['PROPERTY_HTML_ID_VALUE'],
                'BX24_ID' => $formBxField['PROPERTY_BX24_ID_VALUE'],
            ];
        }

        if (empty($result)) {
            SingleWindowRegistrationFormLogger::warning('component', 'Additional fields map is empty');
        } else {
            SingleWindowRegistrationFormLogger::debug('component', 'Additional fields map loaded', [
                'count' => count($result),
            ]);
        }

        return $result;
    }

    private function getChannelReferenceMap(): array
    {
        SingleWindowRegistrationFormLogger::debug('component', 'getChannelReferenceMap started');

        $channelReferenceList = CIBlockElement::GetList(
            null,
            ['IBLOCK_CODE' => 'avelana_bitrix_channel_matching_reference'],
            null,
            null,
            ['PROPERTY_AVELANA_CHANNEL', 'PROPERTY_BX24_CHANNEL']
        );

        $result = [];
        while ($channelReference = $channelReferenceList->Fetch()) {
            $result[$channelReference['PROPERTY_AVELANA_CHANNEL_VALUE']] = $channelReference['PROPERTY_BX24_CHANNEL_VALUE'];
        }

        if (empty($result)) {
            SingleWindowRegistrationFormLogger::warning('component', 'Channel reference map is empty');
        } else {
            SingleWindowRegistrationFormLogger::debug('component', 'Channel reference map loaded', [
                'count' => count($result),
            ]);
        }

        return $result;
    }

    /**
     * @param int $fileId
     * @param string $newName
     * @return array{fileName:string, oldPath:string, newPath:string}|false
     */
    private function renameFile(int $fileId, string $newName): array|false
    {
        SingleWindowRegistrationFormLogger::debug('files', 'renameFile started', [
            'file_id' => $fileId,
            'new_name' => $newName,
        ]);

        $fileArr = CFile::GetFileArray($fileId);
        if (empty($fileArr)) {
            SingleWindowRegistrationFormLogger::warning('files', 'CFile::GetFileArray returned empty result', [
                'file_id' => $fileId,
            ]);
            return false;
        }

        $uploadDir = '/' . Option::get('main', 'upload_dir', 'upload');
        $oldPath = $uploadDir . '/' . $fileArr['SUBDIR'] . '/' . $fileArr['FILE_NAME'];

        $extension = pathinfo($fileArr['FILE_NAME'], PATHINFO_EXTENSION);
        $newName = trim($newName);

        if ($newName === '') {
            SingleWindowRegistrationFormLogger::warning('files', 'Empty new file name in renameFile', [
                'file_id' => $fileId,
            ]);
            return false;
        }

        $newExtension = pathinfo($newName, PATHINFO_EXTENSION);
        if ($extension !== '' && mb_strtolower($newExtension) !== mb_strtolower($extension))
        {
            $newName .= '.' . $extension;
        }

        $newPath = $uploadDir . '/' . $fileArr['SUBDIR'] . '/' . $newName;

        if (empty($oldPath) || empty($newPath)) {
            SingleWindowRegistrationFormLogger::warning('files', 'Old or new path is empty in renameFile', [
                'file_id' => $fileId,
                'old_path' => $oldPath,
                'new_path' => $newPath,
            ]);
            return false;
        }

        $connection = Application::getConnection();
        $sqlHelper = $connection->getSqlHelper();

        try
        {
            $connection->queryExecute(
                "UPDATE b_file
             SET FILE_NAME = '" . $sqlHelper->forSql($newName) . "',
                 ORIGINAL_NAME = '" . $sqlHelper->forSql($newName) . "'
             WHERE ID = " . $fileId
            );
        }
        catch (SqlQueryException $e) {
            SingleWindowRegistrationFormLogger::exception('files', $e, [
                'file_id' => $fileId,
                'old_path' => $oldPath,
                'new_path' => $newPath,
            ]);
            return false;
        }

        $file = new File(Application::getDocumentRoot() . $oldPath);
        if ($file->isExists()) {
            try {
                $file->rename(Application::getDocumentRoot() . $newPath);
            } catch (Throwable $e) {
                SingleWindowRegistrationFormLogger::exception('files', $e, [
                    'file_id' => $fileId,
                    'old_path' => $oldPath,
                    'new_path' => $newPath,
                    'note' => 'DB row already updated before physical rename',
                ]);
                return false;
            }
        } else {
            SingleWindowRegistrationFormLogger::warning('files', 'Physical file not found before rename', [
                'file_id' => $fileId,
                'old_path' => $oldPath,
            ]);
        }

        $cache = new ManagedCache();
        $cache->cleanDir('b_file');

        SingleWindowRegistrationFormLogger::info('files', 'renameFile finished', [
            'file_id' => $fileId,
            'file_name' => $newName,
            'old_path' => $oldPath,
            'new_path' => $newPath,
        ]);

        return [
            'fileName' => $newName,
            'oldPath' => $oldPath,
            'newPath' => $newPath,
        ];
    }

    public function getAdditionalFieldsAction(int $themeId): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getAdditionalFieldsAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (empty($themeId))return AjaxJson::createError(null, 'Идентификатор темы обращения не может быть пустым');

        SingleWindowRegistrationFormLogger::debug('fields', 'getAdditionalFieldsAction started', [
            'theme_id' => $themeId,
        ]);

        try {
            Loader::includeModule('iblock');
        } catch (LoaderException) {
            SingleWindowRegistrationFormLogger::error('fields', 'Failed to include iblock in getAdditionalFieldsAction', [
                'theme_id' => $themeId,
            ]);
            return AjaxJson::createError(null, 'Не удалось подключить модуль "iblock"');
        }

        $fieldList = CIBlockElement::GetList(
            ['PROPERTY_ORDER_NUMBER' => 'ASC'],
            [
                'IBLOCK_CODE' => 'additional_fields_matrix',
                'PROPERTY_REQUEST_THEME' => $themeId
            ],
            null,
            null,
            ['PROPERTY_FIELD']
        );

        $result = [];
        while ($field = $fieldList->Fetch()) {
            if (empty($field['PROPERTY_FIELD_VALUE'])) {
                SingleWindowRegistrationFormLogger::warning('fields', 'Empty field ID in additional fields matrix', [
                    'theme_id' => $themeId,
                ]);
                return AjaxJson::createError(null, 'Получен пустой ID поля для вставки на форму.');
            }

            $fieldData = CIBlockElement::GetList(
                ['ID' => 'ASC'],
                [
                    'IBLOCK_CODE' => 'matching_form_and_bx_fields',
                    'ID' => $field['PROPERTY_FIELD_VALUE']
                ],
                null,
                null,
                ['PROPERTY_HTML_CODE']
            )->Fetch();

            if (!empty($fieldData['PROPERTY_HTML_CODE_VALUE'])) $result[] = $fieldData['PROPERTY_HTML_CODE_VALUE'];
        }

        if (!empty($result)) {
            SingleWindowRegistrationFormLogger::info('fields', 'Additional fields loaded', [
                'theme_id' => $themeId,
                'count' => count($result),
            ]);
            return AjaxJson::createSuccess($result);
        } else {
            SingleWindowRegistrationFormLogger::warning('fields', 'No additional fields found for theme', [
                'theme_id' => $themeId,
            ]);
            return AjaxJson::createError(null, 'Не удалось получить информацию о полях для данной темы обращения.');
        }
    }

    public function downloadAvelanaFilesAction(int $requestId, string $accessToken): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in downloadAvelanaFilesAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        SingleWindowRegistrationFormLogger::info('avelana', 'downloadAvelanaFilesAction started', [
            'request_id' => $requestId,
        ]);

        if (session_status() === PHP_SESSION_ACTIVE) {
            SingleWindowRegistrationFormLogger::debug('avelana', 'Closing PHP session before long Avelana download', [
                'request_id' => $requestId,
            ]);
            session_write_close();
        }

        try {
            $json = $this->getAvelanaFilesData($requestId, $accessToken);
        } catch (Exception $e) {
            SingleWindowRegistrationFormLogger::exception('avelana', $e, [
                'request_id' => $requestId,
                'stage' => 'getAvelanaFilesData',
            ]);
            return AjaxJson::createError(null, $e->getMessage());
        }

        try {
            $fileIds = $this->saveAvelanaFiles($json);
        } catch (Exception $e) {
            SingleWindowRegistrationFormLogger::exception('avelana', $e, [
                'request_id' => $requestId,
                'stage' => 'saveAvelanaFiles',
            ]);
            return AjaxJson::createError(null, $e->getMessage());
        }

        SingleWindowRegistrationFormLogger::info('avelana', 'downloadAvelanaFilesAction finished', [
            'request_id' => $requestId,
            'files_count' => count($fileIds),
            'file_ids' => $fileIds,
        ]);

        return AjaxJson::createSuccess($fileIds);
    }

    /**
     * @throws Exception
     */
    public function getAvelanaFilesData(int $requestId, string $accessToken): array
    {
        SingleWindowRegistrationFormLogger::debug('avelana', 'getAvelanaFilesData started', [
            'request_id' => $requestId,
        ]);

        $curl = new CurlWebService();

        $query = <<<GRAPHQL
query GetFiles {
  messages {
    byRequestIds(requestIds: [$requestId]) {
      id,
      attachments {
        name,
        extension,
        url
      }
    }
  }
}
GRAPHQL;

        $params = json_encode(['query' => $query]);

        $curl->setHeader('Content-Type', 'application/json');
        $curl->setHeader('Authorization', 'Bearer ' . $accessToken);

        $response = $curl->request('https://omni-web-intlb.ad.uralsbyt.ru/core/product-api/graphql', $params);
        $result = json_decode($response, true);

        if (!is_array($result)) {
            SingleWindowRegistrationFormLogger::error('avelana', 'Avelana returned invalid JSON', [
                'request_id' => $requestId,
                'response_preview' => mb_substr((string)$response, 0, 500),
            ]);
            throw new Exception('Avelana вернула некорректный ответ.');
        }

        $messages = $result['data']['messages']['byRequestIds'] ?? [];
        $attachmentsCount = 0;
        foreach ($messages as $message) {
            $attachmentsCount += is_array($message['attachments'] ?? null) ? count($message['attachments']) : 0;
        }

        SingleWindowRegistrationFormLogger::info('avelana', 'Avelana files metadata loaded', [
            'request_id' => $requestId,
            'messages_count' => count($messages),
            'attachments_count' => $attachmentsCount,
        ]);

        return $result;
    }

    /**
     * @param array $json
     * @return int[]
     * @throws Exception
     */
    public function saveAvelanaFiles(array $json): array
    {
        SingleWindowRegistrationFormLogger::debug('avelana', 'saveAvelanaFiles started');

        $curl = new CurlWebService();
        $result = [];

        $messages = $json['data']['messages']['byRequestIds'];
        if (empty($messages)) {
            SingleWindowRegistrationFormLogger::warning('avelana', 'No messages found in Avelana response');
            return [];
        }

        foreach ($messages as $message) {
            $attachments = $message['attachments'];
            foreach ($attachments as $attachment) {
                if (empty($attachment['url'])) {
                    SingleWindowRegistrationFormLogger::warning('avelana', 'Attachment without URL skipped', [
                        'message_id' => $message['id'] ?? null,
                        'attachment_name' => $attachment['name'] ?? null,
                    ]);
                    continue;
                }

                $fileContent = $curl->request($attachment['url'], null, $curl::METHOD_GET);
                if (empty($fileContent)) {
                    SingleWindowRegistrationFormLogger::warning('avelana', 'Empty attachment content received', [
                        'message_id' => $message['id'] ?? null,
                        'attachment_name' => ($attachment['name'] ?? '') . ($attachment['extension'] ?? ''),
                        'url' => $attachment['url'],
                    ]);
                    continue;
                }

                $fileId = CFile::SaveFile(
                    [
                        'name' => $attachment['name'] . $attachment['extension'],
                        'type' => $curl->getContentType(),
                        'MODULE_ID' => 'main',
                        'description' => 'Файл был автоматически загружен из Avelana в рамках интеграции по проекту "Единое окно". ID сообщения в Avelana: ' . $message['id'] . '.',
                        'content' => $fileContent
                    ],
                    'avelana_files');

                if (empty($fileId)) {
                    SingleWindowRegistrationFormLogger::warning('avelana', 'CFile::SaveFile returned empty result', [
                        'message_id' => $message['id'] ?? null,
                        'attachment_name' => ($attachment['name'] ?? '') . ($attachment['extension'] ?? ''),
                    ]);
                    continue;
                }

                SingleWindowRegistrationFormLogger::info('avelana', 'Avelana attachment saved', [
                    'message_id' => $message['id'] ?? null,
                    'attachment_name' => ($attachment['name'] ?? '') . ($attachment['extension'] ?? ''),
                    'file_id' => (int)$fileId,
                ]);

                $result[] = $fileId;
            }
        }

        SingleWindowRegistrationFormLogger::info('avelana', 'saveAvelanaFiles finished', [
            'files_count' => count($result),
        ]);

        return $result;
    }

    public function getAvailableServiceCodesAction(int $themeId): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getAvailableServiceCodesAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        SingleWindowRegistrationFormLogger::debug('service_codes', 'getAvailableServiceCodesAction started', [
            'theme_id' => $themeId,
        ]);

        $result = [];
        $themeList = CIBlockElement::GetList(null, ['IBLOCK_ID' => 55, 'ID' => $themeId], null, null, ['PROPERTY_PRINCIPAL_IDS']);
        while ($theme = $themeList->Fetch()) {
            if (!empty($theme['PROPERTY_PRINCIPAL_IDS_VALUE'])) {
                $principalList = CIBlockElement::GetList(null, ['IBLOCK_ID' => 79, 'ID' => $theme['PROPERTY_PRINCIPAL_IDS_VALUE']], null, null, ['PROPERTY_COMPANY_SERVICE_CODE_ID']);
                while ($principal = $principalList->Fetch()) {
                    if (!empty($principal['PROPERTY_COMPANY_SERVICE_CODE_ID_VALUE'])) $result[] = $principal['PROPERTY_COMPANY_SERVICE_CODE_ID_VALUE'];
                }
            }
        }

        if (!empty($result)) {
            SingleWindowRegistrationFormLogger::info('service_codes', 'Available service codes loaded', [
                'theme_id' => $themeId,
                'count' => count($result),
            ]);
            return AjaxJson::createSuccess($result);
        } else {
            SingleWindowRegistrationFormLogger::warning('service_codes', 'No available service codes found for theme', [
                'theme_id' => $themeId,
            ]);
            return AjaxJson::createError(null, 'Не удалось получить информацию о кодах услуг для данной темы обращения.');
        }
    }

    public function getAvailableThemeGroupsAction(string $objectNumber, string $objectType): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getAvailableThemeGroupsAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (empty($objectNumber)) return AjaxJson::createError(null, 'Номер объекта Avelana не может быть пустым.');
        if (empty($objectType)) return AjaxJson::createError(null, 'Тип объекта Avelana не может быть пустым.');

        SingleWindowRegistrationFormLogger::debug('component', 'getAvailableThemeGroupsAction started', [
            'object_number' => $objectNumber,
            'object_type' => $objectType,
        ]);

        $themeGroupList = CIBlockElement::GetList(['SORT' => 'ASC'], ['IBLOCK_ID' => 54], false, false, ['ID', 'NAME']);
        while ($themeGroup = $themeGroupList->Fetch()) {
            $themeGroups[$themeGroup['ID']] = $themeGroup['NAME'];
        }
        unset($themeGroupList, $themeGroup);
        if (empty($themeGroups)) {
            SingleWindowRegistrationFormLogger::warning('component', 'Theme groups source list is empty in getAvailableThemeGroupsAction');
            return AjaxJson::createError(null, 'Не удалось получить группы тем.');
        }


        switch ($objectType) {
            case 'ЕЛС':
            case 'ЛС':
                $exceptionIds = self::NP_GROUP_IDS;
                break;
            case 'ID':
                $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
                if (empty($companyFactory)) {
                    SingleWindowRegistrationFormLogger::error('component', 'Failed to get company factory in getAvailableThemeGroupsAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError();
                }
                $companyItem = $companyFactory->getItem($objectNumber, ['UF_CRM_1614584657198']);
                if (empty($companyItem)) return AjaxJson::createError();
                unset($companyFactory);

                try {
                    $objectType = $companyItem->get('UF_CRM_1614584657198');
                } catch (ArgumentException $e) {
                    SingleWindowRegistrationFormLogger::exception('component', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }
                unset($companyItem);

                switch ($objectType) {
                    case 124: // ФЛ
                        $exceptionIds = self::NP_GROUP_IDS;
                        break;
                    case 125: // ЮЛ
                        $exceptionIds = self::LE_GROUP_IDS;
                        break;
                    case 729: // Услуга
                        $exceptionIds = self::SE_GROUP_IDS;
                        break;
                    default:
                        return AjaxJson::createError();
                }
                break;
            case 'Номер договора':
                $exceptionIds = self::LE_GROUP_IDS;
                break;
            default:
                return AjaxJson::createError(null, 'Получен некорректный тип объекта Avelana: ' . $objectType . '.');
        }

        $result = [];
        foreach ($themeGroups as $id => $name) {
            if (in_array($id, $exceptionIds)) {
                $result[] = [
                    'id' => $id,
                    'name' => $name
                ];
            }
        }

        if (empty($result)) {
            return AjaxJson::createError(null, 'Не удалось получить группы тем.');
        } else {
            SingleWindowRegistrationFormLogger::info('component', 'Available theme groups loaded', [
                'object_number' => $objectNumber,
                'object_type' => $objectType,
                'count' => count($result),
            ]);
            return AjaxJson::createSuccess($result);
        }
    }

    /**
     * @param string $objectNumber
     * @param string $objectType
     * @return AjaxJson
     */
    public function getRegistrationFieldAction(string $objectNumber, string $objectType): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getRegistrationFieldAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (empty($objectNumber)) return AjaxJson::createError(null, 'Номер объекта Avelana не может быть пустым.');
        if (empty($objectType)) return AjaxJson::createError(null, 'Тип объекта Avelana не может быть пустым.');

        SingleWindowRegistrationFormLogger::debug('component', 'getRegistrationFieldAction started', [
            'object_number' => $objectNumber,
            'object_type' => $objectType,
        ]);

        switch ($objectType) {
            case 'ЕЛС':
            case 'ЛС':
                SingleWindowRegistrationFormLogger::info('component', 'Registration field resolved', [
                    'object_number' => $objectNumber,
                    'object_type' => $objectType,
                    'registration_field' => 124,
                ]);
                return AjaxJson::createSuccess(124);
            case 'ID':
                $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
                if (empty($companyFactory)) return AjaxJson::createError(null, 'Не удалось получить фабрику компании.');

                $companyItem = $companyFactory->getItem($objectNumber, ['UF_CRM_1614584657198']);
                if (empty($companyItem)) return AjaxJson::createError(null, 'Не удалось найти объект по его ID: ' . $objectNumber . '.');

                try {
                    $objectType = intval($companyItem->get('UF_CRM_1614584657198'));
                } catch (ArgumentException $e) {
                    SingleWindowRegistrationFormLogger::exception('component', $e, [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                    ]);
                    return AjaxJson::createError(null, $e->getMessage());
                }

                if (empty($objectType)) {
                    return AjaxJson::createError(null, 'Не удалось определить тип объекта.');
                } else {
                    SingleWindowRegistrationFormLogger::info('component', 'Registration field resolved', [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                    ]);
                    return AjaxJson::createSuccess($objectType);
                }
            case 'Номер договора':
                SingleWindowRegistrationFormLogger::info('component', 'Registration field resolved', [
                    'object_number' => $objectNumber,
                    'object_type' => $objectType,
                    'registration_field' => 125,
                ]);
                return AjaxJson::createSuccess(125);
            default:
                return AjaxJson::createError(null, 'Получен некорректный тип объекта Avelana: ' . $objectType . '.');
        }
    }

    public function getObjectIdAction(string $objectNumber, string $objectType): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in getObjectIdAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        if (empty($objectNumber)) return AjaxJson::createError(null, 'Номер объекта Avelana не может быть пустым.');
        if (empty($objectType)) return AjaxJson::createError(null, 'Тип объекта Avelana не может быть пустым.');

        SingleWindowRegistrationFormLogger::debug('component', 'getObjectIdAction started', [
            'object_number' => $objectNumber,
            'object_type' => $objectType,
        ]);

        switch ($objectType) {
            case 'ЕЛС':
                $elsFactory = Container::getInstance()->getFactory(self::ELS_ENTITY_TYPE_ID);
                if (empty($elsFactory)) {
                    SingleWindowRegistrationFormLogger::error('component', 'Failed to get ELS factory in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось получить фабрику ЕЛС.');
                }

                $elsId = $elsFactory->getItems([
                    'filter' => [
                        '=TITLE' => $objectNumber
                    ],
                    'select' => ['ID'],
                    'limit' => 1
                ])[0]?->getId();
                if (empty($elsId)) {
                    SingleWindowRegistrationFormLogger::warning('component', 'ELS not found in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось найти ЕЛС: ' . $objectNumber . '.');
                }

                $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
                if (empty($companyFactory)) {
                    SingleWindowRegistrationFormLogger::error('component', 'Failed to get company factory in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось получить фабрику компании.');
                }

                $companyItems = $companyFactory->getItems([
                    'filter' => [
                        '=PARENT_ID_' . self::ELS_ENTITY_TYPE_ID => $elsId,
                        '=UF_CRM_1614705167584' => 120
                    ],
                    'select' => ['ID'],
                    'limit' => 1
                ]);

                if (empty($companyItems)) {
                    SingleWindowRegistrationFormLogger::warning('component', 'Company not found in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось найти объект по ЕЛС: ' . $objectNumber . '.');
                }

                foreach ($companyItems as $companyItem) {
                    $companyId = $companyItem->getId();
                    break;
                }

                if (empty($companyId)) {
                    SingleWindowRegistrationFormLogger::warning('component', 'Company not found in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось найти объект по ЕЛС: ' . $objectNumber . '.');
                } else {
                    SingleWindowRegistrationFormLogger::info('component', 'Object ID resolved', [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'object_id' => $companyId,
                    ]);
                    return AjaxJson::createSuccess($companyId);
                }
            case 'ID':
                return AjaxJson::createSuccess($objectNumber);
            case 'Номер договора':
                return AjaxJson::createError(null, 'Получен ID объекта ЮЛ.');
            case 'ЛС':
                $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
                if (empty($companyFactory)) {
                    SingleWindowRegistrationFormLogger::error('component', 'Failed to get company factory in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось получить фабрику компании.');
                }

                $companyItems = $companyFactory->getItems([
                    'filter' => [
                        '=UF_CRM_1613818666735' => $objectNumber,
                        '=UF_CRM_1614705167584' => 120
                    ],
                    'select' => ['ID'],
                    'limit' => 1
                ]);

                if (empty($companyItems)) {
                    SingleWindowRegistrationFormLogger::warning('component', 'Company not found in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось найти объект по ЛС: ' . $objectNumber . '.');
                }

                foreach ($companyItems as $companyItem) {
                    $companyId = $companyItem->getId();
                    break;
                }

                if (empty($companyId)) {
                    SingleWindowRegistrationFormLogger::warning('component', 'Company not found in getObjectIdAction', [
                        'object_number' => $objectNumber,
                    ]);
                    return AjaxJson::createError(null, 'Не удалось найти объект по ЛС: ' . $objectNumber . '.');
                } else {
                    SingleWindowRegistrationFormLogger::info('component', 'Object ID resolved', [
                        'object_number' => $objectNumber,
                        'object_type' => $objectType,
                        'object_id' => $companyId,
                    ]);
                    return AjaxJson::createSuccess($companyId);
                }
            default:
                return AjaxJson::createError(null, 'Получен некорректный тип объекта Avelana: ' . $objectType . '.');
        }
    }

    /**
     * Принимает клиентские логи с фронтенда и пишет их на сервер.
     *
     * Пример вызова:
     * BX.ajax.runComponentAction('ues:single_window.registration_form', 'logClientIssue', {
     *     mode: 'ajax',
     *     data: {
     *         sessid: BX.bitrix_sessid(),
     *         level: 'error',
     *         message: 'Не удалось загрузить дополнительные поля.',
     *         context: {
     *             action: 'getAdditionalFields',
     *             themeId: 123,
     *             details: {...}
     *         }
     *     }
     * });
     *
     * @param string $level
     * @param string $message
     * @param array $context
     * @return AjaxJson
     */
    public function logClientIssueAction(string $level = 'error', string $message = '', array $context = []): AjaxJson
    {
        if (!check_bitrix_sessid()) {
            SingleWindowRegistrationFormLogger::warning('security', 'Invalid sessid in logClientIssueAction');
            return AjaxJson::createError(null, 'Ошибка сессии.');
        }

        $level = mb_strtolower(trim($level));
        $allowedLevels = ['debug', 'info', 'warning', 'error'];

        if (!in_array($level, $allowedLevels, true)) {
            $level = 'error';
        }

        $message = trim($message);
        if ($message === '') {
            return AjaxJson::createError(null, 'Пустое сообщение лога.');
        }

        $context = $this->normalizeClientLogContext($context);

        $logContext = [
            'source' => 'frontend',
            'message_from_client' => $message,
            'page' => $context['page'] ?? [],
            'browser' => $context['browser'] ?? [],
            'payload' => $context['payload'] ?? [],
        ];

        switch ($level) {
            case 'debug':
                SingleWindowRegistrationFormLogger::debug('frontend', $message, $logContext);
                break;

            case 'info':
                SingleWindowRegistrationFormLogger::info('frontend', $message, $logContext);
                break;

            case 'warning':
                SingleWindowRegistrationFormLogger::warning('frontend', $message, $logContext);
                break;

            case 'error':
            default:
                SingleWindowRegistrationFormLogger::error('frontend', $message, $logContext);
                break;
        }

        return AjaxJson::createSuccess([
            'logged' => true,
        ]);
    }

    /**
     * Нормализует и ограничивает клиентский контекст перед записью в лог.
     *
     * @param array $context
     * @return array
     */
    private function normalizeClientLogContext(array $context): array
    {
        $result = [
            'page' => [],
            'browser' => [],
            'payload' => [],
        ];

        if (!empty($context['page']) && is_array($context['page'])) {
            $result['page'] = [
                'url' => $this->truncateLogString((string)($context['page']['url'] ?? '')),
                'referrer' => $this->truncateLogString((string)($context['page']['referrer'] ?? '')),
            ];
        }

        if (!empty($context['browser']) && is_array($context['browser'])) {
            $result['browser'] = [
                'userAgent' => $this->truncateLogString((string)($context['browser']['userAgent'] ?? '')),
                'language' => $this->truncateLogString((string)($context['browser']['language'] ?? ''), 50),
                'platform' => $this->truncateLogString((string)($context['browser']['platform'] ?? ''), 100),
            ];
        }

        if (!empty($context['payload']) && is_array($context['payload'])) {
            $result['payload'] = $this->sanitizeClientPayload($context['payload']);
        }

        return $result;
    }

    /**
     * Очищает payload, чтобы в логи не улетали слишком большие или чувствительные данные.
     *
     * @param mixed $payload
     * @param int $depth
     * @return mixed
     */
    private function sanitizeClientPayload(mixed $payload, int $depth = 0): mixed
    {
        if ($depth > 5) {
            return '[depth_exceeded]';
        }

        $sensitiveKeys = [
            'sessid',
            'token',
            'accessToken',
            'access_token',
            'authorization',
            'password',
            'html',
            'outerHTML',
            'innerHTML',
            'responseText',
            'stack',
        ];

        if (is_array($payload)) {
            $result = [];

            foreach ($payload as $key => $value) {
                $normalizedKey = is_string($key) ? mb_strtolower($key) : $key;

                if (is_string($normalizedKey) && in_array($normalizedKey, array_map('mb_strtolower', $sensitiveKeys), true)) {
                    $result[$key] = '[masked]';
                    continue;
                }

                $result[$key] = $this->sanitizeClientPayload($value, $depth + 1);
            }

            return $result;
        }

        if (is_object($payload)) {
            return '[object:' . get_class($payload) . ']';
        }

        if (is_string($payload)) {
            return $this->truncateLogString($payload, 1500);
        }

        return $payload;
    }

    /**
     * Обрезает слишком длинные строки для логов.
     *
     * @param string $value
     * @param int $maxLength
     * @return string
     */
    private function truncateLogString(string $value, int $maxLength = 1000): string
    {
        $value = trim($value);

        if (mb_strlen($value) <= $maxLength) {
            return $value;
        }

        return mb_substr($value, 0, $maxLength) . '...[truncated]';
    }
}