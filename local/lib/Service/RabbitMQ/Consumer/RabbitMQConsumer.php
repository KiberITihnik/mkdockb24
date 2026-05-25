<?php

namespace Local\Service\RabbitMQ\Consumer;

use Exception;
use InvalidArgumentException;
use JsonException;
use Local\Service\RabbitMQ\AbstractRabbitMQConnector;
use Local\Service\RabbitMQ\JsonMessageHandler;
use PhpAmqpLib\Exception\AMQPConnectionClosedException;
use PhpAmqpLib\Exception\AMQPOutOfBoundsException;
use PhpAmqpLib\Exception\AMQPRuntimeException;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;

/**
 * Класс для получения сообщений с таймаутом
 */
final class RabbitMQConsumer extends AbstractRabbitMQConnector
{

    /**
     * Объявление очередей и обменников (должен быть реализован в дочерних классах)
     * @return void
     * @throws AMQPTimeoutException
     */
    protected function declareQueuesAndExchanges(): void
    {
        // Объявление durable exchange и queue
        $this->channel->exchange_declare(
            'grade_list_exchange',
            'direct',
            false,
            true,
            false
        );

        $this->channel->queue_declare(
            'grade_list_queue',
            false,
            true,
            false,
            false
        );

        $this->channel->basic_qos(
            0,
            1, // Только 1 сообщение в обработке
            false
        );

        $this->channel->queue_bind('grade_list_queue', 'grade_list_exchange', 'grade_list_report_export');
    }

    /**
     * Обработка сообщений с таймаутом
     * @param callable $callback
     * @param int $timeoutSeconds
     * @return void
     * @throws AMQPTimeoutException
     * @throws InvalidArgumentException
     * @throws JsonException
     * @throws AMQPRuntimeException
     * @throws AMQPConnectionClosedException
     * @throws AMQPOutOfBoundsException
     */
    public function consume(callable $callback, int $timeoutSeconds = 60): void
    {
        $this->channel->basic_consume(
            'grade_list_queue',
            '',
            false,
            false,
            false,
            false,
            function (AMQPMessage $message) use ($callback) {
                try {
                    $data = JsonMessageHandler::decode($message->getBody());
                    $callback($data);
                    $message->ack();
                } catch (Exception) {
                    $message->nack();
                }
            }
        );

        while ($this->channel->is_consuming()) {
            $this->channel->wait(null, false, $timeoutSeconds);
        }
    }
}