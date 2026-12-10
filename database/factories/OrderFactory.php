<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
final class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'restaurant_id' => Restaurant::factory(),
            'status' => OrderStatus::Pending,
            'discount_cents' => 0,
            'promo_code' => null,
            'total_cents' => fake()->numberBetween(500, 5000),
            'currency' => config('miamzy.currency'),
        ];
    }
}
