<?php

namespace Local\services\service_deal;

use Bitrix\Crm\Item;
use Bitrix\Crm\Service\Container;
use Bitrix\Crm\Service\Factory;
use Bitrix\Crm\StatusTable;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Tasks\Internals\Task\LogTable;
use Bitrix\Tasks\Internals\TaskTable;
use CCrmOwnerType;

class RepeatedDealDefinition
{
    private array $sourceList;
    private bool $dealHaveTask;
    private int $currentDealId;
    private Factory $dealFactory;
    private Item $currentDealItem;
    private array $currentDealData;
    private array $currentCompanyData;
    private bool $technicalCompany;

    /**
     * @param int $dealId
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function __construct(int $dealId)
    {
        Loader::includeModule('tasks');
        Loader::includeModule('crm');

        $this->currentDealId = $dealId;

        if (empty($this->sourceList = $this->getSourcesNames())) {
            throw new SystemException('Был получен пустой массив каналов связи.');
        }

        $this->dealFactory = Container::getInstance()->getFactory(CCrmOwnerType::Deal);
        if (empty($this->dealFactory)) throw new SystemException();
        $this->currentDealItem = $this->dealFactory->getItem($dealId);
        if (empty($this->currentDealItem)) throw new SystemException();
        $this->currentDealData = $this->currentDealItem->getData();
        $this->dealHaveTask = $this->doesCurrentDealHaveTask($dealId);

        if (empty($this->currentDealData['COMPANY_ID'])) throw new SystemException('В текущем обращении нет объекта.');
        $companyFactory = Container::getInstance()->getFactory(CCrmOwnerType::Company);
        if (empty($companyFactory)) throw new SystemException();
        $companyItem = $companyFactory->getItem($this->currentDealData['COMPANY_ID']);
        unset($companyFactory);
        if (empty($companyItem)) throw new SystemException();
        $this->currentCompanyData = $companyItem->getCompatibleData();
        unset($companyItem);
        if (empty($this->currentCompanyData)) throw new SystemException();

        if (str_contains($this->currentCompanyData['TITLE'], 'Техническ')) {
            $this->technicalCompany = true;
        } else {
            $this->technicalCompany = false;
        }
    }

    /**
     * Возвращает массив всех названий каналов
     * связи, которые есть в системе.
     *
     * @return array
     * @throws SystemException
     * @throws ObjectPropertyException
     * @throws ArgumentException
     */
    private function getSourcesNames(): array
    {
        $result = [];
        if (empty($this->sourceList)) {
            $statusTableResult = StatusTable::getList(['filter' => ['ENTITY_ID' => 'SOURCE'], 'select' => ['STATUS_ID', 'NAME']])->fetchAll();
            foreach ($statusTableResult as $source) {
                $result[$source['STATUS_ID']] = $source['NAME'];
            }
        } else {
            $result = $this->sourceList;
        }
        return $result;
    }

