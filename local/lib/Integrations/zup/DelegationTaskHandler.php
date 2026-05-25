<?php

namespace Local\Integrations\zup;

use Bitrix\Highloadblock\DataManager;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Iblock\SectionTable;
use Bitrix\Intranet\UserAbsence;
use Bitrix\Main\ArgumentException;
use Bitrix\Main\ArgumentNullException;
use Bitrix\Main\ArgumentOutOfRangeException;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Main\ObjectPropertyException;
use Bitrix\Main\SystemException;
use Bitrix\Main\UserTable;
use Bitrix\Tasks\TaskTable;
use CBPDocument;
use CBPTaskService;
use CIBlockElement;
use CIntranetUtils;
use CTaskAssertException;
use CTaskItem;
use Exception;
use Local\Integrations\Tools\Loggers\LogToFile;

class DelegationTaskHandler
{
    /** @var int Идентификатор учётной записи генерального директора. */
    private const CEO_ID = 157;
    /** @var int Идентификатор учётной записи администратора портала. */
    private const PORTAL_ADMINISTRATOR_ID = 3073;
    /** @var int Тип задачи tasks для Highload-блока. */
    private const TASK_TYPE_TASKS = 852;
    /** @var int Тип задачи bizproc для Highload-блока. */
    private const TASK_TYPE_BIZPROC = 853;
    /** @var int Идентификатор Highload-блока "Список делегированных задач". */
    private const HLBLOCK_DELEGATEDTASKS_ID = 6;
    /** @var int Идентификатор подразделения "Группа CRM". */
    private const CRM_GROUP_SECTION_ID = 814;
    /** @var int Идентификатор значения "Да" свойства "Интегрировано с 1С:ЗУП". */
    private const ZUP_INTEGRATION_ID_TRUE = 288;
    /** @var int Идентификатор свойства "Пользователь" инфоблока "График отсутствий". */
    private const PROPERTY_ID_USER = 1;
    /** @var int Идентификатор свойства "Тип отсутствия" инфоблока "График отсутствий". */
    private const PROPERTY_ID_ABSENCE_TYPE = 7;
    /** @var int Идентификатор свойства "Интегрировано с 1С:ЗУП" инфоблока "График отсутствий". */
    private const PROPERTY_ID_ZUP_INTEGRATION = 503;

    private LogToFile $errorsLog;
    private LogToFile $taskDelegationLog;
    private DataManager|string $strEntityDataClass;

    public function __construct()
    {
        $this->errorsLog = new LogToFile('/home/bitrix/www/local/log/integrations/zup/task_delegation/task_delegation_errors');
        $this->taskDelegationLog = new LogToFile('/home/bitrix/www/local/log/integrations/zup/task_delegation/task_delegation_log');
    }

