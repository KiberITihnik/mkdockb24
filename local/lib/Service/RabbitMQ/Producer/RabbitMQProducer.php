<?php

namespace Local\Service\RabbitMQ\Producer;

use JsonException;
use Local\Service\RabbitMQ\AbstractRabbitMQConnector;
use Local\Service\RabbitMQ\JsonMessageHandler;
use PhpAmqpLib\Exception\AMQPChannelClosedException;
use PhpAmqpLib\Exception\AMQPConnectionBlockedException;
use PhpAmqpLib\Exception\AMQPConnectionClosedException;
use PhpAmqpLib\Exception\AMQPTimeoutException;
use PhpAmqpLib\Message\AMQPMessage;

/**
 * Класс для отправки сообщений
 */
final class RabbitMQProducer extends AbstractRabbitMQConnector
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

        $this->channel->queue_bind('grade_list_queue', 'grade_list_exchange', 'grade_list_report_export');
    }

    /**
     * Публикация сообщения
     * @param array $data
     * @throws JsonException
     * @throws AMQPChannelClosedException
     * @throws AMQPConnectionClosedException
     * @throws AMQPConnectionBlockedException
     */
    public function publish(array $data): void
    {
        $message = new AMQPMessage(
            JsonMessageHandler::encode($data),
            ['delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT]
        );

        $this->channel->basic_publish(
            $message,
            'grade_list_exchange',
            'grade_list_report_export'
        );
    }
}