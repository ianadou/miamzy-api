<?php

namespace Database\Seeders;

use App\Models\Restaurant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class DatabaseSeeder extends Seeder
{
    private const int FAKER_SEED = 2026;

    public function run(): void
    {
        if (Restaurant::query()->exists()) {
            return;
        }

        fake()->seed(self::FAKER_SEED);

        DB::transaction(fn () => $this->call([
            CatalogSeeder::class,
            UserSeeder::class,
            OrderSeeder::class,
            PromoCodeSeeder::class,
            CourierSeeder::class,
        ]));
    }
}