    /**
     * Запускает механизм делегирования задач по текущим актуальным отсутствиям из графика отсутствий.
     *
     * @return void
     * @throws Exception
     */
    public function addToTaskHandler(): void
    {
        $this->taskDelegationLog->logData('Механизм делегирования задач по текущим актуальным отсутствиям запущен.');
        // Подключаем необходимые модули
        if (!$this->includeModules(['tasks', 'bizproc', 'iblock', 'highloadblock', 'intranet'])) {
            return;
        }
        // Получаем массив с текущими отсутствиями.
        $currentAbsences = $this->getCurrentAbsences();
        $this->taskDelegationLog->logData('Количество текущих отсутствий: ' . count($currentAbsences) . ' шт.' . PHP_EOL);
        foreach ($currentAbsences as $absence) {
            if (empty($absence['userId'])) continue;
            $this->taskDelegationLog->logData('---Делегирование задач пользователя [' . $absence['userId'] . ']---');
            // Получаем заменяющего сотрудника пользователя, у которого сегодня отсутствие.
            try {
                $replacementUserId = $this->getReplacementUserId($absence['userId']);
                $this->taskDelegationLog->logData('Заменяющий сотрудник [' . $replacementUserId . '].');
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $this->errorsLog->logData($e->getMessage());
                continue;
            }
            // Получаем задачи в работе пользователя, у которого сегодня отсутствие.
            $uncompletedTasks = $this->getUserUncompletedTasks($absence['userId']);
            $this->taskDelegationLog->logData('Количество задач в работе у пользователя [' . $absence['userId'] . ']: ' . count($uncompletedTasks) . ' шт.');
            // Делегируем полученные задачи на заменяющего сотрудника.
            $delegatedTasks = $this->delegateTasks($uncompletedTasks, $absence['userId'], $replacementUserId);
            $this->taskDelegationLog->logData('Количество успешно делегированных задач с пользователя [' . $absence['userId'] . '] на пользователя [' . $replacementUserId . ']: ' . count($delegatedTasks) . ' шт.' . PHP_EOL);
            unset($uncompletedTasks);
            foreach ($delegatedTasks as $task) {
                // Проверяем были ли задача уже делегирована
                if ($this->hasTheTaskAlreadyBeenDelegated($task['taskId'])) {
                    $this->errorsLog->logData('Задача [' . $task['taskId'] . '] уже есть в Highload-блоке.');
                    continue;
                }
                // Добавляем информацию о делегированных задачах в Highload-блок.
                $addingResult = $this->addToHLBlock(['absenceId' => $absence['absenceId'], 'taskId' => $task['taskId'], 'responsibleId' => $absence['userId'], 'replacementUserId' => $replacementUserId, 'taskType' => $task['taskType']]);
                // Если добавить информацию в Highload-блок не получилось, возвращаем старого ответственного в задаче.
                if (!$addingResult) {
                    $this->delegateTasks([$task], $replacementUserId, $absence['userId']);
                }
            }
        }
        $this->taskDelegationLog->logData('Механизм делегирования задач по текущим актуальным отсутствиям остановлен.', null, true);
    }

