<?php

namespace Database\Seeders;

use App\Models\Dish;
use App\Models\Restaurant;
use Illuminate\Database\Seeder;

final class CatalogSeeder extends Seeder
{
    private const array DISH_NAMES = [
        'Burger maison', 'Pizza margherita', 'Salade César', 'Poké saumon', 'Pad thaï',
        'Tacos poulet', 'Ramen tonkotsu', 'Croque-monsieur', 'Quiche lorraine', 'Bœuf bourguignon',
        'Lasagnes', 'Curry de légumes', 'Falafels', 'Sushi mix', 'Tartiflette',
        'Fish and chips', 'Bibimbap', 'Couscous royal', 'Tiramisu', 'Fondant au chocolat',
    ];

    private const array RESTAURANT_NAMES = [
        'Pizzeria Bella Napoli', 'La Pizza de Marco', 'Pizzeria du Vieux Lyon', 'Sushi Kyo', 'Le Bouchon des Halles',
        'Burger & Co', 'Le Comptoir Thaï', 'Tacos Loco', 'Ramen Ichiban', 'Crêperie Sainte-Anne',
        'Le Petit Bistrot', 'Curry House', 'Falafel Street', 'Poké Bowl Bar', 'La Table Savoyarde',
        'Fish Corner', 'Séoul Kitchen', 'Le Riad', 'Trattoria Roma', 'Le Fournil',
    ];

    private const int PRICE_STEP_CENTS = 50;

    private const int MIN_PRICE_CENTS = 650;

    private const int MAX_PRICE_CENTS = 2400;

    public function run(): void
    {
        $restaurantCount = config()->integer('miamzy.seed.restaurants');
        $dishesPerRestaurant = config()->integer('miamzy.seed.dishes_per_restaurant');

        for ($restaurant = 0; $restaurant < $restaurantCount; $restaurant++) {
            $restaurantId = Restaurant::query()->insertGetId(['name' => self::RESTAURANT_NAMES[$restaurant] ?? 'Chez '.fake()->unique()->firstName()]);
            $dishNames = self::DISH_NAMES;
            shuffle($dishNames);

            Dish::query()->insert(collect($dishNames)
                ->take($dishesPerRestaurant)
                ->map(fn (string $name) => [
                    'restaurant_id' => $restaurantId,
                    'name' => $name,
                    'price_cents' => $this->randomPriceCents(),
                ])
                ->all());
        }
    }

    private function randomPriceCents(): int
    {
        $steps = fake()->numberBetween(self::MIN_PRICE_CENTS / self::PRICE_STEP_CENTS, self::MAX_PRICE_CENTS / self::PRICE_STEP_CENTS);

        return $steps * self::PRICE_STEP_CENTS;
    }
}
