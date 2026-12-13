<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Dish;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('attaque')]
final class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_only_own_orders_when_other_clients_have_orders(): void
    {
        $alice = User::factory()->create();
        $aliceOrder = Order::factory()->recycle($alice)->create();
        Order::factory()->count(2)->create();
        $this->signIn($alice);

        $response = $this->getJson('/v1/orders');

        $response->assertOk()->assertJsonPath('data.*.id', [$aliceOrder->id]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders');
    }

    public function test_returns_same_not_found_problem_when_client_reads_order_of_another_client(): void
    {
        $bobOrder = Order::factory()->create();
        $this->signIn();
        $missingOrderId = $bobOrder->id + 1000;

        $response = $this->getJson("/v1/orders/{$bobOrder->id}");

        $response->assertNotFound();
        $this->assertSame(
            $this->getJson("/v1/orders/{$missingOrderId}")->json('detail'),
            $response->json('detail'),
        );
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders/{orderId}');
    }

    public function test_returns_not_found_problem_without_paying_when_client_pays_order_of_another_client(): void
    {
        $bobOrder = Order::factory()->create();
        $this->signIn();

        $response = $this->postJson("/v1/orders/{$bobOrder->id}/payments", ['method' => 'card'], ['Idempotency-Key' => 'paiement-de-bob-1']);

        $response->assertNotFound();
        $this->assertSame(OrderStatus::Pending, $bobOrder->fresh()?->status);
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_returns_not_found_problem_when_client_reads_profile_of_another_user(): void
    {
        $bob = User::factory()->create();
        $this->signIn();

        $response = $this->getJson("/v1/users/{$bob->id}");

        $response->assertNotFound();
        $this->assertMatchesContract($response->baseResponse, 'get', '/users/{userId}');
    }

    public function test_returns_own_profile_when_client_reads_it(): void
    {
        $alice = $this->signIn();

        $response = $this->getJson("/v1/users/{$alice->id}");

        $response->assertOk()->assertJsonPath('id', $alice->id);
    }

    public function test_assigns_order_to_signed_in_client_when_body_names_another_user(): void
    {
        $bob = User::factory()->create();
        $alice = $this->signIn();
        $dish = Dish::factory()->create();

        $response = $this->postJson('/v1/orders', [
            'userId' => $bob->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ]);

        $response->assertCreated()->assertJsonPath('userId', $alice->id);
        $this->assertSame(0, Order::query()->where('user_id', $bob->id)->count());
    }

    public function test_does_not_replay_payment_of_another_client_when_idempotency_key_is_reused(): void
    {
        $alice = User::factory()->create();
        $aliceOrder = Order::factory()->recycle($alice)->create();
        $this->signIn($alice);
        $this->postJson("/v1/orders/{$aliceOrder->id}/payments", ['method' => 'card'], ['Idempotency-Key' => 'cle-partagee-1'])->assertCreated();
        $this->signIn();

        $response = $this->postJson("/v1/orders/{$aliceOrder->id}/payments", ['method' => 'card'], ['Idempotency-Key' => 'cle-partagee-1']);

        $response->assertNotFound()->assertJsonMissingPath('amountCents');
    }

    public function test_returns_any_order_and_profile_when_admin_reads_them(): void
    {
        $order = Order::factory()->create();
        $this->signIn(User::factory()->admin()->create());

        $this->getJson("/v1/orders/{$order->id}")->assertOk()->assertJsonPath('id', $order->id);
        $this->getJson("/v1/users/{$order->user_id}")->assertOk()->assertJsonPath('id', $order->user_id);
    }
}
