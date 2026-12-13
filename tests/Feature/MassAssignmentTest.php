<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('attaque')]
final class MassAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_updates_name_when_user_edits_own_profile(): void
    {
        $user = $this->signIn(User::factory()->create(['name' => 'Camille Dupont']));

        $response = $this->patchJson("/v1/users/{$user->id}", ['name' => 'Camille Martin']);

        $response->assertOk()->assertJsonPath('displayName', 'Camille M.');
        $this->assertSame('Camille Martin', $user->fresh()?->name);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/users/{userId}');
    }

    public function test_keeps_client_role_when_profile_update_sends_admin_role(): void
    {
        $user = $this->signIn();

        $response = $this->patchJson("/v1/users/{$user->id}", ['name' => 'Pirate', 'role' => 'admin', 'email' => 'pirate@miamzy.example', 'password' => 'nouveau-mot-de-passe']);

        $response->assertOk()->assertJsonPath('role', 'client');
        $fresh = $user->fresh();
        $this->assertSame(Role::Client, $fresh?->role);
        $this->assertSame($user->email, $fresh->email);
        $this->assertSame($user->password, $fresh->password);
        $this->getJson('/v1/admin/orders')->assertForbidden();
    }

    public function test_returns_not_found_problem_when_user_edits_profile_of_another_user(): void
    {
        $other = User::factory()->create(['name' => 'Camille Dupont']);
        $this->signIn();

        $response = $this->patchJson("/v1/users/{$other->id}", ['name' => 'Pirate']);

        $response->assertNotFound();
        $this->assertSame('Camille Dupont', $other->fresh()?->name);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/users/{userId}');
    }

    public function test_returns_validation_problem_when_profile_update_has_no_name(): void
    {
        $user = $this->signIn();

        $response = $this->patchJson("/v1/users/{$user->id}", ['role' => 'admin']);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'name', 'detail' => 'Le nom est obligatoire.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/users/{userId}');
    }

    public function test_returns_validation_problem_when_quantity_is_negative(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 1250]);

        $response = $this->postJson('/v1/orders', [
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => -3]],
        ]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'items.0.quantity', 'detail' => 'La quantité doit valoir au moins 1.'],
        ]);
        $this->assertSame(0, Order::query()->count());
    }

    public function test_ignores_prices_and_status_when_client_sends_them_with_order(): void
    {
        $this->signIn();
        $dish = Dish::factory()->create(['price_cents' => 1250]);

        $response = $this->postJson('/v1/orders', [
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 2, 'unitPriceCents' => 1, 'priceCents' => 1]],
            'totalCents' => 1,
            'subtotalCents' => 1,
            'discountCents' => 2500,
            'status' => 'paid',
        ]);

        $response->assertCreated()
            ->assertJsonPath('items.0.unitPriceCents', 1250)
            ->assertJsonPath('totalCents', 2500)
            ->assertJsonPath('discountCents', 0)
            ->assertJsonPath('status', 'pending');
    }

    public function test_returns_validation_problem_when_order_status_is_unknown(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'rembourse']);

        $response->assertUnprocessable()->assertJsonPath('errors.0.field', 'status');
        $this->assertSame(OrderStatus::Paid, $order->fresh()?->status);
    }
}
