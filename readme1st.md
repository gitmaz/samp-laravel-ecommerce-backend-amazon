# samp-laravel-ecommerce-backend-amazon

Laravel 11 implementation of **Design #4 - E-commerce Backend**.

## Setup

```bash
cd maz/laravel/samp-laravel-ecommerce-backend-amazon
composer install
cp .env.example .env
php artisan key:generate
docker compose up -d
php artisan migrate
php artisan db:seed          # seeds sample products + admin user
```

## Run

```bash
# Terminal 1: API server
php artisan serve --port=8000

# Terminal 2: Payments consumer
php artisan ecommerce:payments-consume
```

## API Highlights

- `POST /api/v1/auth/register`
- `POST /api/v1/auth/login`
- `GET /api/v1/products`
- `POST /api/v1/cart`
- `GET /api/v1/cart`
- `POST /api/v1/orders` (supports `Idempotency-Key`)
- `GET /api/v1/orders/{id}`

## Test Matrix

| Scope | Command | Expected |
|---|---|---|
| Full suite | `composer test` | All tests pass |
| Baseline API health | `vendor/bin/pest --filter="HealthTest"` | `/api/health` returns `{ "ok": true }` |

## Notes

- Uses Postgres for core entities and RabbitMQ for async payment-event simulation.
- Focused test parity currently includes health baseline in this scaffold.
