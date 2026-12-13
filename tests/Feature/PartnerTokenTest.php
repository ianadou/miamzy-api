<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PartnerToken;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('attaque')]
final class PartnerTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_token_once_and_stores_only_its_hash_when_admin_creates_partner_token(): void
    {
        $restaurant = Restaurant::factory()->create();
        $this->signIn(User::factory()->admin()->create());

        $response = $this->postJson('/v1/admin/partner-tokens', ['name' => 'Caisse du restaurant', 'restaurantId' => $restaurant->id]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Caisse du restaurant')
            ->assertJsonPath('restaurantId', $restaurant->id)
            ->assertJsonPath('scope', 'orders:read');
        $token = $response->json('token');
        $this->assertIsString($token);
        $this->assertStringStartsWith('mzp_', $token);
        $stored = PartnerToken::query()->sole();
        $this->assertSame(hash('sha256', $token), $stored->token_hash);
        $this->assertDatabaseMissing('partner_tokens', ['token_hash' => $token]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/admin/partner-tokens');
    }

    public function test_lists_orders_of_its_restaurant_only_when_partner_reads_them(): void
    {
        $restaurant = Restaurant::factory()->create();
        $ownOrder = Order::factory()->recycle($restaurant)->create();
        Order::factory()->count(2)->create();
        $this->signInAsPartner($restaurant);

        $response = $this->getJson("/v1/restaurants/{$restaurant->id}/orders");

        $response->assertOk()->assertJsonPath('data.*.id', [$ownOrder->id]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/restaurants/{restaurantId}/orders');
    }

    public function test_returns_forbidden_problem_when_partner_reads_orders_of_another_restaurant(): void
    {
        [$restaurant, $otherRestaurant] = Restaurant::factory()->count(2)->create();
        Order::factory()->recycle($otherRestaurant)->create();
        $this->signInAsPartner($restaurant);

        $response = $this->getJson("/v1/restaurants/{$otherRestaurant->id}/orders");

        $response->assertForbidden()->assertJsonMissingPath('data');
        $this->assertMatchesContract($response->baseResponse, 'get', '/restaurants/{restaurantId}/orders');
    }

    public function test_returns_forbidden_problem_when_partner_creates_or_pays_order(): void
    {
        $restaurant = Restaurant::factory()->create();
        $order = Order::factory()->recycle($restaurant)->create();
        $this->signInAsPartner($restaurant);

        $this->postJson('/v1/orders', ['restaurantId' => $restaurant->id, 'items' => []])->assertForbidden();
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => 'partenaire-paie-1'])->assertForbidden();
        $this->getJson("/v1/orders/{$order->id}")->assertForbidden();
        $this->getJson('/v1/admin/orders')->assertForbidden();
        $this->postJson('/v1/admin/partner-tokens', ['name' => 'Autre', 'restaurantId' => $restaurant->id])->assertForbidden();
    }

    public function test_returns_unauthenticated_problem_without_affecting_other_partner_when_partner_token_is_revoked(): void
    {
        $restaurant = Restaurant::factory()->create();
        $revoked = $this->signInAsPartner($restaurant);
        $revokedToken = $this->defaultHeaders['Authorization'];
        $this->signInAsPartner($restaurant);
        $otherToken = $this->defaultHeaders['Authorization'];
        $this->signIn(User::factory()->admin()->create());
        $this->deleteJson("/v1/admin/partner-tokens/{$revoked->id}")->assertNoContent();

        $revokedResponse = $this->getJson("/v1/restaurants/{$restaurant->id}/orders", ['Authorization' => $revokedToken]);
        $otherResponse = $this->getJson("/v1/restaurants/{$restaurant->id}/orders", ['Authorization' => $otherToken]);

        $revokedResponse->assertUnauthorized();
        $otherResponse->assertOk();
        $this->assertNotNull($revoked->fresh()?->revoked_at);
    }

    public function test_returns_unauthenticated_problem_when_partner_token_is_made_up(): void
    {
        $restaurant = Restaurant::factory()->create();

        $response = $this->getJson("/v1/restaurants/{$restaurant->id}/orders", ['Authorization' => 'Bearer mzp_'.str_repeat('a', 64)]);

        $response->assertUnauthorized();
    }

    public function test_returns_forbidden_problem_when_client_reads_restaurant_orders_or_manages_partners(): void
    {
        $restaurant = Restaurant::factory()->create();
        $this->signIn();

        $this->getJson("/v1/restaurants/{$restaurant->id}/orders")->assertForbidden();
        $this->postJson('/v1/admin/partner-tokens', ['name' => 'Pirate', 'restaurantId' => $restaurant->id])->assertForbidden();
        $this->assertSame(0, PartnerToken::query()->count());
    }

    public function test_returns_validation_problem_when_partner_token_names_unknown_restaurant(): void
    {
        $this->signIn(User::factory()->admin()->create());

        $response = $this->postJson('/v1/admin/partner-tokens', ['name' => 'Caisse', 'restaurantId' => 999999]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'restaurantId', 'detail' => "Ce restaurant n'existe pas."],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/admin/partner-tokens');
    }

    public function test_returns_not_found_problem_when_admin_revokes_unknown_partner_token(): void
    {
        $this->signIn(User::factory()->admin()->create());

        $response = $this->deleteJson('/v1/admin/partner-tokens/999999');

        $response->assertNotFound();
        $this->assertMatchesContract($response->baseResponse, 'delete', '/admin/partner-tokens/{partnerTokenId}');
    }
}
