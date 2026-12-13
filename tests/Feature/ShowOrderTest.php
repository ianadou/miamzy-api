<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShowOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_order_with_its_lines_when_order_exists(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending', 'total_cents' => 3150, 'currency' => 'EUR', 'created_at' => '2026-12-10 09:30:00']);
        $burger = OrderItem::factory()->create(['order_id' => $order->id, 'name' => 'Burger maison', 'unit_price_cents' => 1250, 'quantity' => 2]);
        $tiramisu = OrderItem::factory()->create(['order_id' => $order->id, 'name' => 'Tiramisu', 'unit_price_cents' => 650, 'quantity' => 1]);

        $response = $this->getJson("/v1/orders/{$order->id}");

        $response->assertOk()->assertExactJson([
            'id' => $order->id,
            'userId' => $order->user_id,
            'restaurantId' => $order->restaurant_id,
            'status' => 'pending',
            'subtotalCents' => 3150,
            'discountCents' => 0,
            'totalCents' => 3150,
            'promoCode' => null,
            'currency' => 'EUR',
            'createdAt' => '2026-12-10T09:30:00Z',
            'items' => [
                ['dishId' => $burger->dish_id, 'name' => 'Burger maison', 'quantity' => 2, 'unitPriceCents' => 1250, 'lineTotalCents' => 2500],
                ['dishId' => $tiramisu->dish_id, 'name' => 'Tiramisu', 'quantity' => 1, 'unitPriceCents' => 650, 'lineTotalCents' => 650],
            ],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders/{orderId}');
    }
}