    /**
     * Запускает механизм актуализации текущих делегированных задач,
     * и в случае неактуальности возвращает задачи с заменяющего сотрудника
     * на первоначального исполнителя.
     *
     * @return void
     * @throws Exception
     */
    public function checkCurrentDelegatedTasks(): void
    {
        $this->taskDelegationLog->logData('Механизм актуализации текущих задач запущен.');
        // Подключаем необходимые модули
        if (!$this->includeModules(['tasks', 'bizproc', 'iblock', 'highloadblock'])) {
            return;
        }
        // Получаем список делегированных задач из Highload-блока.
        $delegatedTasksByHL = $this->getDelegatedTasksByHL();
        $this->taskDelegationLog->logData('Количество делегированных задач на данный момент: ' . count($delegatedTasksByHL) . ' шт.');
        // Актуализируем список делегированных, оставляем только задачи в работе.
        $actualDelegatedTasks = $this->getUncompletedDelegatedTasks($delegatedTasksByHL);
        $this->taskDelegationLog->logData('Количество актуальных делегированных задач: ' . count($actualDelegatedTasks) . ' шт.');
        unset($delegatedTasksByHL);
        // Получаем список отсутствий по делегированным ранее задачам.
        $absences = $this->getAbsencesByDelegatedTasks($actualDelegatedTasks);
        $this->taskDelegationLog->logData('Количество отсутствий по делегированным задачам: ' . count($absences) . ' шт.');
        foreach ($actualDelegatedTasks as $actualDelegatedTask) {
            if (!array_key_exists($actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID'], $absences)) {
                $this->taskDelegationLog->logData('Отсутствие для записи Highload-блока [' . $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID'] . '] не найдено.');
                $delegatedTask = $this->delegateTasks(
                    [
                        [
                            'taskId' => $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID'],
                            'taskType' => $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_TYPE']
                        ]
                    ],
                    $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_REPLACEMENT_USER_ID'],
                    $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_RESPONSIBLE_ID']
                );
                if (!empty($delegatedTask)) {
                    $this->taskDelegationLog->logData('Задача [' . $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID'] . '] была успешно делегирована.');
                    try {
                        $this->strEntityDataClass::delete($actualDelegatedTask['ID']);
                        $this->taskDelegationLog->logData('Отсутствие [' . $actualDelegatedTask['ID'] . '] было успешно удалено.');
                    } catch (Exception $e) {
                        $this->errorsLog->logData('Ошибка при удалении элемента HL-блока: ' . $e->getMessage());
                    }
                }
            } else {
                if (strtotime($absences[$actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID']]['DATE_ACTIVE_TO']) < strtotime(date('d.m.Y')) ||
                    strtotime($absences[$actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID']]['DATE_ACTIVE_FROM']) > strtotime(date('d.m.Y'))) {
                    $this->taskDelegationLog->logData('Отсутствие для записи Highload-блока [' . $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID'] . '] больше не актуально.');
                    $delegatedTask = $this->delegateTasks(
                        [
                            [
                                'taskId' => $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID'],
                                'taskType' => $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_TYPE']
                            ]
                        ],
                        $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_REPLACEMENT_USER_ID'],
                        $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_RESPONSIBLE_ID']
                    );
                    if (!empty($delegatedTask)) {
                        $this->taskDelegationLog->logData('Задача [' . $actualDelegatedTask['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID'] . '] была успешно делегирована.');
                        try {
                            $this->strEntityDataClass::delete($actualDelegatedTask['ID']);
                            $this->taskDelegationLog->logData('Отсутствие [' . $actualDelegatedTask['ID'] . '] было успешно удалено.');
                        } catch (Exception $e) {
                            $this->errorsLog->logData('Ошибка при удалении элемента HL-блока: ' . $e->getMessage());
                        }
                    }
                }
            }
        }
        $this->taskDelegationLog->logData('Механизм актуализации текущих задач остановлен.', null, true);
    }

    /**
     * Возвращает true, если в Highload-блоке уже есть
     * запись с таким же идентификатором задачи.
     *
     * @param int $taskId
     * @return bool
     */
    private function hasTheTaskAlreadyBeenDelegated(int $taskId): bool
    {
        if (empty($taskId)) return false;

        if (empty($this->strEntityDataClass)) {
            try {
                $this->setDelegatedTasksDataClass();
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $this->errorsLog->logData($e->getMessage());
                return false;
            }
        }

        try {
            $delegatedTask = $this->strEntityDataClass::getList(['select' => ['ID'], 'filter' => ['UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID' => $taskId]])->fetch();
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            $this->errorsLog->logData($e->getMessage());
        }
        if (!empty($delegatedTask)) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Возвращает массив ранее делегированных задач.
     *
     * @return array
     */
    private function getDelegatedTasksByHL(): array
    {
        $result = [];

        if (empty($this->strEntityDataClass)) {
            try {
                $this->setDelegatedTasksDataClass();
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $this->errorsLog->logData($e->getMessage());
                return $result;
            }
        }

        try {
            // Получаем список элементов HL-блока
            $resData = $this->strEntityDataClass::getList([
                'select' => [
                    'ID',
                    'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID',
                    'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_RESPONSIBLE_ID',
                    'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_TYPE',
                    'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID',
                    'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_REPLACEMENT_USER_ID'
                ],
                'order' => [
                    'ID' => 'DESC'
                ],
            ]);
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            $this->errorsLog->logData('Ошибка при получении списка элементов HL-блока: ' . $e->getMessage());
            return $result;
        }
        while ($arrItem = $resData->Fetch()) {
            $result[] = $arrItem;
        }
        return $result;
    }

    /**
     * Возвращает массив отсутствий из графика отсутствий
     * по идентификаторам этих отсутствий сохранённых в
     * Highload-блоке "Список делегированных задач".
     *
     * @param array $actualDelegatedTasks
     * @return array
     */
    private function getAbsencesByDelegatedTasks(array $actualDelegatedTasks): array
    {
        $result = [];
        $absenceIDs = array_unique(array_column($actualDelegatedTasks, 'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID'));
        if (empty($absenceIDs)) return $result;
        $absenceList = CIBlockElement::GetList(
            ['ID' => 'DESC'],
            ['ID' => $absenceIDs],
            false,
            false,
            ['ID', 'DATE_ACTIVE_TO', 'DATE_ACTIVE_FROM']
        );
        unset($absenceIDs);
        while ($absence = $absenceList->Fetch()) {
            $result[$absence['ID']] = $absence;
        }
        return $result;
    }

    /**
     * @param array $delegatedTasksByHL
     * @return array
     */
    private function getUncompletedDelegatedTasks(array $delegatedTasksByHL): array
    {
        $result = [];

        if (empty($delegatedTasksByHL)) {
            return $result;
        }

        $taskTypeField = 'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_TYPE';
        $taskIdField = 'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID';
        $replacementUserIdField = 'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_REPLACEMENT_USER_ID';

        $bpTasksByHL = [];

        foreach ($delegatedTasksByHL as $delegatedTask) {
            $taskType = (string)($delegatedTask[$taskTypeField] ?? '');
            $taskId = (int)($delegatedTask[$taskIdField] ?? 0);
            $replacementUserId = (int)($delegatedTask[$replacementUserIdField] ?? 0);

            if ($taskId <= 0 || $replacementUserId <= 0) {
                $this->errorsLog->logData(
                    'Некорректная запись HL-блока делегированных задач: ' . print_r($delegatedTask, true)
                );
                continue;
            }

            if ($taskType === (string)self::TASK_TYPE_TASKS) {
                try {
                    $taskRow = TaskTable::getList([
                        'filter' => [
                            '=ID' => $taskId,
                            '!STATUS' => 5,
                            '=RESPONSIBLE_ID' => $replacementUserId,
                        ],
                        'select' => ['ID'],
                        'limit' => 1,
                    ])->fetch();
                } catch (ObjectPropertyException | ArgumentException | SystemException $e) {
                    $this->errorsLog->logData(
                        'Ошибка при проверке задачи ID=' . $taskId . ': ' . $e->getMessage()
                    );

                    continue;
                }

                if (!empty($taskRow['ID'])) {
                    $result[] = $delegatedTask;
                } else {
                    $this->deleteDelegatedTaskHLRow($delegatedTask);
                }

                continue;
            }

            if ($taskType === (string)self::TASK_TYPE_BIZPROC) {
                $bpTasksByHL[] = $delegatedTask;
                continue;
            }

            $this->errorsLog->logData(
                'Неизвестный тип делегированной задачи в HL-блоке: ' . print_r($delegatedTask, true)
            );
        }

        if (!empty($bpTasksByHL)) {
            $bpTasksGroupedByReplacementUser = [];

            foreach ($bpTasksByHL as $bpTaskByHL) {
                $taskId = (int)($bpTaskByHL[$taskIdField] ?? 0);
                $replacementUserId = (int)($bpTaskByHL[$replacementUserIdField] ?? 0);

                if ($taskId <= 0 || $replacementUserId <= 0) {
                    continue;
                }

                $bpTasksGroupedByReplacementUser[$replacementUserId][$taskId] = $taskId;
            }

            $actualBpTaskIds = [];

            $bpTaskService = new CBPTaskService();

            foreach ($bpTasksGroupedByReplacementUser as $replacementUserId => $bpTaskIds) {
                try {
                    $bpTaskServiceResult = $bpTaskService->GetList(
                        ['ID' => 'DESC'],
                        [
                            'ID' => array_values($bpTaskIds),
                            'STATUS' => '0',
                            'USER_ID' => $replacementUserId,
                            'CHECK_PERMISSIONS' => 'N',
                        ]
                    );

                    while ($bpTask = $bpTaskServiceResult->Fetch()) {
                        $actualBpTaskIds[(int)$bpTask['ID']] = true;
                    }
                } catch (SystemException $e) {
                    $this->errorsLog->logData(
                        'Ошибка при получении списка заданий бизнес-процессов для пользователя ID='
                        . $replacementUserId . ': ' . $e->getMessage()
                    );

                    /*
                     * Важно:
                     * если не смогли проверить задания БП, лучше не удалять HL-записи по ним,
                     * чтобы случайно не потерять информацию о делегировании.
                     */
                    continue;
                }
            }

            foreach ($bpTasksByHL as $bpTaskByHL) {
                $taskId = (int)($bpTaskByHL[$taskIdField] ?? 0);

                if ($taskId > 0 && isset($actualBpTaskIds[$taskId])) {
                    $result[] = $bpTaskByHL;
                } else {
                    $this->deleteDelegatedTaskHLRow($bpTaskByHL);
                }
            }
        }

        return $result;
    }

    /**
     * @param array $delegatedTask
     * @return void
     */
    private function deleteDelegatedTaskHLRow(array $delegatedTask): void
    {
        $hlElementId = (int)($delegatedTask['ID'] ?? 0);

        if ($hlElementId <= 0) {
            $this->errorsLog->logData(
                'Не удалось удалить элемент HL-блока: отсутствует ID. Данные: '
                . print_r($delegatedTask, true)
            );

            return;
        }

        try {
            $this->strEntityDataClass::delete($hlElementId);
        } catch (ObjectPropertyException | ArgumentException | SystemException $e) {
            $this->errorsLog->logData(
                'Ошибка при удалении элемента HL-блока ID=' . $hlElementId . ': ' . $e->getMessage()
            );
        }
    }

    /**
     * Возвращает ID заменяющего сотрудника пользователя.
     *
     * @param int $userId
     * @return int
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    public function getReplacementUserId(int $userId): int
    {
        $replacementUserId = UserTable::getList(['filter' => ['ID' => $userId], 'select' => ['UF_REPLACEMENT_USER']])->fetch()['UF_REPLACEMENT_USER'];
        if (
            !empty($replacementUserId) &&
            $replacementUserId != $userId &&
            $replacementUserId != self::CEO_ID &&
            UserTable::getList(['filter' => ['ID' => $replacementUserId], 'select' => ['ACTIVE']])->fetch()['ACTIVE'] != 'N' &&
            !CIntranetUtils::IsUserAbsent($replacementUserId)
        ) {
            $result = $replacementUserId;
        } else {
            $managerId = $this->getUserManagerID($userId);
            if ($managerId != self::CEO_ID) {
                $result = $managerId;
            } else {
                throw new SystemException('У пользователя [' . $userId . '] непосредственный руководитель - генеральный директор.');
            }
        }
        return $result;
    }

    /**
     * Возвращает непосредственного руководителя пользователя.
     *
     * @param int $userID
     * @return int
     * @throws SystemException
     */
    private function getUserManagerID(int $userID): int
    {
        // Подключаем необходимые модули
        if (!$this->includeModules(['iblock'])) {
            throw new SystemException('Не удалось подключить необходимые модули.');
        }
        $managerID = null;
        $sectionIDs = UserTable::getList(['filter' => ['ID' => $userID], 'select' => ['UF_DEPARTMENT']])->fetch()['UF_DEPARTMENT'];
        foreach ($sectionIDs as $sectionID) {
            if ($sectionID == self::CRM_GROUP_SECTION_ID) {
                continue;
            }
            while (!empty($sectionID)) {
                $managerID = CIntranetUtils::GetDepartmentManagerID($sectionID);
                if (!empty($managerID) &&
                    $managerID != $userID &&
                    UserTable::getList(['filter' => ['ID' => $managerID], 'select' => ['ACTIVE']])->fetch()['ACTIVE'] != 'N' &&
                    !CIntranetUtils::IsUserAbsent($managerID))
                {
                    break;
                }
                else {
                    $managerID = null;
                }
                $sectionID = SectionTable::getList(['filter' => ['ID' => $sectionID], 'select' => ['IBLOCK_SECTION_ID']])->fetch()['IBLOCK_SECTION_ID'];
            }
            if (!empty($managerID)) {
                break;
            }
        }
        if (empty($managerID)) {
            throw new SystemException('Не удалось получить непосредственного руководителя пользователя.');
        }
        return $managerID;
    }

    /**
     * Возвращает массив всех актуальных отсутствий,
     * участвующих в интеграции с 1С:ЗУП.
     *
     * @return array
     */
    private function getCurrentAbsences(): array
    {
        $result = [];
        try {
            $iblockId = UserAbsence::getIblockId();
        } catch (ArgumentNullException|ArgumentOutOfRangeException $e) {
            $this->errorsLog->logData($e->getMessage());
            return $result;
        }
        if (empty($iblockId)) return $result;

        $absenceList = CIBlockElement::GetList(
            ['ID' => 'DESC'],
            [
                'IBLOCK_ID' => $iblockId,
                '>=DATE_ACTIVE_TO' => date('d.m.Y'),
                '<=DATE_ACTIVE_FROM' => date('d.m.Y'),
                'PROPERTY_' . self::PROPERTY_ID_ZUP_INTEGRATION => self::ZUP_INTEGRATION_ID_TRUE,
                '!PROPERTY_' . self::PROPERTY_ID_USER => false
            ],
            false,
            false,
            ['ID', 'PROPERTY_' . self::PROPERTY_ID_USER, 'PROPERTY_' . self::PROPERTY_ID_ABSENCE_TYPE]
        );
        unset($iblockId);
        while ($absence = $absenceList->Fetch()) {
            $result[] = [
                'absenceId' => $absence['ID'],
                'userId' => $absence['PROPERTY_' . self::PROPERTY_ID_USER . '_VALUE'],
                'absenceTypeId' => $absence['PROPERTY_' . self::PROPERTY_ID_ABSENCE_TYPE . '_VALUE']
            ];
        }
        return $result;
    }

    /**
     * Возвращает массив незавершённых задач пользователя.
     *
     * @param int $userId
     * @return array
     */
    public function getUserUncompletedTasks(int $userId): array
    {
        $result = [];
        // Подключаем необходимые модули
        if (!$this->includeModules(['tasks', 'bizproc'])) {
            return $result;
        }
        try {
            $taskTableResult = TaskTable::getList(['select' => ['ID'], 'filter' => ['RESPONSIBLE_ID' => $userId, '!STATUS' => 5]])->fetchAll();
        } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
            $this->errorsLog->logData('Ошибка при получении списка задач: ' . $e->getMessage());
        }
        if (!empty($taskTableResult)) {
            foreach ($taskTableResult as $task) {
                $result[] = ['taskId' => $task['ID'], 'taskType' => self::TASK_TYPE_TASKS];
            }
        }
        $bpTaskService = new CBPTaskService();
        try {
            $bpTaskServiceResult = $bpTaskService->GetList(['ID' => 'DESC'], ['USER_ID' => $userId, 'STATUS' => '0', "CHECK_PERMISSIONS" => "N"]);
        } catch (SystemException $e) {
            $this->errorsLog->logData('Ошибка при получении списка заданий бизнес-процессов: ' . $e->getMessage());
        }
        if (!empty($bpTaskServiceResult)) {
            while ($bpTask = $bpTaskServiceResult->Fetch()) {
                $result[] = ['taskId' => $bpTask['ID'], 'taskType' => self::TASK_TYPE_BIZPROC];
            }
        }
        return $result;
    }

    /**
     * Делегирует задачи и/или задания бизнес-процессов
     * с пользователя указанного в $fromUserId
     * на пользователя указанного в $toUserId.
     *
     * @param array $tasks
     * @param int $fromUserId
     * @param int $toUserId
     * @return array
     * @throws Exception
     */
    public function delegateTasks(array $tasks, int $fromUserId, int $toUserId): array
    {
        $delegatedTasks = [];
        if (empty($tasks) || empty($fromUserId) || empty($toUserId)) {
            return $delegatedTasks;
        }
        // Подключаем необходимые модули
        if (!$this->includeModules(['tasks', 'bizproc'])) {
            return $delegatedTasks;
        }
        foreach ($tasks as $task) {
            if (empty($task['taskId']) || empty($task['taskType'])) continue;

            if ($task['taskType'] == self::TASK_TYPE_TASKS) {
                try {
                    $objTask = CTaskItem::getInstance($task['taskId'], self::PORTAL_ADMINISTRATOR_ID);
                } catch (CTaskAssertException $e) {
                    $this->errorsLog->logData('Ошибка при попытке инстанцировать экземпляр класса: ' . $e->getMessage());
                    continue;
                }
                try {
                    $objTask->delegate($toUserId);
                } catch (Exception $e) {
                    $this->errorsLog->logData('Ошибка при делегировании задачи: ' . $e->getMessage());
                    continue;
                }
                unset($objTask);
                $delegatedTasks[] = ['taskId' => $task['taskId'], 'taskType' => $task['taskType']];
            }

            if ($task['taskType'] == self::TASK_TYPE_BIZPROC) {
                $delegateResult = CBPDocument::delegateTasks($fromUserId, $toUserId, $task['taskId']);
                if ($delegateResult) {
                    $delegatedTasks[] = ['taskId' => $task['taskId'], 'taskType' => $task['taskType']];
                } else {
                    $this->errorsLog->logData('Ошибка при делегировании задания бизнес-процесса [' . $task['taskId'] . '] с пользователя [' . $fromUserId . '] на пользователя [' . $toUserId . '].');
                }
                unset($delegateResult);
            }
        }
        return $delegatedTasks;
    }

    /**
     * Добавляет новую запись в
     * Highload-блок "Список делегированных задач".
     *
     * @param array $parameters
     * @return bool
     */
    private function addToHLBlock(array $parameters): bool
    {
        if (
            empty($parameters['absenceId']) ||
            empty($parameters['taskId']) ||
            empty($parameters['responsibleId']) ||
            empty($parameters['taskType']) ||
            empty($parameters['replacementUserId'])
        ) return false;

        if (empty($this->strEntityDataClass)) {
            try {
                $this->setDelegatedTasksDataClass();
            } catch (ObjectPropertyException|ArgumentException|SystemException $e) {
                $this->errorsLog->logData($e->getMessage());
                return false;
            }
        }
        try {
            $objResult = $this->strEntityDataClass::add([
                'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_ABSENCE_ID' => $parameters['absenceId'],
                'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_ID' => $parameters['taskId'],
                'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_RESPONSIBLE_ID' => $parameters['responsibleId'],
                'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_REPLACEMENT_USER_ID' => $parameters['replacementUserId'],
                'UF_HLBLOCK_' . self::HLBLOCK_DELEGATEDTASKS_ID . '_TASK_TYPE' => $parameters['taskType']
            ]);
        } catch (Exception $e) {
            $this->errorsLog->logData($e->getMessage());
            return false;
        }
        return $objResult->isSuccess();
    }

    /**
     * Возвращает экземпляр класса DataManager
     * для Highload-блока "Список делегированных задач"
     *
     * @throws ObjectPropertyException
     * @throws SystemException
     * @throws ArgumentException
     */
    private function setDelegatedTasksDataClass(): void
    {
        $arrHLBlock = HighloadBlockTable::getById(self::HLBLOCK_DELEGATEDTASKS_ID)->fetch();
        $objEntity = HighloadBlockTable::compileEntity($arrHLBlock);
        unset($arrHLBlock);
        $this->strEntityDataClass = $objEntity->getDataClass();
    }

    /**
     * Подключает необходимые для работы модули.
     * В случае ошибки возвращает false.
     *
     * @param array $moduleNames
     * @return bool
     */
    private function includeModules(array $moduleNames): bool
    {
        foreach ($moduleNames as $moduleName) {
            try {
                if (!Loader::IncludeModule($moduleName)) {
                    $this->errorsLog->logData('Не удалось подключить модуль:' . $moduleName);
                    return false;
                }
            } catch (LoaderException $e) {
                $this->errorsLog->logData($e->getMessage());
                return false;
            }
        }
        return true;
    }
}