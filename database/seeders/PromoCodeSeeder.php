<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Models\PromoCode;
use Illuminate\Database\Seeder;

final class PromoCodeSeeder extends Seeder
{
    public function run(): void
    {
        PromoCode::query()->create(['code' => 'BIENVENUE10', 'discount_type' => DiscountType::Percent, 'discount_value' => 10]);
        PromoCode::query()->create(['code' => 'MOINS5', 'discount_type' => DiscountType::Fixed, 'discount_value' => 500]);
        PromoCode::query()->create(['code' => 'NOEL2025', 'discount_type' => DiscountType::Percent, 'discount_value' => 20, 'expires_at' => now()->subYear()]);
    }
}
