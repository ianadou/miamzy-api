<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_five_thousand_orders_when_database_is_empty(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5000, Order::query()->count());
    }

    public function test_creates_twenty_restaurants_when_database_is_empty(): void
    {
        config(['miamzy.seed.orders' => 10]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(20, Restaurant::query()->count());
    }

    public function test_order_totals_match_their_lines_when_database_is_seeded(): void
    {
        config(['miamzy.seed.orders' => 50]);

        $this->seed(DatabaseSeeder::class);

        $mismatchedOrders = Order::query()
            ->whereRaw('total_cents is distinct from (select sum(unit_price_cents * quantity) from order_items where order_items.order_id = orders.id)')
            ->count();
        $this->assertSame(0, $mismatchedOrders);
    }

    public function test_pays_each_paid_order_for_its_total_when_database_is_seeded(): void
    {
        config(['miamzy.seed.orders' => 50]);

        $this->seed(DatabaseSeeder::class);

        $paidOrderTotals = Order::query()->where('status', OrderStatus::Paid)->orderBy('id')->pluck('total_cents', 'id')->all();
        $paymentAmounts = Payment::query()->orderBy('order_id')->pluck('amount_cents', 'order_id')->all();
        $this->assertNotEmpty($paidOrderTotals);
        $this->assertSame($paidOrderTotals, $paymentAmounts);
    }

    public function test_adds_no_order_when_database_is_already_seeded(): void
    {
        config(['miamzy.seed.orders' => 10]);
        $this->seed(DatabaseSeeder::class);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Order::query()->count());
    }
}
