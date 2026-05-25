<?php

namespace Lib\Agent\Deal;

use Bitrix\Crm\Timeline\CommentEntry;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Loader;
use Bitrix\Main\LoaderException;
use Bitrix\Tasks\Internals\TaskTable;
use Bitrix\Main\Type\DateTime;
use Bitrix\Main\Mail\Event;
use Bitrix\Crm\DealTable;
use Bitrix\Tasks\Integration\Forum\Task\Comment;

class IntermediateResponse
{

    private const SERVICE_CODE = 'ТЭ ЮЛ';
    private const COMMUNICATION_CHANNEL = 2; //'Интернет-приемная'


    /**
     */
    public static function runAgent(): void
    {
        try{
            Loader::includeModule('crm');
            Loader::includeModule('tasks');

            self::processDeals();

        }catch (\Exception $exception){
            Debug::writeToFile('intermediate', $exception->getMessage(), '/local/log/intermediate/intermediate.log');
        }

    }

    /**
     * @throws LoaderException
     */
    public static function processDeals(): void
    {
        $deals = self::getFilteredDeals();

        foreach ($deals as $deal) {
            self::processSingleDeal($deal);
        }
    }

    private static function getFilteredDeals(): ?array
    {
        $targetDate = self::getTargetDate();

        $filter = [
            '=UF_CRM_1615483178917' => self::SERVICE_CODE, // Код услуги
            '=SOURCE_ID' => self::COMMUNICATION_CHANNEL, // Канал связи
            '>=DATE_CREATE' => $targetDate . ' 00:00:00',
            '<=DATE_CREATE' => $targetDate . ' 23:59:59',
            '!STAGE_ID' => ['WON', 'LOSE'], // Исключаем финальные стадии
            'UF_CRM_THEME_OBRASHCHENIYA' => array_keys(self::getTopicFilter()),
        ];

        return DealTable::getList([
            'filter' => $filter,
            'select' => ['ID', 'UF_CRM_1635254420', 'UF_CRM_1616747432915']
        ])->fetchAll();
    }

    private static function getTargetDate(): string
    {
        $currentDate = new DateTime();
        $targetDate = clone $currentDate;
        $targetDate->add('-5 days');

        return $targetDate->format('d.m.Y');
    }

    private static function getTopicFilter(): array
    {
        return [
            3439078 =>'Заключение договора',
            3439077 => 'Изменение договора',
            3439075 => 'ИПУ ГВС нежилых помещений',
            3439091 => 'Возврат, перенос денежных средств',
            3439090 => 'Ограничение/возобновление',
            3439084 => 'Поиск оплаты (ЮЛ)',
            3439094 => 'ПУ тепловой энергии, ИПУ отопление',
            3439093 => 'Качество теплоснабжения',
            3439097 => 'ЭДО',
            3439089 => 'Пеня',
            3439098 => 'Личный кабинет',
            3438931 => 'Прочие консультации (ЮЛ)',
        ];
    }

    /**
     * @throws LoaderException
     */
    private static function processSingleDeal(array $deal): void
    {
        $email = $deal['UF_CRM_1635254420'] ?? $deal['UF_CRM_1616747432915'];

        if (!empty($email)) {
            $emailSent = self::sendAutoResponseEmail($deal, $email);

            if (!$emailSent) {
                self::addErrorCommentToTask($deal);
            }else{
                self::commentTimeline($deal['ID']);
            }
        } else {
            self::addErrorCommentToTask($deal, 'Email клиента не найден');
        }

        self::updateTaskDeadline($deal);
    }

    private static function commentTimeline(int $id): void
    {
        $commentResult = CommentEntry::create(
            [
                'TEXT' => 'Промежуточный ответ направлен клиенту - '.date('d.m.Y'),
                'SETTINGS' => [],
                'AUTHOR_ID' => 3073,
                'BINDINGS' => [['ENTITY_TYPE_ID' => \CCrmOwnerType::Deal, 'ENTITY_ID' => $id]]
            ]
        );
    }

    private static function sendAutoResponseEmail(array $deal, string $email): ?bool
    {
        $eventFields = [
            "EVENT_NAME" => "CRM_DEAL_AUTO_RESPONSE",
            "LID" => SITE_ID,
            "C_FIELDS" => [
                "EMAIL_TO" => $email,
                "DEAL_ID" => $deal['ID'],
            ]
        ];

        $result = Event::send($eventFields);

        return $result->isSuccess();
    }

    /**
     * @throws LoaderException
     */
    private static function updateTaskDeadline(array $deal): void
    {
        $taskId = self::getRelatedTaskId($deal['ID']);
        try{
            if ($taskId) {
                $newDeadline = (new DateTime())->add('10 days');
                $field =  [
                    'DEADLINE' => $newDeadline
                ];
                /*\Bitrix\Tasks\Manager\Task::update(3073, $taskId, [
                    'DEADLINE' => $newDeadline
                ]);*/
                /*$obTask = new \CTasks;
                $obTask->Update($taskId, ['DEADLINE' => $newDeadline], ['USER_ID' => 3073]);*/
                $oTaskItem = \CTaskItem::getInstance($taskId, 3073);
                $oTaskItem->update($field);
            }
        }catch (\Exception $exception){
            Debug::writeToFile($exception->getMessage(), 'update', '/local/log/intermediate/intermediate.log');
        }

    }

    public static function getRelatedTaskId(int $dealId): ?int
    {
        $task = TaskTable::getList([
            'filter' => ['UF_CRM_TASK' => "D_{$dealId}", "!STATUS" => \Bitrix\Tasks\Internals\Task\Status::COMPLETED],
            'select' => ['ID'],
            'order' => ['ID' => 'DESC'],
            'limit' => 1
        ])->Fetch();

        return $task ? $task['ID'] : null;
    }

    private static function addErrorCommentToTask(array $deal, string $reason = 'При отправке произошла ошибка'): void
    {
        $taskId = self::getRelatedTaskId($deal['ID']);

        if ($taskId) {
            $commentText = "Направить автоответ на запрос потребителя не удалось. Причина: {$reason}";
            Comment::add($taskId, [
                'AUTHOR_ID' => 3073,
                'POST_MESSAGE' => $commentText,
            ]);
        }
    }

    public static function startBackgroundProcessing(): string
    {
        $scriptPath = $_SERVER['DOCUMENT_ROOT'].'/local/php_interface/cron/runIntermediateResponse.php';
        $command = "/usr/bin/php -f {$scriptPath} > /dev/null 2>&1 &";
        shell_exec($command);

        return __METHOD__ . '();';
    }
}