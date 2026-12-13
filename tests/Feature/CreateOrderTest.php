<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class CreateOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_order_priced_from_menu_when_payload_is_valid(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();
        $burger = Dish::factory()->create(['restaurant_id' => $restaurant->id, 'name' => 'Burger maison', 'price_cents' => 1250]);
        $tiramisu = Dish::factory()->create(['restaurant_id' => $restaurant->id, 'name' => 'Tiramisu', 'price_cents' => 650]);

        $response = $this->postJson('/v1/orders', [
            'userId' => $user->id,
            'restaurantId' => $restaurant->id,
            'items' => [
                ['dishId' => $burger->id, 'quantity' => 2],
                ['dishId' => $tiramisu->id, 'quantity' => 1],
            ],
        ]);

        $order = Order::query()->sole();
        $response->assertCreated()
            ->assertHeader('Location', url("/v1/orders/{$order->id}"))
            ->assertJsonPath('userId', $user->id)
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('totalCents', 3150)
            ->assertJsonPath('items', [
                ['dishId' => $burger->id, 'name' => 'Burger maison', 'quantity' => 2, 'unitPriceCents' => 1250, 'lineTotalCents' => 2500],
                ['dishId' => $tiramisu->id, 'name' => 'Tiramisu', 'quantity' => 1, 'unitPriceCents' => 650, 'lineTotalCents' => 650],
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders');
    }

    public function test_keeps_ordered_price_when_menu_price_changes_later(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 1250]);
        $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);
        Dish::query()->whereKey($dish->id)->update(['price_cents' => 9900]);

        $response = $this->getJson('/v1/orders/'.Order::query()->sole()->id);

        $response->assertJsonPath('totalCents', 1250)->assertJsonPath('items.0.unitPriceCents', 1250);
    }

    public function test_returns_validation_problem_with_field_errors_when_items_are_missing(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create();

        $response = $this->postJson('/v1/orders', ['userId' => $user->id, 'restaurantId' => $restaurant->id]);

        $response->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/validation-error',
                'title' => 'Requête invalide',
                'status' => 422,
                'instance' => '/v1/orders',
                'errors' => [
                    ['field' => 'items', 'detail' => 'Le panier doit contenir au moins un plat.'],
                ],
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders');
    }

    public function test_returns_validation_problem_when_user_does_not_exist(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => 999999,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'userId', 'detail' => "Cet utilisateur n'existe pas."],
        ]);
    }

    public function test_returns_validation_problem_when_user_id_is_not_an_integer(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => 'abc',
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'userId', 'detail' => "L'utilisateur doit être un identifiant entier."],
        ]);
    }

    public function test_returns_validation_problem_when_restaurant_does_not_exist(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => 999999,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'restaurantId', 'detail' => "Ce restaurant n'existe pas."],
        ]);
    }

    public function test_returns_validation_problem_when_dish_belongs_to_another_restaurant(): void
    {
        $this->signIn();
        $restaurant = Restaurant::factory()->create();
        $otherRestaurantDish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $restaurant->id,
            'items' => [['dishId' => $otherRestaurantDish->id, 'quantity' => 1]],
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'items.0.dishId', 'detail' => "Ce plat n'est pas à la carte de ce restaurant."],
        ]);
    }

    public function test_returns_validation_problem_when_cart_has_too_many_lines(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => array_fill(0, 21, ['dishId' => $dish->id, 'quantity' => 1]),
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'items', 'detail' => 'Le panier ne peut pas contenir plus de 20 lignes.'],
        ]);
    }
}
