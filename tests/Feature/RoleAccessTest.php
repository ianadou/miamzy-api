<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Http\Attributes\AllowPartners;
use App\Http\Attributes\AllowRoles;
use App\Http\Attributes\PublicEndpoint;
use App\Models\Courier;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('attaque')]
final class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_orders_of_every_client_when_admin_calls_admin_route(): void
    {
        $orders = Order::factory()->count(3)->create();
        $this->signIn(User::factory()->admin()->create());

        $response = $this->getJson('/v1/admin/orders');

        $response->assertOk()->assertJsonPath('data.*.id', $orders->reverse()->pluck('id')->values()->all());
        $this->assertMatchesContract($response->baseResponse, 'get', '/admin/orders');
    }

    public function test_returns_forbidden_problem_when_client_calls_admin_route(): void
    {
        $this->signIn();

        $response = $this->getJson('/v1/admin/orders');

        $response->assertForbidden()->assertJsonPath('type', 'https://miamzy.example/problems/forbidden');
        $this->assertMatchesContract($response->baseResponse, 'get', '/admin/orders');
    }

    public function test_returns_forbidden_problem_when_courier_calls_admin_route(): void
    {
        $this->signInAsCourier();

        $response = $this->getJson('/v1/admin/orders');

        $response->assertForbidden();
    }

    public function test_returns_unauthenticated_problem_when_admin_route_is_called_without_token(): void
    {
        $response = $this->getJson('/v1/admin/orders');

        $response->assertUnauthorized();
        $this->assertMatchesContract($response->baseResponse, 'get', '/admin/orders');
    }

    public function test_marks_order_delivered_when_courier_delivers_paid_order(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'delivered']);

        $response->assertOk()->assertJsonPath('status', 'delivered');
        $this->assertSame(OrderStatus::Delivered, $order->fresh()?->status);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/orders/{orderId}');
    }

    public function test_returns_forbidden_problem_without_change_when_client_marks_own_order_delivered(): void
    {
        $client = User::factory()->create();
        $order = Order::factory()->recycle($client)->create(['status' => OrderStatus::Paid]);
        $this->signIn($client);

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'delivered']);

        $response->assertForbidden();
        $this->assertSame(OrderStatus::Paid, $order->fresh()?->status);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/orders/{orderId}');
    }

    public function test_returns_conflict_problem_when_courier_delivers_order_twice(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Delivered]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'delivered']);

        $response->assertConflict();
        $this->assertMatchesContract($response->baseResponse, 'patch', '/orders/{orderId}');
    }

    public function test_returns_not_found_problem_when_courier_delivers_unpaid_order(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'delivered']);

        $response->assertNotFound();
        $this->assertSame(OrderStatus::Pending, $order->fresh()?->status);
    }

    public function test_returns_validation_problem_when_courier_sends_unknown_status(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'volee']);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'status', 'detail' => 'Le seul statut accepté est delivered.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'patch', '/orders/{orderId}');
    }

    public function test_returns_validation_problem_when_courier_moves_order_back_to_pending(): void
    {
        $order = Order::factory()->create(['status' => OrderStatus::Paid]);
        $this->signInAsCourier();

        $response = $this->patchJson("/v1/orders/{$order->id}", ['status' => 'pending']);

        $response->assertUnprocessable();
        $this->assertSame(OrderStatus::Paid, $order->fresh()?->status);
    }

    public function test_returns_paid_order_but_hides_pending_order_when_courier_reads_them(): void
    {
        $paid = Order::factory()->create(['status' => OrderStatus::Paid]);
        $pending = Order::factory()->create(['status' => OrderStatus::Pending]);
        $this->signInAsCourier();

        $this->getJson("/v1/orders/{$paid->id}")->assertOk();
        $this->getJson("/v1/orders/{$pending->id}")->assertNotFound();
    }

    public function test_returns_forbidden_problem_when_courier_uses_client_routes(): void
    {
        $order = Order::factory()->create();
        $this->signInAsCourier();

        $this->getJson('/v1/orders')->assertForbidden();
        $this->postJson('/v1/orders', [])->assertForbidden();
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => 'livreur-paie-1'])->assertForbidden();
    }

    public function test_returns_forbidden_problem_when_courier_sends_position_of_another_courier(): void
    {
        $otherCourier = Courier::factory()->create();
        $this->signInAsCourier();

        $response = $this->putJson("/v1/couriers/{$otherCourier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertForbidden();
        $this->assertMatchesContract($response->baseResponse, 'put', '/couriers/{courierId}/position');
    }

    public function test_returns_forbidden_problem_when_client_sends_courier_position(): void
    {
        $courier = Courier::factory()->create();
        $this->signIn();

        $response = $this->putJson("/v1/couriers/{$courier->id}/position", ['latitude' => 45.764, 'longitude' => 4.8357]);

        $response->assertForbidden();
    }

    public function test_returns_forbidden_problem_when_route_declares_no_role(): void
    {
        Route::middleware('api')->prefix('v1')->get('route-sans-role', fn () => ['secret' => true]);
        $this->signIn(User::factory()->admin()->create());

        $response = $this->getJson('/v1/route-sans-role');

        $response->assertForbidden()->assertJsonMissingPath('secret');
    }

    public function test_declares_who_may_call_when_route_is_registered(): void
    {
        $undeclared = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $route) => str_starts_with($route->uri(), 'v1/'))
            ->reject(fn (RoutingRoute $route) => PublicEndpoint::covers($route) || AllowRoles::on($route) !== null || AllowPartners::on($route))
            ->map(fn (RoutingRoute $route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()
            ->all();

        $this->assertSame([], $undeclared);
    }
}
