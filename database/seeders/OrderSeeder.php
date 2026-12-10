<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Dish;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

final class OrderSeeder extends Seeder
{
    private const string ORDER_HISTORY_START = '-6 months';

    private const int MAX_LINES_PER_ORDER = 4;

    private const int MAX_QUANTITY = 3;

    private const int PAID_PERCENTAGE = 35;

    private const int MAX_PAYMENT_DELAY_MINUTES = 30;

    private const int INSERT_CHUNK_SIZE = 1000;

    /** @var list<array<string, mixed>> */
    private array $lines = [];

    /** @var list<array<string, mixed>> */
    private array $payments = [];

    public function run(): void
    {
        $users = User::query()->get(['id'])->all();
        $menus = Dish::query()->get()->groupBy('restaurant_id')->values()->all();
        $currency = config()->string('miamzy.currency');
        $orderDates = collect()
            ->times(config()->integer('miamzy.seed.orders'), fn () => CarbonImmutable::instance(fake()->dateTimeBetween(self::ORDER_HISTORY_START)))
            ->sort();

        foreach ($orderDates as $createdAt) {
            $this->seedOrder($users[array_rand($users)]->id, $menus[array_rand($menus)], $currency, $createdAt);
        }

        foreach (array_chunk($this->lines, self::INSERT_CHUNK_SIZE) as $chunk) {
            OrderItem::query()->insert($chunk);
        }

        foreach (array_chunk($this->payments, self::INSERT_CHUNK_SIZE) as $chunk) {
            Payment::query()->insert($chunk);
        }
    }

    /**
     * @param  Collection<int, Dish>  $menu
     */
    private function seedOrder(int $userId, Collection $menu, string $currency, CarbonImmutable $createdAt): void
    {
        $dishes = $menu->all();
        shuffle($dishes);
        $lines = collect($dishes)
            ->take(fake()->numberBetween(1, self::MAX_LINES_PER_ORDER))
            ->map(fn (Dish $dish) => [
                'dish_id' => $dish->id,
                'name' => $dish->name,
                'unit_price_cents' => $dish->price_cents,
                'quantity' => fake()->numberBetween(1, self::MAX_QUANTITY),
            ]);
        $totalCents = $lines->sum(fn (array $line) => $line['unit_price_cents'] * $line['quantity']);
        $isPaid = fake()->boolean(self::PAID_PERCENTAGE);

        $orderId = Order::query()->insertGetId([
            'user_id' => $userId,
            'restaurant_id' => $menu->firstOrFail()->restaurant_id,
            'status' => $isPaid ? OrderStatus::Paid : OrderStatus::Pending,
            'total_cents' => $totalCents,
            'currency' => $currency,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        foreach ($lines as $line) {
            $this->lines[] = ['order_id' => $orderId, ...$line];
        }

        if ($isPaid) {
            $this->payments[] = $this->payment($orderId, $totalCents, $currency, $createdAt->addMinutes(fake()->numberBetween(1, self::MAX_PAYMENT_DELAY_MINUTES)));
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payment(int $orderId, int $amountCents, string $currency, CarbonImmutable $paidAt): array
    {
        $methods = PaymentMethod::cases();

        return [
            'order_id' => $orderId,
            'amount_cents' => $amountCents,
            'currency' => $currency,
            'method' => $methods[array_rand($methods)],
            'status' => PaymentStatus::Succeeded,
            'created_at' => $paidAt,
            'updated_at' => $paidAt,
        ];
    }
}
