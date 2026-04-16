<?php

use App\Services\OrderService;

it('OrderService class exists', function () {
    expect(class_exists(OrderService::class))->toBeTrue();
});

