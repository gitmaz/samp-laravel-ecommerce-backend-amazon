<?php

namespace App\Services;

use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class RabbitEventPublisher
{
    private ?\AMQPStreamConnection $connection = null;
    private ?\PhpAmqpLib\Channel\AMQPChannel $channel = null;

    private function channel(): \PhpAmqpLib\Channel\AMQPChannel
    {
        if ($this->channel) return $this->channel;

        $parsed = parse_url(config('ecommerce.rabbitmq_url'));
        $this->connection = new AMQPStreamConnection(
            $parsed['host'] ?? 'localhost',
            $parsed['port'] ?? 5672,
            ltrim($parsed['user'] ?? 'guest', '/'),
            $parsed['pass'] ?? 'guest',
        );
        $this->channel = $this->connection->channel();
        $this->channel->exchange_declare(
            config('ecommerce.rabbitmq_exchange'),
            config('ecommerce.rabbitmq_exchange_type'),
            false, true, false
        );
        return $this->channel;
    }

    public function publish(string $routingKey, array $payload): void
    {
        $msg = new AMQPMessage(json_encode($payload), [
            'content_type'  => 'application/json',
            'delivery_mode' => AMQPMessage::DELIVERY_MODE_PERSISTENT,
        ]);
        $this->channel()->basic_publish($msg, config('ecommerce.rabbitmq_exchange'), $routingKey);
    }

    public function __destruct()
    {
        try { $this->channel?->close(); } catch (\Throwable) {}
        try { $this->connection?->close(); } catch (\Throwable) {}
    }
}
