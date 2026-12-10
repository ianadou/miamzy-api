<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromoCode>
 */
final class PromoCodeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->bothify('PROMO####'),
            'discount_type' => DiscountType::Percent,
            'discount_value' => fake()->numberBetween(5, 30),
            'expires_at' => null,
        ];
    }
}