    /**
     * Возвращает true, если со сделкой связана задача.
     *
     * @param int $dealID
     * @return bool
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function doesCurrentDealHaveTask(int $dealID): bool
    {
        $tasksFound = 0;
        $taskTableResult = TaskTable::getList([
            'select' => [
                'ID'
            ],
            'filter' => [
                'UF_CRM_TASK' => 'D_' . $dealID,
            ],
            'order' => [
                'ID' => 'DESC',
            ],
        ]);
        foreach ($taskTableResult as $ignored) {
            $tasksFound++;
        }
        unset($taskTableResult);
        if ($tasksFound > 0) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * По переданным параметрам проверяет, является ли
     * сделка повторной и записывает результат в поля сделки.
     *
     * @param array $paramsSet
     * @return void
     * @throws ArgumentException
     * @throws SystemException
     */
    public function isDealRepeated(array $paramsSet): void
    {
        $needSave = false;

        foreach ($paramsSet as $params) {
            if (empty($params['fieldResult'])) continue;

            if ($params['checkType'] == 'backOffice') {
                $dealRepeatedBackOffice = $this->isDealRepeatedBackOffice($params);
                $this->currentDealItem->set($params['fieldResult'], $dealRepeatedBackOffice);

                $needSave = true;
            }
        }

        foreach ($paramsSet as $params) {
            if (empty($params['fieldResult']) || empty($params['fieldSource'])) continue;

            if ($params['checkType'] == 'onTheme' || $params['checkType'] == 'onGroup') {
                if (empty($dealRepeatedBackOffice)) {
                    $previousDealsSources = $this->getPreviousDealsSources($params);
                    $this->currentDealItem->set($params['fieldSource'], $previousDealsSources);

                    if (!empty($previousDealsSources)) {
                        $this->currentDealItem->set($params['fieldResult'], true);
                    } else {
                        $this->currentDealItem->set($params['fieldResult'], false);
                    }
                } else {
                    $this->currentDealItem->set($params['fieldSource'], '');
                    $this->currentDealItem->set($params['fieldResult'], false);
                }

                $needSave = true;
            }
        }

        if ($needSave) {
            $updateOperation = $this->dealFactory->getUpdateOperation($this->currentDealItem)
                ->disableCheckAccess()
                ->disableCheckFields()
                ->disableBizProc()
                ->disableAutomation();
            $updateResult = $updateOperation->launch();
            if (!$updateResult->isSuccess()) {
                throw new SystemException('Не удалось обновить текущее обращение.');
            }
        }
    }

