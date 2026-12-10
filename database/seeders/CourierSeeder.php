<?php

namespace Database\Seeders;

use App\Models\Courier;
use Illuminate\Database\Seeder;

final class CourierSeeder extends Seeder
{
    public function run(): void
    {
        Courier::factory()->count(config()->integer('miamzy.seed.couriers'))->create();
    }
}
