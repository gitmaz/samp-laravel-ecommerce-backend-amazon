<?php

return [
    'rabbitmq_url'            => env('RABBITMQ_URL', 'amqp://guest:guest@localhost:5672'),
    'rabbitmq_exchange'       => env('RABBITMQ_EXCHANGE', 'ecommerce'),
    'rabbitmq_exchange_type'  => env('RABBITMQ_EXCHANGE_TYPE', 'direct'),
    'rabbitmq_payments_queue' => env('RABBITMQ_PAYMENTS_QUEUE', 'payments'),
];
