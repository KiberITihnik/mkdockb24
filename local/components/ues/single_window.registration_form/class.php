<?php

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;


if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

require_once(Application::getDocumentRoot() . '/local/components/ues/single_window.registration_form/logger.php');

class SingleWindowRegistrationFormComponent extends CBitrixComponent
{

    private const REQUIRED_MODULES = [
        'main',
        'ui',
        'iblock',
        'crm'
    ];
    private const IBLOCK_THEME_GROUP = 54;
    /** @var int ID поля "Предпочтительная форма ответа" в карточке обращения. */
    private const RESPONSE_METHOD_FIELD = 2315;

    /**
     * @return void
     */
    public function executeComponent(): void
    {

        if (!$this->checkModules()) {
            return;
        }

        $this->getResponseMethods(); // Получаем способы ответа

        $this->processRequest();

        $this->includeComponentTemplate();
    }

    /**
     * @return void
     */
    private function processRequest(): void
    {
        $this->arResult['INIT_POPUP_MESSAGES'] = [];
        $this->arResult['PRELOADED_FILES'] = [];

        $request = Application::getInstance()->getContext()->getRequest();
        $requestArray = $request->isPost() ? $request->getPostList()->toArray() : $request->toArray();

        if (empty($requestArray)) {
            return;
        }

        SingleWindowRegistrationFormLogger::debug('component', 'Component request received', [
            'method' => $request->getRequestMethod(),
            'has_preloaded_files' => !empty($requestArray['preloadedFiles']),
            'preloaded_files_count' => is_array($requestArray['preloadedFiles'] ?? null)
                ? count($requestArray['preloadedFiles'])
                : 0,
        ]);

        $this->preloadFiles($requestArray);
    }

    /**
     * @param array $requestArray
     * @return void
     */
    private function preloadFiles(array $requestArray): void
    {
        $this->arResult['PRELOADED_FILES'] = [];

        if (empty($requestArray['preloadedFiles'])) {
            return;
        }

        if (!is_array($requestArray['preloadedFiles'])) {
            SingleWindowRegistrationFormLogger::warning('files', 'preloadedFiles is not array', [
                'type' => gettype($requestArray['preloadedFiles']),
            ]);
            return;
        }

        foreach ($requestArray['preloadedFiles'] as $key => $fileId) {
            $fileId = (int)$fileId;

            if ($fileId <= 0) {
                SingleWindowRegistrationFormLogger::warning('files', 'Invalid preloaded file id', [
                    'key' => $key,
                    'file_id' => $fileId,
                ]);
                continue;
            }

            $this->arResult['PRELOADED_FILES']['FILES[k' . $key . ']'] = $fileId;
        }

        SingleWindowRegistrationFormLogger::info('files', 'Preloaded files prepared', [
            'count' => count($this->arResult['PRELOADED_FILES']),
        ]);
    }

    /**
     * @return bool
     */
    private function checkModules(): bool
    {
        foreach (self::REQUIRED_MODULES as $module) {
            try {
                if (!Loader::includeModule($module)) {
                    SingleWindowRegistrationFormLogger::error('component', 'Module include failed', [
                        'module' => $module,
                    ]);
                    return false;
                }
            } catch (LoaderException $e) {
                SingleWindowRegistrationFormLogger::exception('component', $e, [
                    'module' => $module,
                ]);
                return false;
            }
        }

        return true;
    }

    /**
     * Возвращает массив значений поля "Предпочтительная форма ответа".
     * @return void
     */
    private function getResponseMethods(): void
    {
        $userFieldEnums = CUserFieldEnum::GetList(['ID' => 'ASC'], ['USER_FIELD_ID' => self::RESPONSE_METHOD_FIELD]);
        $this->arResult['RESPONSE_METHODS'] = [];
        while ($userFieldEnum = $userFieldEnums->Fetch()) {
            $this->arResult['RESPONSE_METHODS'][$userFieldEnum['ID']] = $userFieldEnum['VALUE'];
        }

        if (empty($this->arResult['RESPONSE_METHODS'])) {
            SingleWindowRegistrationFormLogger::warning('component', 'Response methods list is empty');
        } else {
            SingleWindowRegistrationFormLogger::debug('component', 'Response methods loaded', [
                'count' => count($this->arResult['RESPONSE_METHODS']),
            ]);
        }
    }
}