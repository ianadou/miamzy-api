<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ListOrdersTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_newest_orders_first_when_orders_exist(): void
    {
        Order::factory()->create();
        $middle = Order::factory()->create();
        $newest = Order::factory()->create();

        $response = $this->getJson('/v1/orders?perPage=2');

        $response->assertOk()
            ->assertJsonPath('data.*.id', [$newest->id, $middle->id])
            ->assertJsonPath('meta.perPage', 2);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_keeps_page_size_when_following_next_link(): void
    {
        $orders = Order::factory()->count(5)->create();
        $nextLink = $this->getJson('/v1/orders?perPage=2')->json('links.next');
        $this->assertIsString($nextLink);

        $response = $this->getJson($nextLink);

        $response->assertOk()->assertJsonPath('data.*.id', [$orders[2]->id, $orders[1]->id]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_returns_no_next_link_when_last_page_is_reached(): void
    {
        Order::factory()->create();

        $response = $this->getJson('/v1/orders?perPage=2');

        $response->assertOk()
            ->assertJsonPath('meta.nextCursor', null)
            ->assertJsonPath('links.next', null);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }
}
