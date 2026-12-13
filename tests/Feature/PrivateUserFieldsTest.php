<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class PrivateUserFieldsTest extends TestCase
{
    use RefreshDatabase;

    #[Group('filet')]
    public function test_hides_private_fields_when_profile_is_shown(): void
    {
        $user = $this->signIn();

        $response = $this->getJson("/v1/users/{$user->id}");

        $response->assertOk();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_shown(): void
    {
        $user = $this->signIn();
        $order = Order::factory()->recycle($user)->create();

        $response = $this->getJson("/v1/orders/{$order->id}");

        $response->assertOk();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_orders_are_listed(): void
    {
        $user = $this->signIn();
        Order::factory()->recycle($user)->create();

        $response = $this->getJson('/v1/orders');

        $response->assertOk()->assertJsonCount(1, 'data');
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_created(): void
    {
        $user = $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertCreated();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_paid(): void
    {
        $user = $this->signIn();
        $order = Order::factory()->recycle($user)->create(['status' => 'pending']);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => fake()->uuid()]);

        $response->assertCreated();
        $this->assertHidesPrivateFields($response, $user);
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertHidesPrivateFields(TestResponse $response, User $user): void
    {
        $values = $response->collect()->dot();

        $this->assertNotContains($user->email, $values);
        $this->assertNotContains($user->phone, $values);
        $this->assertNotContains($user->password, $values);
    }
}
