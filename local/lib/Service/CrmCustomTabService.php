<?php

namespace Local\Service;

use Bitrix\Crm\CompanyTable;
use Bitrix\Crm\DealTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use CCrmCompany;
use CCrmDeal;
use CCrmOwnerType;
use CCrmPerms;

try {
    if (!Loader::includeModule('crm')) {
        exit('Не удалось подключить модуль "crm".');
    }
} catch (LoaderException $exception) {
    exit($exception->getMessage());
}

/**
 * Сервис для работы со вкладками сущностей CRM
 */
class CrmCustomTabService
{
    /**
     *
     * @var CCrmPerms
     */
    protected CCrmPerms $userPermissions;

    public function __construct()
    {
        $this->userPermissions = CCrmPerms::GetCurrentUserPermissions();
    }

    /**
     * Получение актуальных вкладок
     *
     * @param int $elementId
     * @param int $entityTypeID
     * @param array $tabs
     * @return array
     */
    public function getActualEntityTab(int $elementId, int $entityTypeID, array $tabs = []): array
    {
        switch ($entityTypeID) {
            case CCrmOwnerType::Deal:
                $tabs = $this->getActualDealTabs($tabs, $elementId);
                break;
            case CCrmOwnerType::Company:
                $tabs = $this->getActualCompanyTabs($tabs, $elementId);
                break;
            case CCrmOwnerType::Contact:
                // @TODO Реализовать получение вкладок для контактов
                break;
        }

        return $tabs;
    }

    /**
     * Получение актуальных вкладок элемента сущности "Компания".
     *
     * @param array $tabs
     * @param int $elementId
     * @return array
     */
    private function getActualCompanyTabs(array $tabs, int $elementId): array
    {
        $canReadCompany = CCrmCompany::CheckReadPermission($elementId, $this->userPermissions);
        try {
            $companyData = CompanyTable::getList(
                [
                    'filter' => ['=ID' => $elementId],
                    'select' => ['ID', 'UF_CRM_1614584657198', 'TITLE'],
                    'limit' => 1
                ]
            )->fetch();
        } catch (ObjectPropertyException|ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }

        if ($canReadCompany) {
            if ($companyData['UF_CRM_1614584657198'] == 124 || $companyData['UF_CRM_1614584657198'] == 125) {
                $tabs[] = [
                    'id' => 'metering_devices', // Уникальный идентификатор вкладки на странице
                    'name' => 'Приборы учёта', // Отображаемое название вкладки
                    'enabled' => !empty($elementId), // Признак активности вкладки
                    'html' => 'Загрузка, пожалуйста подождите.', // Будет загружен указанный html-контент
                    'loader' => [ // Параметры подключаемого компонента
                        'serviceUrl' => '/local/components/ues/metering_devices.grid/lazyload.ajax.php?site=' . SITE_ID . '&sessid=' . bitrix_sessid(), // Адрес обработчика компонента
                        'componentData' => [ // Параметры компонента
                            'template' => '', // Шаблон компонента (по умолчанию .default)
                            'params' => [ // Параметры вызываемого компонента ($arParams)
                                'ID' => $companyData['ID'],
                                'UF_CRM_1614584657198' => $companyData['UF_CRM_1614584657198'],
                                'TITLE' => $companyData['TITLE'],
                            ]
                        ]
                    ]
                ];
            }
        }

        return $tabs;
    }

    /**
     * Получение актуальных вкладок элемента сущности "Сделка".
     * @param array $tabs
     * @param int $elementId
     * @return array
     */
    private function getActualDealTabs(array $tabs, int $elementId): array
    {
        $canReadDeal = CCrmDeal::CheckReadPermission($elementId, $this->userPermissions);
        try {
            $dealData = DealTable::getList(
                [
                    'filter' => ['=ID' => $elementId],
                    'select' => ['ID', 'CATEGORY_ID'],
                    'limit' => 1
                ]
            )->fetch();
        } catch (ObjectPropertyException|ArgumentException|SystemException $exception) {
            exit($exception->getMessage());
        }

        if ($canReadDeal) {
            if ($dealData['CATEGORY_ID'] == 0) {
                $tabs[] = [
                    'id' => '1',
                    'name' => 'Файлы обращения',
                    'loader' => [
                        'serviceUrl' => '/local/lib/services/cascana/showfiles.php',
                    ],
                ];
            }
            if ($dealData['CATEGORY_ID'] == 1) {
                $tabs[] = [
                    'id' => 'tab_rlc',
                    'name' => 'Сокращение трудозатрат',
                    'html' => 'Загрузка...',
                    'loader' => [
                        'serviceUrl' => '/local/components/bit/reducing_labor_costs/lazyload.ajax.php?site=' . SITE_ID . '&sessid=' . bitrix_sessid(),
                        'componentData' => [
                            'ENTITY_ID' => $elementId,
                        ],
                    ]
                ];
                $tabs[] = [
                    'id' => 'tab_history_zni',
                    'name' => 'История исполнения ЗНИ',
                    'html' => 'Загрузка...',
                    'loader' => [
                        'serviceUrl' => '/local/components/bit/history.zni/lazyload.ajax.php?site=' . SITE_ID . '&sessid=' . bitrix_sessid(),
                        'componentData' => [
                            'ID' => $elementId,
                        ],
                    ],

                ];
            }
        }

        return $tabs;
    }
}