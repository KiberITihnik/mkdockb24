<?php

namespace Local\Service\RabbitMQ;

use Exception;
use PhpAmqpLib\Channel\AMQPChannel;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Exception\AMQPConnectionClosedException;
use PhpAmqpLib\Exception\AMQPOutOfBoundsException;
use PhpAmqpLib\Exception\AMQPRuntimeException;
use PhpAmqpLib\Exception\AMQPTimeoutException;

/**
 * Абстрактный базовый класс для работы с RabbitMQ
 */
abstract class AbstractRabbitMQConnector
{
    protected AMQPStreamConnection $connection;
    protected AMQPChannel $channel;
    protected array $config;

    /**
     * @param array $config Конфигурация подключения
     * @throws Exception
     * @throws AMQPOutOfBoundsException
     * @throws AMQPRuntimeException
     * @throws AMQPTimeoutException
     * @throws AMQPConnectionClosedException
     */
    public function __construct(array $config = [
        'host' => 'localhost',
        'port' => 5672,
        'user' => 'rabbitmqadmin',
        'password' => 'rm5KBDAqZjbS2r',
    ])
    {
        $this->config = $config;
        $this->connect();
    }

    /**
     * Установка соединения с RabbitMQ
     * @return void
     * @throws Exception
     * @throws AMQPOutOfBoundsException
     * @throws AMQPRuntimeException
     * @throws AMQPTimeoutException
     * @throws AMQPConnectionClosedException
     */
    protected function connect(): void
    {

        $this->connection = new AMQPStreamConnection(
            $this->config['host'],
            $this->config['port'],
            $this->config['user'],
            $this->config['password'],
        );

        $this->channel = $this->connection->channel();
        $this->declareQueuesAndExchanges();

    }

    /**
     * Объявление очередей и обменников (должен быть реализован в дочерних классах)
     */
    abstract protected function declareQueuesAndExchanges(): void;

    /**
     * Закрытие соединения
     * @throws Exception
     * @throws AMQPTimeoutException
     */
    public function __destruct()
    {
        if ($this->channel->is_open()) {
            $this->channel->close();
        }
        if ($this->connection->isConnected()) {
            $this->connection->close();
        }
    }
}