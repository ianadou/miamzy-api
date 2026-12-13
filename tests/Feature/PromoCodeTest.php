<?php

namespace Tests\Feature;

use App\Enums\DiscountType;
use App\Models\Dish;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

final class PromoCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_applies_percent_discount_when_promo_code_is_percent(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 2000]);
        PromoCode::factory()->create(['code' => 'BIENVENUE10', 'discount_type' => DiscountType::Percent, 'discount_value' => 10]);

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'BIENVENUE10',
        ]);

        $response->assertCreated()
            ->assertJsonPath('subtotalCents', 2000)
            ->assertJsonPath('discountCents', 200)
            ->assertJsonPath('totalCents', 1800)
            ->assertJsonPath('promoCode', 'BIENVENUE10');
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders');
    }

    public function test_applies_fixed_discount_when_promo_code_is_fixed(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 2000]);
        PromoCode::factory()->create(['code' => 'MOINS5', 'discount_type' => DiscountType::Fixed, 'discount_value' => 500]);

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'MOINS5',
        ]);

        $response->assertCreated()
            ->assertJsonPath('subtotalCents', 2000)
            ->assertJsonPath('discountCents', 500)
            ->assertJsonPath('totalCents', 1500);
    }

    public function test_creates_order_as_before_when_promo_code_is_absent(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 2000]);

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertCreated()
            ->assertJsonPath('subtotalCents', 2000)
            ->assertJsonPath('discountCents', 0)
            ->assertJsonPath('totalCents', 2000)
            ->assertJsonPath('promoCode', null);
    }

    #[Group('filet')]
    public function test_charges_discounted_total_when_discounted_order_is_paid(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 2000]);
        PromoCode::factory()->create(['code' => 'BIENVENUE10', 'discount_type' => DiscountType::Percent, 'discount_value' => 10]);
        $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'BIENVENUE10',
        ]);
        $order = Order::query()->sole();

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => fake()->uuid()]);

        $response->assertCreated()->assertJsonPath('amountCents', 1800);
    }

    public function test_returns_validation_problem_when_promo_code_is_unknown(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'INCONNU',
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'promoCode', 'detail' => "Ce code promo n'existe pas ou a expiré."],
        ]);
    }

    public function test_returns_validation_problem_when_promo_code_is_expired(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create();
        PromoCode::factory()->create(['code' => 'ETE2026', 'expires_at' => now()->subDay()]);

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'ETE2026',
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'promoCode', 'detail' => "Ce code promo n'existe pas ou a expiré."],
        ]);
    }

    public function test_applies_promo_code_when_its_case_differs(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 2000]);
        PromoCode::factory()->create(['code' => 'BIENVENUE10', 'discount_type' => DiscountType::Percent, 'discount_value' => 10]);

        $response = $this->postJson('/v1/orders', [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
            'promoCode' => 'bienvenue10',
        ]);

        $response->assertCreated()
            ->assertJsonPath('discountCents', 200)
            ->assertJsonPath('promoCode', 'BIENVENUE10');
    }
}