    /**
     * Если сделка считается повторной, тогда
     * метод возвращает true и записывает 1
     * в первую сделку.
     *
     * @param array $params
     * @return bool
     * @throws ArgumentException
     * @throws SystemException
     */
    private function isDealRepeatedBackOffice(array $params): bool
    {
        if (empty($params['startDate']) || empty($params['endDate']) || empty($params['exclusionPeriodStartDate']) || $this->technicalCompany) return false;

        $filter = $this->getFilterByCheckType($params);

        $itmDeals = $this->dealFactory->getItems(['filter' => $filter, 'select' => ['ID', 'DATE_CREATE', 'STAGE_SEMANTIC_ID'], 'order' => ['ID' => 'ASC']]);

        $needCheckDeals = [];
        $previousDeals = [];
        foreach ($itmDeals as $itmDeal) {
            if (empty($itmDeal['DATE_CREATE'])) {
                continue;
            } else {
                $beginDate = $itmDeal['DATE_CREATE']->format('d.m.Y');
            }

            // В текущем обращении есть задача
            if ($this->dealHaveTask) {
                // В текущем обращении есть задача и предыдущее обращение "открыто" (в работе)
                if ($itmDeal['STAGE_SEMANTIC_ID'] == 'P') {
                    // В текущем обращении есть задача, предыдущее обращение "открыто"
                    // (в работе) и дата создания предыдущего обращения попадает в период-исключение
                    if (strtotime($beginDate) < strtotime($params['exclusionPeriodStartDate'])) {
                        $previousDeals[] = $itmDeal['ID'];
                    }
                } // В текущем обращении есть задача и предыдущее обращение закрыто
                else {
                    $needCheckDeals[] = ['ID' => 'D_' . $itmDeal['ID'], 'DATE_CREATE' => $beginDate, 'STAGE_SEMANTIC_ID' => $itmDeal['STAGE_SEMANTIC_ID']];
                }
            } // В текущем обращении нет задачи
            else {
                $needCheckDeals[] = ['ID' => 'D_' . $itmDeal['ID'], 'DATE_CREATE' => $beginDate, 'STAGE_SEMANTIC_ID' => $itmDeal['STAGE_SEMANTIC_ID']];
            }
        }

        // Проверка предыдущих обращений на наличие задачи
        if (!empty($needCheckDeals)) {
            $needCheckDealIds = array_column($needCheckDeals, 'ID');
            if (!empty($needCheckDealIds)) {
                $resTasks = TaskTable::getList([
                    'select' => [
                        'ID',
                        'UF_CRM_TASK'
                    ],
                    'filter' => [
                        'UF_CRM_TASK' => $needCheckDealIds,
                    ],
                    'order' => [
                        'ID' => 'ASC',
                    ],
                ]);
                $arrTasks = [];
                $checkDealsIds = [];
                while ($arrTask = $resTasks->fetch()) {
                    $arrTasks[] = $arrTask;
                    $checkDealsIds[] = $arrTask['UF_CRM_TASK'][0];
                }
                foreach ($needCheckDeals as $deal) {
                    // В текущем обращении есть задача и предыдущее обращение закрыто
                    if ($this->dealHaveTask) {
                        foreach ($arrTasks as $task) {
                            // В текущем обращении есть задача, предыдущее обращение закрыто и в предыдущем обращении есть задача
                            if ($task['UF_CRM_TASK'][0] == $deal['ID']) {
                                // Необходима проверка на наличие автоответа о недостающих документах
                                $needCheckTasks[] = ['TASK_ID' => $task['ID'], 'DEAL_ID' => substr($deal['ID'], 2)];
                            }
                        }
                    } // В текущем обращении нет задачи
                    else {
                        // В текущем обращении нет задачи, а в предыдущем обращении есть задача
                        if (in_array($deal['ID'], $checkDealsIds)) {
                            // В текущем обращении нет задачи, а в предыдущем обращении есть задача
                            // и дата создания старше 10 рабочих дней от текущего
                            if (strtotime($deal['DATE_CREATE']) < strtotime($params['exclusionPeriodStartDate'])) {
                                $previousDeals[] = substr($deal['ID'], 2);
                            }
                            // В текущем обращении нет задачи, а в предыдущем обращении есть задача,
                            // но дата создания предыдущего обращения меньше 10 рабочих дней от текущего обращения
                            else {
                                // В текущем обращении нет задачи, а в предыдущем обращении есть задача,
                                // но дата создания предыдущего обращения меньше 10 рабочих дней от текущего обращения
                                // и предыдущее обращение закрыто
                                if ($deal['STAGE_SEMANTIC_ID'] != 'P') {
                                    $previousDeals[] = substr($deal['ID'], 2);
                                }
                            }
                        }
                        // В текущем обращении нет задачи и в предыдущем обращении нет задачи
                        // Обращение повтор в блоке ФРОНТ, указывается канал первого обращения
                    }
                }
            }
        }

        if (!empty($needCheckTasks)) {
            $resNoDocTasks = LogTable::getList(['filter' => ['TASK_ID' => array_column($needCheckTasks, 'TASK_ID'), 'FIELD' => 'STAGE', 'TO_VALUE' => 'Нет документов'], 'select' => ['TASK_ID']])->fetchAll();
            $noDocTasksIds = array_column($resNoDocTasks, 'TASK_ID');
            foreach ($needCheckTasks as $taskAndDeal) {
                if (!in_array($taskAndDeal['TASK_ID'], $noDocTasksIds)) {
                    $previousDeals[] = $taskAndDeal['DEAL_ID'];
                }
            }
        }

        $result = false;
        if (!empty($previousDeals[0]) && !empty($params['fieldFirst'])) {
            $result = true;
            $dealItem = $this->dealFactory->getItem($previousDeals[0]);
            if (!empty($dealItem)) {
                $dealItem->set($params['fieldFirst'], '1');
                $updateOperation = $this->dealFactory->getUpdateOperation($dealItem)
                    ->disableCheckAccess()
                    ->disableCheckFields()
                    ->disableBizProc()
                    ->disableAutomation();
                $updateResult = $updateOperation->launch();
                if (!$updateResult->isSuccess()) {
                    throw new SystemException('Не удалось обновить обращение.');
                }
            }
        }

        return $result;
    }

