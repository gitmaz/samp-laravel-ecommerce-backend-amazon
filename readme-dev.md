# Developer Notes - Laravel E-commerce Backend

## Core Snippets

```php
// app/Services/OrderService.php
return DB::transaction(function () use ($userId, $idempotencyKey) {
    $existing = IdempotencyRequest::where('user_id', $userId)
        ->where('idempotency_key', $idempotencyKey)
        ->lockForUpdate()->first();
    if ($existing) return $existing->response_json;
    $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');
    // ... stock checks + order create
});
```

```php
// app/Console/Commands/PaymentsConsumer.php
DB::transaction(function () use ($orderId) {
    if (Payment::where('order_id', $orderId)->exists()) return;
    Payment::create(['order_id' => $orderId, 'status' => 'PAID']);
});
```

## Why It Matters

- `lockForUpdate` and transaction boundaries prevent oversell races.
- Idempotency records make order creation safe on client retries.
- Payment consumer stays safe under duplicate event delivery.

## Test Mapping

- `HealthTest` provides baseline API liveness parity.
- Additional order/payment deep tests can extend this structure.
