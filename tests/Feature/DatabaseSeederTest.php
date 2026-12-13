<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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

    public function test_creates_demo_accounts_for_each_role_when_database_is_seeded(): void
    {
        config(['miamzy.seed.orders' => 10, 'miamzy.demo_password' => 'demo-password-for-tests']);

        $this->seed(DatabaseSeeder::class);

        $demoAccounts = User::query()->where('email', 'like', '%@miamzy.example')->get();
        $this->assertSame(2, $demoAccounts->where('role', Role::Client)->count());
        $this->assertSame(2, $demoAccounts->where('role', Role::Courier)->count());
        $this->assertSame(1, $demoAccounts->where('role', Role::Admin)->count());
        $this->assertTrue($demoAccounts->every(fn (User $account) => Hash::check('demo-password-for-tests', $account->password)));
    }

    public function test_links_each_demo_courier_account_to_a_courier_when_database_is_seeded(): void
    {
        config(['miamzy.seed.orders' => 10]);

        $this->seed(DatabaseSeeder::class);

        $courierAccountIds = User::query()->where('role', Role::Courier)->pluck('id')->sort()->values()->all();
        $linkedAccountIds = Courier::query()->whereNotNull('user_id')->pluck('user_id')->sort()->values()->all();
        $this->assertCount(2, $courierAccountIds);
        $this->assertSame($courierAccountIds, $linkedAccountIds);
    }

    public function test_creates_demo_accounts_when_database_was_seeded_before_they_existed(): void
    {
        config(['miamzy.seed.orders' => 10]);
        $this->seed(DatabaseSeeder::class);
        User::query()->where('email', 'like', '%@miamzy.example')->delete();
        Courier::query()->update(['user_id' => null]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, User::query()->where('email', 'like', '%@miamzy.example')->count());
        $this->assertSame(10, Order::query()->count());
    }

    public function test_creates_no_demo_account_when_environment_is_production(): void
    {
        config(['miamzy.seed.orders' => 10]);
        $this->app['env'] = 'production';

        $this->app->make(DatabaseSeeder::class)->setContainer($this->app)->__invoke();

        $this->assertSame(0, User::query()->where('email', 'like', '%@miamzy.example')->count());
    }

    public function test_names_some_restaurants_as_pizzerias_when_catalog_is_seeded(): void
    {
        config(['miamzy.seed.orders' => 10]);

        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThanOrEqual(2, Restaurant::query()->whereLike('name', '%piz%')->count());
    }
}
