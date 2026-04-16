<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\IdempotencyRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class OrderService
{
    public function __construct(private readonly RabbitEventPublisher $publisher) {}

    public function createFromCart(string $userId, ?string $idempotencyKey = null): array
    {
        return DB::transaction(function () use ($userId, $idempotencyKey) {

            // --- Idempotency: return cached response if key already exists ---
            if ($idempotencyKey) {
                $existing = IdempotencyRequest::where('user_id', $userId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return $existing->response_json;
                }
            }

            // --- Load cart ---
            $cartItems = CartItem::where('user_id', $userId)
                ->with('product')
                ->get();

            if ($cartItems->isEmpty()) {
                throw new UnprocessableEntityHttpException('Cart is empty.');
            }

            // --- Lock product rows (SELECT … FOR UPDATE) ---
            $productIds = $cartItems->pluck('product_id')->all();
            $products   = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($cartItems as $cartItem) {
                $product = $products->get($cartItem->product_id);
                if (! $product) {
                    throw new UnprocessableEntityHttpException("Product {$cartItem->product_id} not found.");
                }
                if ($product->stock < $cartItem->quantity) {
                    throw new ConflictHttpException("Insufficient stock for product {$product->id}.");
                }
            }

            // --- Create order ---
            $order = Order::create(['user_id' => $userId, 'status' => 'PENDING']);

            foreach ($cartItems as $cartItem) {
                $products[$cartItem->product_id]->decrement('stock', $cartItem->quantity);
                OrderItem::create([
                    'order_id'   => $order->id,
                    'product_id' => $cartItem->product_id,
                    'quantity'   => $cartItem->quantity,
                ]);
            }

            CartItem::where('user_id', $userId)->delete();

            $response = ['orderId' => $order->id, 'status' => $order->status];

            // --- Store idempotency record ---
            if ($idempotencyKey) {
                IdempotencyRequest::create([
                    'user_id'          => $userId,
                    'idempotency_key'  => $idempotencyKey,
                    'response_json'    => $response,
                ]);
            }

            // --- Emit async event for payments service ---
            $this->publisher->publish('order.created', [
                'type'      => 'order.created',
                'orderId'   => $order->id,
                'userId'    => $userId,
                'createdAt' => now()->toISOString(),
            ]);

            return $response;
        });
    }
}
