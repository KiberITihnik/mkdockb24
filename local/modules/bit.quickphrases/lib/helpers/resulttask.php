<?php
declare(strict_types=1);

namespace BIT\QuickPhrases\Helpers;

use Bitrix\Main\Loader;
use Bitrix\Im\Model\MessageTable;
use Bitrix\Tasks\V2\Public\Command\Task\Result\AddResultFromMessageCommand;
use Bitrix\Main\Diag\Log;

class ResultTask
{
    /**
     * Получает последнее сообщение из чата, связанного с задачей.
     *
     * @param int $entityId ID сущности (обычно ID задачи).
     *
     * @return array|null Ассоциативный массив с данными сообщения или null, если не найдено.
     * @throws \Bitrix\Main\LoaderException
     */
    public function getLastMessage(int $entityId): ?array
    {
        if (!Loader::includeModule('im')) {
            // Логируем ошибку или выбрасываем исключение, в зависимости от требований
            return null;
        }

        $messages = MessageTable::getList([
            'select' => ['*', 'CHAT.ENTITY_ID', 'CHAT.ENTITY_TYPE'],
            'filter' => ['=CHAT.ENTITY_ID' => $entityId, '=CHAT.ENTITY_TYPE' => 'TASKS_TASK'],
            'order'  => ['DATE_CREATE' => 'DESC'],
            'limit'  => 1,
        ]);

        return $messages->fetch();
    }

    /**
     * Основная функция: переносит последнее сообщение из чата задачи в результат задачи.
     *
     * @param int $taskId ID задачи.
     *
     * @return bool true при успешном выполнении, иначе false.
     * @throws \Bitrix\Main\LoaderException
     * @throws \Exception
     */
    public function processLastMessageToTaskResult(int $taskId): bool
    {
        // 1. Проверка модуля задач (без die!)
        if (!Loader::includeModule('tasks')) {
            // Лучше логировать ошибку, чем прерывать выполнение
            $this->logError("Модуль задач не установлен или не активен. Task ID: {$taskId}");
            return false;
        }

        // 2. Получение сообщения
        $lastMessage = $this->getLastMessage($taskId);

        if (!$lastMessage) {
            $this->logError("Сообщение не найдено для задачи. Task ID: {$taskId}");
            return false;
        }

        $authorId = (int)$lastMessage['AUTHOR_ID'];
        $messageId = (int)$lastMessage['ID'];

        // Валидация данных
        if ($authorId <= 0 || $messageId <= 0) {
            $this->logError("Некорректные данные сообщения. Task ID: {$taskId}");
            return false;
        }

        try {
            // 3. Выполнение команды
            $command = new AddResultFromMessageCommand(
                userId: $authorId,
                messageId: $messageId
            );

            $result = $command->run();

            if ($result->isSuccess()) {
                // Успех
                return true;
            } else {
                // Ошибка выполнения команды
                $errors = $result->getErrors();
                $this->logError("Ошибка команды AddResultFromMessageCommand: " . implode(', ', $errors));
                return false;
            }
        } catch (\Throwable $e) {
            // Обработка непредвиденных исключений
            $this->logError("Исключение при обработке задачи {$taskId}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Вспомогательный метод для логирования ошибок.
     *
     * @param string $message
     * @return void
     */
    private function logError(string $message): void
    {
        // Используем стандартный логгер Битрикса вместо echo
        Log::write("[BIT\\QuickPhrases] {$message}");
    }
}