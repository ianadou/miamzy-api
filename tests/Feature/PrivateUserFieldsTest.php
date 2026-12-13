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
        $this->signIn();
        $user = User::factory()->create();

        $response = $this->getJson("/v1/users/{$user->id}");

        $response->assertOk();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_shown(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/v1/orders/{$order->id}");

        $response->assertOk();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_orders_are_listed(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        Order::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson('/v1/orders');

        $response->assertOk();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_created(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => $user->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertCreated();
        $this->assertHidesPrivateFields($response, $user);
    }

    public function test_hides_private_fields_when_order_is_paid(): void
    {
        $this->signIn();
        $user = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $user->id, 'status' => 'pending']);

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
