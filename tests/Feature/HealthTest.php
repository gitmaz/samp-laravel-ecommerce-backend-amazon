<?php

it('health returns ok', function () {
    $this->getJson('/api/health')
        ->assertOk()
        ->assertJson(['ok' => true]);
});

