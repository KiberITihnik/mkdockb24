<?php

use Bitrix\Main;
use Bitrix\Crm;
use Bitrix\Crm\Service;
use \Bitrix\Main\Engine\Contract\Controllerable;
use Bitrix\Main\UserFieldTable;


class TaskReportComponent extends \CBitrixComponent implements Controllerable
{
    /**
     * @return array|mixed|null
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\LoaderException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public function executeComponent()
    {
        \Bitrix\Main\Loader::includeModule('tasks');
        \Bitrix\Main\Loader::includeModule('crm');
        $this->arResult = [];
        $this->arResult['GRID']['ID'] = 'reportzni712663';
        $this->arResult['FILTER']['FILTER_ID'] = 'filterreportzni712663';
        $this->arResult['FILTER']['FILTER_PRESETS']['filter_user'] = [
            "name" => 'Сегодня',
            "default" => 'true', // если true - пресет по умолчанию
            "fields" => [
                "TASK_DATE_CREATE" => "CURRENT DAY"
            ]
        ];
        $filterOption = new Bitrix\Main\UI\Filter\Options($this->arResult['FILTER']['FILTER_ID']);
        $filterData = $filterOption->getFilter([]);

        if (!empty($filterData['DEAL_ID'])) {
            $filter['DEAL_ID'] = "D_" . $filterData['Deal_ID'];
        } else $filter['DEAL_ID'] = "D_";

        if (empty($filterData['TASK_DATE_CREATE_from'])) {
            $filter['TASK_DATE_CREATE_from'] = '01.09.2023 00:00:00';
        } else $filter['TASK_DATE_CREATE_from'] = $filterData['TASK_DATE_CREATE_from'];

        if (empty($filterData['TASK_DATE_CREATE_to'])) {
            $filter['TASK_DATE_CREATE_to'] = '01.09.2023 23:59:59';
        } else $filter['TASK_DATE_CREATE_to'] = $filterData['TASK_DATE_CREATE_to'];

        $this->arResult['GRID']['ID'] = 'reportzni712663';
        $this->arResult['FILTER']['FILTER_ID'] = 'filterreportzni712663';
        $this->arResult['FILTER']['FILTER_PRESETS']['filter_user'] = [
            "name" => 'Сегодня',
            "default" => 'true', // если true - пресет по умолчанию
            "fields" => [
                "TASK_DATE_CREATE" => "CURRENT DAY"
            ]
        ];

        $gridOptions = new Bitrix\Main\Grid\Options($this->arResult['GRID']['ID']);
        $sort = $gridOptions->GetSorting(['sort' => ['ID' => 'DESC'], 'vars' => ['by' => 'by', 'order' => 'order']]);
        $navParams = $gridOptions->GetNavParams();
        $nav = new Bitrix\Main\UI\PageNavigation($this->arResult['GRID']['ID']);
        $this->arResult['NAV'] = $nav;
        $this->arResult['NAV']->allowAllRecords(false)
            ->setPageSize($navParams['nPageSize'])
            ->initFromUri();

        if (!empty($filterData['TASK_DATE_CREATE_from']) || !empty($filterData['TASK_DATE_CREATE_to']) || !empty($filterData['DEAL_ID'])) {
            $this->arResult['ROW'] = $this->getDataByTasks($filterData);
        } else {
            if (!empty($filterData['OBRASH_BEGINDATE_from']) || !empty($filterData['OBRASH_BEGINDATE_to'])) {
                $this->arResult['ROW'] = $this->getDataByDeals($filterData);
            } else {
                $this->arResult['ROW'] = [];
            }
        }

        $excludeDateType = [
            \Bitrix\Main\UI\Filter\DateType::YESTERDAY,
            \Bitrix\Main\UI\Filter\DateType::CURRENT_DAY,
            \Bitrix\Main\UI\Filter\DateType::TOMORROW,
            \Bitrix\Main\UI\Filter\DateType::CURRENT_WEEK,
            \Bitrix\Main\UI\Filter\DateType::CURRENT_MONTH,
            \Bitrix\Main\UI\Filter\DateType::CURRENT_QUARTER,
            \Bitrix\Main\UI\Filter\DateType::LAST_7_DAYS,
            \Bitrix\Main\UI\Filter\DateType::LAST_30_DAYS,
            \Bitrix\Main\UI\Filter\DateType::LAST_60_DAYS,
            \Bitrix\Main\UI\Filter\DateType::LAST_90_DAYS,
            \Bitrix\Main\UI\Filter\DateType::PREV_DAYS,
            \Bitrix\Main\UI\Filter\DateType::NEXT_DAYS,
            \Bitrix\Main\UI\Filter\DateType::MONTH,
            \Bitrix\Main\UI\Filter\DateType::QUARTER,
            \Bitrix\Main\UI\Filter\DateType::YEAR,
            \Bitrix\Main\UI\Filter\DateType::EXACT,
            \Bitrix\Main\UI\Filter\DateType::LAST_WEEK,
            \Bitrix\Main\UI\Filter\DateType::LAST_MONTH,
            \Bitrix\Main\UI\Filter\DateType::NEXT_WEEK,
            \Bitrix\Main\UI\Filter\DateType::NEXT_MONTH
        ];
        $this->arResult['FILTER']['FILTER'] = [
            ['id' => 'DEAL_ID', 'name' => 'Номер обращения', 'type' => 'text', 'default' => true],
            [
                'id' => 'TASK_DATE_CREATE',
                'name' => 'Дата создания задачи',
                'type' => 'date',
                "time" => false,
                'default' => true,
                'exclude' => $excludeDateType
            ],
            [
                'id' => 'OBRASH_BEGINDATE',
                'name' => 'Дата обращения потребителя',
                'type' => 'date',
                "time" => false,
                'default' => true,
                'exclude' => $excludeDateType
            ]
        ];
        $this->arResult['COLUMNS'] = self::getColumn();


        $this->includeComponentTemplate();
        return $this->arResult;
    }

    /**
     * @param $filter
     * @param string $params
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getDataByTasks(array $filter, string $params = ''): array
    {
        if (!$params) {
            $tasks = $this->getTasks($filter);
        } else {
            $tasks = $this->getDataExcel($filter);
        }

        $responsibleIds = array_column($tasks, 'RESPONSIBLE_ID');
        $themes = self::getThemes();
        $variantOtveta = self::getPossibleAnswers();
        $themesGroup = self::getGroupThemes();
        $tasksCrmIds = [];
        $tasksCrm = array_column($tasks, 'UF_CRM_TASK');


        foreach ($tasksCrm as $deals) {
            foreach ($deals as $deal) {
                $tasksCrmIds[] = str_replace('D_', '', $deal);
            }
        }

        $deals = self::getDealsFactory($tasksCrmIds);
        $assigned = array_column($deals, 'ASSIGNED_BY_ID');
        $dealsCompany = array_column($deals, 'COMPANY_ID');

        $usersAll = array_merge($responsibleIds, $assigned);
        $usersClean = array_unique($usersAll);
        $companies = self::getCompany($dealsCompany);
        $flatStatuses = \CCrmStatus::GetStatus('DEAL_STAGE');
        $users = self::getUsers($usersClean);
        $dateBegine = $filter["TASK_DATE_CREATE_from"];
        $dateEnd = $filter["TASK_DATE_CREATE_to"];
        $repeatDeals = $this->getRepeatDeals($filter["TASK_DATE_CREATE_from"], $filter["TASK_DATE_CREATE_to"]);
        $daysDiff = null;
        $reportAssembly = [];
        foreach ($deals as $deal) {
            $report['OBRASH_ID'] = $deal['ID'];
            $report['OBRASH_BEGINDATE'] = $deal['BEGINDATE'];
            $report['OBRASH_ASSIGNED_BY_ID'] = $users[$deal['ASSIGNED_BY_ID']]['NAME'];
            $report['OBRASH_UF_CRM_1616430648614'] = $deal['UF_CRM_1616430648614'];
            $report['Company_UF_CRM_1618837700008'] = $companies[$deal['COMPANY_ID']]['UF_CRM_1618837700008'];
            $report['OBRASH_UF_CRM_1614588720886'] = $deal['UF_CRM_1614588720886'];
            $report['OBRASH_UF_CRM_1615483178917'] = $deal['UF_CRM_1615483178917'];
            $report['OBRASH_UF_CRM_1614588731051'] = $deal['UF_CRM_1614588731051'];
            $report['OBRASH_UF_CRM_1614588736293'] = $deal['UF_CRM_1614588736293'];
            $report['OBRASH_UF_CRM_GROUP_THEME'] = $themesGroup[$deal['UF_CRM_GROUP_THEME']]['NAME'];
            $report['OBRASH_UF_CRM_THEME_OBRASHCHENIYA'] = $themes[$deal['UF_CRM_THEME_OBRASHCHENIYA']]['NAME'];
            $report['OBRASH_COMMENTS'] = $deal['COMMENTS'];
            $report['TASK_CREATED_DATE'] = ($tasks[$deal['ID']]['CREATED_DATE'])->format('d.m.Y');
            $report['DepNames'] = $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['DEPARTMENT_NAME'][1]["NAME"] . ' / ' . $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['DEPARTMENT_NAME'][0]["NAME"];
            $report['TASK_RESPONSIBLE_ID'] = $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['NAME'];
            $report['TASK_DEADLINE'] = $tasks[$deal['ID']]['DEADLINE'] ? ($tasks[$deal['ID']]['DEADLINE'])->format('d.m.Y') : '';
            $report['TASK_CLOSEDDATE'] = $tasks[$deal['ID']]['CLOSED_DATE'] ? ($tasks[$deal['ID']]['CLOSED_DATE'])->format('d.m.Y') : '';
            $report['OBRASH_STAGE'] = !empty($deal['UF_CRM_1638188539707']) ? $deal['UF_CRM_1638188539707'] : $flatStatuses[$deal['STAGE_ID']]['NAME'];
            $report['Company_UF_CRM_1624979509'] = $companies[$deal['COMPANY_ID']]['UF_CRM_1624979509'];
            $report['UF_RESPONSE_METHOD'] = $variantOtveta[$tasks[$deal['ID']]['UF_VARIANT_OTVETA']];

            if (!empty($tasks[$deal['ID']]['CLOSED_DATE'])) {
                $dateStart = new \Bitrix\Main\Type\DateTime($deal['BEGINDATE']);
                $interval = $tasks[$deal['ID']]['CLOSED_DATE']->getTimestamp() - $dateStart->getTimestamp();
                $daysDiff = floor($interval / (60 * 60 * 24));
            }
            $report['CLOSE_10'] = $daysDiff !== null & $daysDiff <= 10 ? 'Да' : '';
            $report['CLOSE_30'] = $daysDiff !== null & $daysDiff >= 10 && $daysDiff <= 30 ? 'Да' : '';
            $report['CLOSE_MORE_30'] = $daysDiff !== null & $daysDiff > 30 ? 'Да' : '';
            $report['INTERMEDIATE_RESPONSE'] = $deal['UF_CRM_DEAL_AUTOANSWER_STATUS'] ? 'Да' : '';
            $countResult = $repeatDeals[$deal['ID']]['REPEAT_DEAL'];
            $report['REPEATED_REQUESTS'] = $countResult > 1 ? 'Да' : '';

            if (!$params) {
                $reportAssembly[] = ['data' => $report];
            } else {
                $reportAssembly[] = $report;
            }
        }
        return $reportAssembly;
    }

    private function getDataByDeals(array $filterData, string $parameters = '') : array {
        // Получение списка обращений по фильтру (начало)
        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        if ($filterData['DEAL_ID']) {
            $dealFilter['ID'] = $filterData['DEAL_ID'];
        } else {
            if ($filterData['OBRASH_BEGINDATE_from']) {
                $dealFilter['>=DATE_CREATE'] = $filterData['OBRASH_BEGINDATE_from'];
            }
            if ($filterData['OBRASH_BEGINDATE_to']) {
                $dealFilter['<=DATE_CREATE'] = $filterData['OBRASH_BEGINDATE_to'];
            }
        }
        $dealFilter['CATEGORY_ID'] = 0;
        $dealSelect = [
            'ID',
            'TITLE',
            'DATE_CREATE',
            'BEGINDATE',
            'ASSIGNED_BY_ID',
            'UF_CRM_1616430648614',
            'UF_CRM_1614588720886',
            'UF_CRM_1614588731051',
            'UF_CRM_1614588736293',
            'UF_CRM_1615483178917',
            'UF_CRM_GROUP_THEME',
            'UF_CRM_THEME_OBRASHCHENIYA',
            'COMMENTS',
            'COMPANY_ID',
            'STAGE_ID',
            'CATEGORY_ID',
            'STAGE_SEMANTIC_ID',
            'UF_RESPONSE_METHOD',
            'UF_CRM_DEAL_AUTOANSWER_STATUS',
            'UF_CRM_1638188539707'
        ];
        if (empty($parameters)) {
            $dealParameters = ['limit' => $this->arResult['NAV']->getLimit(), 'offset' => $this->arResult['NAV']->getOffset()];
        }
        $dealParameters['filter'] = $dealFilter;
        $dealParameters['select'] = $dealSelect;

        $dealItems = $dealFactory->getItems($dealParameters);
        unset($dealParameters);
        unset($dealSelect);
        $deals = [];
        foreach ($dealItems as $deal) {
            $dealData = $deal->getCompatibleData();
            $deals[] = $dealData;
        }
        if (empty($parameters)) $this->arResult['NAV']->setRecordCount($dealFactory->getItemsCount($dealFilter));
        unset($dealItems);
        // Получение списка обращений по фильтру (конец)

        // Получение списка задач по фильтру (начало)
        $taskFilter = [];
        if (!empty($filterData['TASK_DATE_CREATE_from'])) {
            $taskFilter['>=CREATED_DATE'] = $filterData['TASK_DATE_CREATE_from'];
        } elseif (!empty($filterData['OBRASH_BEGINDATE_from'])) {
            $taskFilter['>=CREATED_DATE'] = $filterData['OBRASH_BEGINDATE_from'];
        }
        if (!empty($filterData['TASK_DATE_CREATE_to'])) {
            $taskFilter['<=CREATED_DATE'] = $filterData['TASK_DATE_CREATE_to'];
        } elseif (!empty($filterData['OBRASH_BEGINDATE_to'])) {
            $taskFilter['<=CREATED_DATE'] = $filterData['OBRASH_BEGINDATE_to'];
        }
        if (empty($taskFilter)) {
            return [];
        } else {
            $taskFilter['%UF_CRM_TASK'] = 'D_';
        }
        try {
            $tasksResult = \Bitrix\Tasks\Internals\TaskTable::GetList([
                    'filter' => $taskFilter,
                    'select' => ['ID', 'TITLE', 'CREATED_DATE', 'RESPONSIBLE_ID', 'RESPONSIBLE', 'DEADLINE', 'CLOSED_DATE', 'UF_CRM_TASK', 'UF_VARIANT_OTVETA'],
                    'order' => ["CREATED_DATE" => "DESC"],
                ]
            );
        } catch (Main\ObjectPropertyException|Main\ArgumentException|Main\SystemException) {
            return [];
        }
        $tasks = [];
        while ($task = $tasksResult->fetch()) {
            if (!empty($task['UF_CRM_TASK'][0]) && str_contains($task['UF_CRM_TASK'][0], 'D_')) {
                $dealId = str_replace('D_', '', $task['UF_CRM_TASK'][0]);
                $tasks[$dealId] = $task;
            }
        }
        // Получение списка задач по фильтру (конец)

        // Получение списка пользователей (начало)
        $responsibleIds = array_column($tasks, 'RESPONSIBLE_ID');
        $assignedIds = array_column($deals, 'ASSIGNED_BY_ID');
        $usersAll = array_merge($responsibleIds, $assignedIds);
        unset($responsibleIds);
        unset($assignedIds);
        $usersClean = array_unique($usersAll);
        $users = self::getUsers($usersClean);
        unset($usersClean);
        // Получение списка пользователей (конец)

        // Получение массива компаний (начало)
        $dealsCompany = array_column($deals, 'COMPANY_ID');
        $companies = self::getCompany($dealsCompany);
        unset($dealsCompany);
        // Получение массива компаний (конец)

        // Получение массива групп тем обращений (начало)
        $themesGroup = self::getGroupThemes();
        // Получение массива групп тем обращений (конец)

        // Получение массива тем обращений (начало)
        $themes = self::getThemes();
        // Получение массива тем обращений (конец)

        $flatStatuses = \CCrmStatus::GetStatus('DEAL_STAGE');

        $variantOtveta = self::getPossibleAnswers();

        $repeatDeals = $this->getRepeatDeals($filterData["TASK_DATE_CREATE_from"], $filterData["TASK_DATE_CREATE_to"]);

        $reportAssembly = [];
        foreach ($deals as $deal) {
            $report['OBRASH_ID'] = $deal['ID'];
            $report['OBRASH_BEGINDATE'] = $deal['BEGINDATE'];
            $report['OBRASH_ASSIGNED_BY_ID'] = $users[$deal['ASSIGNED_BY_ID']]['NAME'];
            $report['OBRASH_UF_CRM_1616430648614'] = $deal['UF_CRM_1616430648614'];
            $report['Company_UF_CRM_1618837700008'] = $companies[$deal['COMPANY_ID']]['UF_CRM_1618837700008'];
            $report['OBRASH_UF_CRM_1614588720886'] = $deal['UF_CRM_1614588720886'];
            $report['OBRASH_UF_CRM_1615483178917'] = $deal['UF_CRM_1615483178917'];
            $report['OBRASH_UF_CRM_1614588731051'] = $deal['UF_CRM_1614588731051'];
            $report['OBRASH_UF_CRM_1614588736293'] = $deal['UF_CRM_1614588736293'];
            $report['OBRASH_UF_CRM_GROUP_THEME'] = $themesGroup[$deal['UF_CRM_GROUP_THEME']]['NAME'];
            $report['OBRASH_UF_CRM_THEME_OBRASHCHENIYA'] = $themes[$deal['UF_CRM_THEME_OBRASHCHENIYA']]['NAME'];
            $report['OBRASH_COMMENTS'] = $deal['COMMENTS'];
            $report['TASK_CREATED_DATE'] = !empty($tasks[$deal['ID']]['CREATED_DATE']) ? ($tasks[$deal['ID']]['CREATED_DATE'])->format('d.m.Y') : '';
            $report['DepNames'] = !empty($users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['DEPARTMENT_NAME']) ? $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['DEPARTMENT_NAME'][1]["NAME"] . ' / ' . $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['DEPARTMENT_NAME'][0]["NAME"] : '';
            $report['TASK_RESPONSIBLE_ID'] = !empty($users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['NAME']) ? $users[$tasks[$deal['ID']]['RESPONSIBLE_ID']]['NAME'] : '';
            $report['TASK_DEADLINE'] = $tasks[$deal['ID']]['DEADLINE'] ? ($tasks[$deal['ID']]['DEADLINE'])->format('d.m.Y') : '';
            $report['TASK_CLOSEDDATE'] = $tasks[$deal['ID']]['CLOSED_DATE'] ? ($tasks[$deal['ID']]['CLOSED_DATE'])->format('d.m.Y') : '';
            $report['OBRASH_STAGE'] = !empty($deal['UF_CRM_1638188539707']) ? $deal['UF_CRM_1638188539707'] : $flatStatuses[$deal['STAGE_ID']]['NAME'];
            $report['Company_UF_CRM_1624979509'] = $companies[$deal['COMPANY_ID']]['UF_CRM_1624979509'];
            $report['UF_RESPONSE_METHOD'] = !empty($variantOtveta[$tasks[$deal['ID']]['UF_VARIANT_OTVETA']]) ? $variantOtveta[$tasks[$deal['ID']]['UF_VARIANT_OTVETA']] : '';
            $daysDiff = null;
            if (!empty($tasks[$deal['ID']]['CLOSED_DATE'])) {
                $dateStart = new \Bitrix\Main\Type\DateTime($deal['BEGINDATE']);
                $interval = $tasks[$deal['ID']]['CLOSED_DATE']->getTimestamp() - $dateStart->getTimestamp();
                $daysDiff = floor($interval / (60 * 60 * 24));
            }
            $report['CLOSE_10'] = $daysDiff !== null & $daysDiff <= 10 ? 'Да' : '';
            $report['CLOSE_30'] = $daysDiff !== null & $daysDiff >= 10 && $daysDiff <= 30 ? 'Да' : '';
            $report['CLOSE_MORE_30'] = $daysDiff !== null & $daysDiff > 30 ? 'Да' : '';
            $report['INTERMEDIATE_RESPONSE'] = $deal['UF_CRM_DEAL_AUTOANSWER_STATUS'] ? 'Да' : '';
            $countResult = $repeatDeals[$deal['ID']]['REPEAT_DEAL'];
            $report['REPEATED_REQUESTS'] = $countResult > 1 ? 'Да' : '';

            if (!$parameters) {
                $reportAssembly[] = ['data' => $report];
            } else {
                $reportAssembly[] = $report;
            }
        }
        return $reportAssembly;
    }

    /**
     * @return array[]
     */
    private static function getColumn(): array
    {
        $column = [
            ['id' => 'OBRASH_ID', 'name' => 'Номер обращения потребителя', 'sort' => 'OBRASH_ID', 'default' => true],
            ['id' => 'OBRASH_BEGINDATE', 'name' => 'Дата обращения потребителя', 'sort' => 'OBRASH_BEGINDATE', 'default' => true],
            ['id' => 'OBRASH_ASSIGNED_BY_ID', 'name' => 'ФИО регистратора (фронт- офис)', 'sort' => 'OBRASH_ASSIGNED_BY_ID', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_1616430648614', 'name' => 'Источник поступления обращения (канал связи)', 'sort' => 'OBRASH_UF_CRM_1616430648614', 'default' => true],

            ['id' => 'Company_UF_CRM_1618837700008', 'name' => 'Код района', 'sort' => 'Company_UF_CRM_1618837700008', 'default' => true],

            ['id' => 'OBRASH_UF_CRM_1614588720886', 'name' => 'Лицевой счёт', 'sort' => 'OBRASH_UF_CRM_1614588720886', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_1615483178917', 'name' => 'Код Услуги', 'sort' => 'OBRASH_UF_CRM_1615483178917', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_1614588731051', 'name' => 'ФИО', 'sort' => 'OBRASH_UF_CRM_1614588731051', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_1614588736293', 'name' => 'Адрес', 'sort' => 'OBRASH_UF_CRM_1614588736293', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_GROUP_THEME', 'name' => 'Группа тем', 'sort' => 'OBRASH_UF_CRM_GROUP_THEME', 'default' => true],
            ['id' => 'OBRASH_UF_CRM_THEME_OBRASHCHENIYA', 'name' => 'Тема обращения', 'sort' => 'OBRASH_UF_CRM_THEME_OBRASHCHENIYA', 'default' => true],
            ['id' => 'OBRASH_COMMENTS', 'name' => 'Комментарий', 'sort' => 'OBRASH_COMMENTS', 'default' => true],

            ['id' => 'TASK_CREATED_DATE', 'name' => 'Дата постановки задачи в Бэкофис', 'sort' => 'TASK_CREATED_DATE', 'default' => true],

            ['id' => 'DepNames', 'name' => 'Сектор/группа (маршрут)', 'sort' => 'DepNames', 'default' => true],

            ['id' => 'TASK_RESPONSIBLE_ID', 'name' => 'ФИО ответственного (Бэк-офис)', 'sort' => 'TASK_RESPONSIBLE_ID', 'default' => true],
            ['id' => 'TASK_DEADLINE', 'name' => 'Плановый срок ответа (дата)', 'sort' => 'TASK_DEADLINE', 'default' => true],
            ['id' => 'TASK_CLOSEDDATE', 'name' => 'Фактический срок ответа (дата)', 'sort' => 'TASK_CLOSEDDATE', 'default' => true],

            ['id' => 'OBRASH_STAGE', 'name' => 'Статус обращения (в работе/закрытые)', 'sort' => 'OBRASH_STAGE', 'default' => true],
            ['id' => 'Company_UF_CRM_1624979509', 'name' => 'ЕЛС (единый лицевой счет)', 'sort' => 'Company_UF_CRM_1624979509', 'default' => true],
            ['id' => 'UF_RESPONSE_METHOD', 'name' => 'Способ ответа', 'default' => true],
            ['id' => 'CLOSE_10', 'name' => 'Закрыто в периоде 0-10 дней', 'default' => true],
            ['id' => 'CLOSE_30', 'name' => 'Закрыто в периоде 10-30 дней', 'default' => true],
            ['id' => 'CLOSE_MORE_30', 'name' => 'Закрыто в периоде более 30 дней', 'default' => true],
            ['id' => 'INTERMEDIATE_RESPONSE', 'name' => 'Промежуточный ответ', 'default' => true],
            ['id' => 'REPEATED_REQUESTS', 'name' => 'Повторные обращения по одной теме за последние 3 месяца', 'default' => true],

        ];
        return $column;
    }

    /**
     * @param array $filter
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getTasks(array $filter)
    {
        $tasksList = [];
        $filterSet = [];
        //var_dump($filter);
        if ($filter['TASK_DATE_CREATE_from'] && $filter['TASK_DATE_CREATE_to']) {
            $filterSet["><CREATED_DATE"] = [
                $filter['TASK_DATE_CREATE_from'],
                $filter['TASK_DATE_CREATE_to']
            ];
        }
        if ($filter['DEAL_ID']) {
            $filterSet['=UF_CRM_TASK'] = 'D_' . $filter['DEAL_ID'];
        }
        if (!$filterSet) {
            return [];
        }
        $tasksObj = \Bitrix\Tasks\Internals\TaskTable::GetList(array(
                "filter" => $filterSet,
                "select" => array(
                    "ID", "TITLE",
                    "CREATED_DATE", "RESPONSIBLE_ID", "RESPONSIBLE", "DEADLINE", "CLOSED_DATE", "UF_CRM_TASK", "UF_VARIANT_OTVETA"
                ),
                "order" => array("CREATED_DATE" => "DESC"),
                "count_total" => true,
                'limit' => $this->arResult['NAV']->getLimit(),
                'offset' => $this->arResult['NAV']->getOffset(),
            )
        );
        $this->arResult['NAV']->setRecordCount($tasksObj->getCount());
        while ($task = $tasksObj->fetch()) {
            if ($task['UF_CRM_TASK']) {
                $crm = str_replace('D_', '', $task['UF_CRM_TASK'][0]);
                $tasksList[$crm] = $task;
            }
        }
        return $tasksList;
    }

    /**
     * @param $responsibleIds
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getUsers($responsibleIds): array
    {
        $usersList = [];
        $userObj = \Bitrix\Main\UserTable::getList(
            array(
                "select" => array("ID", "NAME", "SECOND_NAME", "LAST_NAME", "UF_DEPARTMENT"),
                "filter" => array("ID" => $responsibleIds),
                "order" => array("ID" => "ASC")
            )
        );
        while ($users = $userObj->fetch()) {
            $usersList[$users['ID']]['NAME'] = $users["NAME"] . " " . $users["SECOND_NAME"] . " " . $users["LAST_NAME"];
            $usersList[$users['ID']]['DEPARTMENT_NAME'] = \Bitrix\Main\UserUtils::getDepartmentNames($users["UF_DEPARTMENT"]);
        }
        return $usersList;
    }

    /**
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getThemes(): array
    {
        $themes = [];
        $themesList = \Bitrix\Iblock\Elements\ElementThemesdealTable::getList([
            'select' => ['ID', 'NAME'],
            'order' => ['NAME' => 'ASC'],
            'filter' => ['ACTIVE' => true]
        ])->fetchAll();
        foreach ($themesList as $theme) {
            $themes[$theme['ID']] = $theme;
        }
        return $themes;
    }

    /**
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private static function getGroupThemes(): array
    {
        $themes = [];
        $themesList = \Bitrix\Iblock\Elements\ElementGroupthemsTable::getList([
            'select' => ['ID', 'NAME'],
            'order' => ['NAME' => 'ASC'],
            'filter' => ['ACTIVE' => true]
        ])->fetchAll();
        foreach ($themesList as $theme) {
            $themes[$theme['ID']] = $theme;
        }
        return $themes;
    }

    /**
     * @return array
     * @throws Main\ArgumentException
     * @throws Main\ObjectPropertyException
     * @throws Main\SystemException
     */
    private static function getPossibleAnswers(): array
    {
        $possibleAnswer = [];
        $filter = [
            '=ENTITY_ID' => Crm\Integration\TaskManager::TASK_USER_FIELD_ENTITY_ID,
            '=FIELD_NAME' => 'UF_VARIANT_OTVETA',
        ];
        $userField = Main\UserFieldTable::getList([
            'filter' => $filter,
        ])->fetch();
        $listImpossibleAnswer = UserFieldTable::getFieldData($userField['ID']);
        foreach ($listImpossibleAnswer['ENUM'] as $option) {
            $possibleAnswer[$option['ID']] = $option['VALUE'];
        }
        return $possibleAnswer;
    }

    /**
     * @param $companyIds
     * @return array
     */
    private static function getCompany($companyIds): array
    {
        $companies = [];
        $filter = array("ID" => $companyIds, "CHECK_PERMISSIONS" => "N");
        $select = array("ID", "TITLE", "UF_CRM_1618837700008", "UF_CRM_1624979509");

        $companiesObj = CCrmCompany::GetList(array(), $filter, $select);
        while ($company = $companiesObj->Fetch()) {
            $companies[$company['ID']] = $company;
        }
        return $companies;
    }

    /**
     * @param $dealsIds
     * @return array
     */
    private static function getDealsFactory($dealsIds)
    {
        $result = [];
        $dealFactory = Service\Container::getInstance()->getFactory(\CCrmOwnerType::Deal);
        $filter = array(
            "ID" => $dealsIds,
            // "CHECK_PERMISSIONS" => "N", //не проверять права доступа текущего пользователя
            'CATEGORY_ID' => 0,
        );
        $select = array(
            "ID",
            "TITLE",
            'DATE_CREATE',
            "BEGINDATE",
            "ASSIGNED_BY_ID",
            "UF_CRM_1616430648614",
            "UF_CRM_1614588720886",
            "UF_CRM_1614588731051",
            "UF_CRM_1614588736293",
            "UF_CRM_1615483178917", //-- код услуги
            "UF_CRM_GROUP_THEME",
            "UF_CRM_THEME_OBRASHCHENIYA",
            "COMMENTS",
            "COMPANY_ID",
            "STAGE_ID",
            "CATEGORY_ID",
            "STAGE_SEMANTIC_ID",
            "UF_RESPONSE_METHOD",
            'UF_CRM_DEAL_AUTOANSWER_STATUS',
            'UF_CRM_1638188539707'
        );
        $dealItems = $dealFactory->getItems(['filter' => $filter, 'select' => $select]);
        foreach ($dealItems as $deal) {
            $result[] = $deal->getCompatibleData();
        }
        return $result;
    }

    /**
     * @param $filter
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    private function getDataExcel($filter): array
    {
        $tasksList = [];
        $tasksObj = \Bitrix\Tasks\Internals\TaskTable::GetList(array(
                "filter" => array(
                    "><CREATED_DATE" => [
                        $filter['TASK_DATE_CREATE_from'],
                        $filter['TASK_DATE_CREATE_to']
                    ],
                    //"%UF_CRM_TASK" => 'D_',git
                ),
                "select" => array(
                    "ID", "TITLE",
                    "CREATED_DATE", "RESPONSIBLE_ID", "RESPONSIBLE", "DEADLINE", "CLOSED_DATE", "UF_CRM_TASK", "UF_VARIANT_OTVETA"
                ),
                "order" => array("CREATED_DATE" => "DESC"),
            )
        );
        while ($task = $tasksObj->fetch()) {
            if ($task['UF_CRM_TASK']) {
                $crm = str_replace('D_', '', $task['UF_CRM_TASK'][0]);
                $tasksList[$crm] = $task;
            }
        }
        return $tasksList;
    }

    /**
     * @return array
     * @throws \Bitrix\Main\ArgumentException
     * @throws \Bitrix\Main\ObjectPropertyException
     * @throws \Bitrix\Main\SystemException
     */
    public function downloadExcelAction(): array
    {

        $filter = (new Bitrix\Main\UI\Filter\Options('filterreportzni712663'))->getFilter([]);
        /*$request = \Bitrix\Main\Context::getCurrent()->getRequest();
        $dataForm = $request->getPostList()->toArray();
        $filter = $dataForm['params'];*/
        //return true;
        if (!empty($filter['TASK_DATE_CREATE_from']) || !empty($filter['TASK_DATE_CREATE_to']) || !empty($filter['DEAL_ID'])) {
            $data = $this->getDataByTasks($filter, 'All');
            $dateFrom = date('d.m.Y', strtotime($filter['TASK_DATE_CREATE_from']));
            $dateTo = date('d.m.Y', strtotime($filter['TASK_DATE_CREATE_to']));
        } else {
            if (!empty($filter['OBRASH_BEGINDATE_from']) || !empty($filter['OBRASH_BEGINDATE_to'])) {
                $data = $this->getDataByDeals($filter, 'All');
                $dateFrom = date('d.m.Y', strtotime($filter['OBRASH_BEGINDATE_from']));
                $dateTo = date('d.m.Y', strtotime($filter['OBRASH_BEGINDATE_to']));
            } else {
                $data = [];
            }
        }
        $excelObj = new Lib\XLSXWriter();
        $report = 'Отчёт';
        if (!empty($dateFrom)) {
            $report .= ' с ' . $dateFrom;
            if (!empty($dateTo)) {
                $report .= ' по ' . $dateTo;

            }
        } elseif (!empty($dateTo)) {
            $report = ' по ' . $dateTo;
        }

        $filename = $report . '.xlsx'; //Имя сформированного файла

        $excelObj->setAuthor('УЭС'); //Автор документа

        $header = self::getHeaderExcel();

        //Добавление строки из ранее сформированного массива
        $excelObj->writeSheet($data, $report, $header);
        $excelObj->writeToFile('/home/bitrix/www/upload/' . $filename);
        $param['STATUS'] = 'FINISH';
        $param['URL'] = '/upload/' . $filename;
        $param['FILE_NAME'] = end(explode('/', $param['URL']));
        return $param;
    }

    /**
     * @return array
     */
    private static function getHeaderExcel(): array
    {
        $header = [
            'Номер обращения потребителя' => 'string',
            'Дата обращения потребителя' => 'string',
            'ФИО регистратора (фронт- офис)' => 'string',
            'Источник поступления обращения (канал связи)' => 'string',

            'Код района' => 'string',

            'Лицевой счёт' => 'string',
            'Код Услуги' => 'string',
            'ФИО' => 'string',
            'Адрес' => 'string',
            'Группа тем' => 'string',
            'Тема обращения' => 'string',
            'Комментарий' => 'string',

            'Дата постановки задачи в Бэкофис' => 'string',

            'Сектор/группа (маршрут)' => 'string',

            'ФИО ответственного (Бэк-офис)' => 'string',
            'Плановый срок ответа (дата)' => 'string',
            'Фактический срок ответа (дата)' => 'string',

            'Статус обращения (в работе/закрытые)' => 'string',
            'ЕЛС (единый лицевой счет)' => 'string',
            'Способ ответа' => 'string',
            'Закрыто в периоде 0-10 дней' => 'string',
            'Закрыто в периоде 10-30 дней' => 'string',
            'Закрыто в периоде более 30 дней' => 'string',
            'Промежуточный ответ' => 'string',
            'Повторные обращения по одной теме за последние 3 месяца' => 'string',
        ];

        return $header;
    }

    /**
     * @return array
     */
    public function configureActions()
    {
        return [];
    }

    /**
     * @param $dateBegine
     * @param $dateEnd
     * @return array
     * @throws Main\ObjectException
     */
    private function getRepeatDeals($dateBegine, $dateEnd)
    {
        if (!$dateBegine && !$dateEnd) {
            $dateBegine = $dateEnd = date('d.m.Y');
            //$dateBegine = $dateEnd = '01.05.2024';
        }
        $result = [];
        $dateBegine = (new \Bitrix\Main\Type\DateTime($dateBegine))->add('-3 months')->format('Y-m-d');
        $dateEnd = (new \Bitrix\Main\Type\DateTime($dateEnd))->format('Y-m-d');
        global $DB;
        $strSql = "
SELECT t1.ID, t1.TITLE, t1.DATE_CREATE, t1.BEGINDATE, t1.ASSIGNED_BY_ID, t2.UF_CRM_1614588720886, COUNT(*) AS REPEAT_DEAL FROM siteadmin.b_crm_deal t1
LEFT JOIN siteadmin.b_uts_crm_deal t2 ON t1.ID = t2.VALUE_ID 
WHERE t1.DATE_CREATE >= '" . $dateBegine . "' AND t1.DATE_CREATE <= '" . $dateEnd . "'
GROUP BY t2.UF_CRM_1614588720886
";
        $res = $DB->Query($strSql, false, $err_mess . __LINE__);
        while ($row = $res->Fetch()) {
            $result[$row['ID']] = $row;
        }
        return $result;
    }
}