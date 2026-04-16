<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpAmqpLib\Connection\AMQPStreamConnection;
use PhpAmqpLib\Message\AMQPMessage;

class PaymentsConsumer extends Command
{
    protected $signature   = 'ecommerce:payments-consume';
    protected $description = 'Consume order.created events and simulate payment processing';

    public function handle(): int
    {
        $parsed = parse_url(config('ecommerce.rabbitmq_url'));
        $connection = new AMQPStreamConnection(
            $parsed['host'] ?? 'localhost',
            $parsed['port'] ?? 5672,
            ltrim($parsed['user'] ?? 'guest', '/'),
            $parsed['pass'] ?? 'guest',
        );
        $channel  = $connection->channel();
        $exchange = config('ecommerce.rabbitmq_exchange');
        $channel->exchange_declare($exchange, config('ecommerce.rabbitmq_exchange_type'), false, true, false);

        $queue = config('ecommerce.rabbitmq_payments_queue');
        $channel->queue_declare($queue, false, true, false, false);
        $channel->queue_bind($queue, $exchange, 'order.created');
        $channel->basic_prefetch_count(10);

        $this->info("Waiting for order.created events. Press Ctrl+C to stop.");

        $channel->basic_consume($queue, '', false, false, false, false,
            function (AMQPMessage $msg) use ($channel) {
                try {
                    $payload = json_decode($msg->body, true, 512, JSON_THROW_ON_ERROR);

                    if (($payload['type'] ?? '') !== 'order.created' || empty($payload['orderId'])) {
                        $channel->basic_ack($msg->delivery_info['delivery_tag']);
                        return;
                    }

                    $orderId = $payload['orderId'];

                    DB::transaction(function () use ($orderId) {
                        // Idempotent: skip if payment already exists
                        if (Payment::where('order_id', $orderId)->exists()) {
                            return;
                        }
                        Payment::create([
                            'id'       => (string) Str::uuid(),
                            'order_id' => $orderId,
                            'status'   => 'PAID',
                        ]);
                        Order::where('id', $orderId)->update(['status' => 'PAID']);
                    });

                    $channel->basic_ack($msg->delivery_info['delivery_tag']);
                } catch (\Throwable $e) {
                    $this->error("Payment consumer error: {$e->getMessage()}");
                    $channel->basic_nack($msg->delivery_info['delivery_tag'], false, true);
                }
            }
        );

        while ($channel->is_consuming()) {
            $channel->wait();
        }
        $channel->close();
        $connection->close();
        return self::SUCCESS;
    }
}
