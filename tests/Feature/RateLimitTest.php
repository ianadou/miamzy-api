<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

final class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_too_many_requests_problem_when_write_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.writes' => 2]);
        $this->freezeTime();
        $dish = Dish::factory()->create();
        $payload = [
            'userId' => User::factory()->create()->id,
            'restaurantId' => $dish->restaurant_id,
            'items' => [['dishId' => $dish->id, 'quantity' => 1]],
        ];
        $this->postJson('/v1/orders', $payload);
        $this->postJson('/v1/orders', $payload);

        $response = $this->postJson('/v1/orders', $payload);

        $response->assertTooManyRequests()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/too-many-requests',
                'title' => 'Trop de requêtes',
                'status' => 429,
                'detail' => 'Limite de 2 requêtes par minute atteinte : réessayez dans 60 secondes.',
                'instance' => '/v1/orders',
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders');
    }

    public function test_returns_too_many_requests_problem_when_read_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.reads' => 1]);
        $user = User::factory()->create();
        $this->getJson("/v1/users/{$user->id}");

        $response = $this->getJson("/v1/users/{$user->id}");

        $response->assertTooManyRequests()->assertJsonPath('type', 'https://miamzy.example/problems/too-many-requests');
        $this->assertMatchesContract($response->baseResponse, 'get', '/users/{userId}');
    }

    public function test_tells_client_when_to_retry_when_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.reads' => 1]);
        $this->freezeTime();
        $this->getJson('/v1/orders');
        $this->travel(15)->seconds();

        $response = $this->getJson('/v1/orders');

        $response->assertTooManyRequests()->assertHeader('Retry-After', '45');
    }

    public function test_exposes_quota_headers_when_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.reads' => 1]);
        $this->getJson('/v1/orders');

        $response = $this->getJson('/v1/orders');

        $response->assertHeader('X-RateLimit-Limit', '1')->assertHeader('X-RateLimit-Remaining', '0');
    }

    public function test_serves_other_client_when_first_client_is_limited(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.reads' => 1]);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->getJson('/v1/orders');
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])->getJson('/v1/orders');

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])->getJson('/v1/orders');

        $response->assertOk();
    }

    #[Group('filet')]
    public function test_refuses_request_without_querying_database_when_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.writes' => 1]);
        $order = Order::factory()->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => fake()->uuid()]);
        DB::enableQueryLog();

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => fake()->uuid()]);

        $response->assertTooManyRequests();
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_keeps_reading_when_write_limit_is_exceeded(): void
    {
        $this->signIn();
        config(['miamzy.rate_limit.reads' => 1, 'miamzy.rate_limit.writes' => 1]);
        $this->postJson('/v1/orders', []);

        $response = $this->getJson('/v1/orders');

        $response->assertOk();
    }

    public function test_counts_each_client_separately_when_behind_trusted_proxy(): void
    {
        $this->signIn();
        config(['trustedproxy.proxies' => '10.0.0.1', 'miamzy.rate_limit.reads' => 1]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/v1/orders', ['X-Forwarded-For' => '203.0.113.10']);
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/v1/orders', ['X-Forwarded-For' => '203.0.113.10']);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->getJson('/v1/orders', ['X-Forwarded-For' => '203.0.113.20']);

        $response->assertOk();
    }

    public function test_ignores_forwarded_address_when_sender_is_not_trusted_proxy(): void
    {
        $this->signIn();
        config(['trustedproxy.proxies' => '10.0.0.1', 'miamzy.rate_limit.reads' => 1]);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->getJson('/v1/orders', ['X-Forwarded-For' => '203.0.113.10']);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.7'])->getJson('/v1/orders', ['X-Forwarded-For' => '203.0.113.20']);

        $response->assertTooManyRequests();
    }
}
