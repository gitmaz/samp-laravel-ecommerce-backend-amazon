# Features — Design #4: E-commerce Backend (Laravel)

> Source: `maz/nodejs/nodejs-interview-amnd-design-samples.txt` — lines 329-360.

## Requirements implemented

- **Eloquent models**: `Product`, `Order`, `OrderItem`, `CartItem`, `Payment`, `IdempotencyRequest`
- **Transactional order creation**: `DB::transaction()` + `lockForUpdate()` on products to prevent overselling
- **Idempotency**: `Idempotency-Key` header; cached response returned within the same transaction
- **Cart management**: add items, view cart, clear on checkout
- **RabbitMQ async payments**: `order.created` event routed to `payments` queue; `PaymentsConsumer` command processes it idempotently
- **Sanctum API authentication**: `register`, `login`, token-protected cart/order routes
- **Migrations**: full schema with UUIDs, FK constraints, unique idempotency index
- **`GET /api/health`**: liveness check