    /**
     * Возвращает массив параметров для фильтра в зависимости от типа проверки.
     *
     * @param array $params
     * @return array
     * @throws ArgumentException
     */
    private function getFilterByCheckType(array $params): array
    {
        return match ($params['checkType']) {
            'onTheme' => [
                '!ID' => $this->currentDealId,
                '=CATEGORY_ID' => 0,
                '=COMPANY_ID' => $this->currentDealData['COMPANY_ID'],
                '=UF_CRM_THEME_OBRASHCHENIYA' => $this->currentDealData['UF_CRM_THEME_OBRASHCHENIYA'],
                '=STAGE_ID' => $this->currentDealData['STAGE_ID'],
                [
                    'LOGIC' => 'OR',
                    ['!UF_CRM_1618320132521' => $this->currentDealData['UF_CRM_1618320132521']],
                    ['UF_CRM_1618320132521' => '']
                ],
                '><DATE_CREATE' => [
                    $params['startDate'] . ' 00:00:00',
                    $params['endDate'] . ' 23:59:59'
                ]
            ],
            'backOffice' => [
                '!ID' => $this->currentDealId,
                '=CATEGORY_ID' => 0,
                '=COMPANY_ID' => $this->currentDealData['COMPANY_ID'],
                '=UF_CRM_THEME_OBRASHCHENIYA' => $this->currentDealData['UF_CRM_THEME_OBRASHCHENIYA'],
                [
                    'LOGIC' => 'OR',
                    ['!UF_CRM_1618320132521' => $this->currentDealData['UF_CRM_1618320132521']],
                    ['UF_CRM_1618320132521' => '']
                ],
                '><DATE_CREATE' => [
                    $params['startDate'] . ' 00:00:00',
                    $params['endDate'] . ' 23:59:59'
                ]
            ],
            'onGroup' => [
                '!ID' => $this->currentDealId,
                '=CATEGORY_ID' => 0,
                '=COMPANY_ID' => $this->currentDealData['COMPANY_ID'],
                '=UF_CRM_GROUP_THEME' => $this->currentDealData['UF_CRM_GROUP_THEME'],
                '=STAGE_ID' => $this->currentDealData['STAGE_ID'],
                [
                    'LOGIC' => 'OR',
                    ['!UF_CRM_1618320132521' => $this->currentDealData['UF_CRM_1618320132521']],
                    ['UF_CRM_1618320132521' => '']
                ],
                '><DATE_CREATE' => [
                    $params['startDate'] . ' 00:00:00',
                    $params['endDate'] . ' 23:59:59'
                ]
            ],
            default => throw new ArgumentException(),
        };
    }

    /**
     * Возвращает список каналов связи обращений
     * в хронологическом порядке (от старых к новым).
     *
     * @param array $params
     *
     * @return string
     * @throws ArgumentException
     * @throws SystemException
     */
    private function getPreviousDealsSources(array $params): string
    {
        $result = '';
        if (empty($params['startDate']) || empty($params['endDate']) || $this->technicalCompany) return $result;

        if ($this->dealHaveTask) return $result;

        $filter = $this->getFilterByCheckType($params);

        $previousDeals = [];
        $dealItems = $this->dealFactory->getItems(['filter' => $filter, 'select' => ['ID', 'SOURCE_ID'], 'order' => ['ID' => 'ASC']]);
        foreach ($dealItems as $dealItem) {
            $previousDeals[] = ['dealId' => $dealItem['ID'], 'sourceName' => $this->sourceList[$dealItem['SOURCE_ID']]];
        }

        foreach ($previousDeals as $previousDeal) {
            if ($result == '') {
                if (!empty($previousDeal['sourceName'])) {
                    $result = $previousDeal['sourceName'];
                } else {
                    $result = 'Не заполнено';
                }
            } else {
                if (!empty($previousDeal['sourceName'])) {
                    $result = $result . ', ' . $previousDeal['sourceName'];
                } else {
                    $result = ', Не заполнено';
                }
            }
        }

        if (!empty($previousDeals[0]['dealId']) && !empty($params['fieldFirst'])) {
            $dealItem = $this->dealFactory->getItem($previousDeals[0]['dealId']);
            if (!empty($dealItem)) {
                $dealItem->set($params['fieldFirst'], '1');
                $updateOperation = $this->dealFactory->getUpdateOperation($dealItem)
                    ->disableCheckAccess()
                    ->disableCheckFields()
                    ->disableBizProc()
                    ->disableAutomation();
                $updateResult = $updateOperation->launch();
                if (!$updateResult->isSuccess()) {
                    throw new SystemException('Не удалось обновить обращение.');
                }
            }
        }

        return $result;
    }
}