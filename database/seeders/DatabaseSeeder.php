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
        DB::transaction(function () {
            if (! Restaurant::query()->exists()) {
                fake()->seed(self::FAKER_SEED);
                $this->call([
                    CatalogSeeder::class,
                    UserSeeder::class,
                    OrderSeeder::class,
                    PromoCodeSeeder::class,
                    CourierSeeder::class,
                ]);
            }

            if (! app()->isProduction()) {
                $this->call(DemoAccountSeeder::class);
            }
        });
    }
}
