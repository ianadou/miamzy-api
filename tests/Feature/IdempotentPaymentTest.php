<?php

namespace Tests\Feature;

use App\Models\IdempotencyKey;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

final class IdempotentPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const string IDEMPOTENCY_KEY = '3f1c9a52-8d0e-4b7a-9c61-2a4b1e0f7d33';

    private const string OTHER_IDEMPOTENCY_KEY = '9b2e4f17-6c3a-4d58-8e09-7a1f5c2d4b60';

    /**
     * @param  array<string, string>  $headers
     */
    #[DataProvider('invalidKeyHeaders')]
    public function test_returns_missing_key_problem_when_idempotency_key_is_invalid(array $headers): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], $headers);

        $response->assertBadRequest()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/missing-idempotency-key',
                'title' => "Clé d'idempotence manquante",
                'status' => 400,
                'detail' => "L'en-tête Idempotency-Key est obligatoire : une clé unique de 8 à 100 caractères par tentative de paiement.",
                'instance' => "/v1/orders/{$order->id}/payments",
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    /**
     * @return array<string, array{array<string, string>}>
     */
    public static function invalidKeyHeaders(): array
    {
        return [
            'absente' => [[]],
            'trop courte' => [['Idempotency-Key' => 'abc1234']],
            'trop longue' => [['Idempotency-Key' => str_repeat('a', 101)]],
        ];
    }

    public function test_records_single_payment_when_same_request_is_sent_three_times(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);

        foreach (range(1, 3) as $attempt) {
            $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        }

        $this->assertDatabaseCount('payments', 1);
    }

    #[Group('filet')]
    public function test_replays_first_response_when_same_request_is_retried(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $first = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        $this->travel(5)->minutes();

        $retry = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $retry->assertCreated()->assertHeader('Content-Type', 'application/json');
        $this->assertSame($first->getContent(), $retry->getContent());
        $this->assertMatchesContract($retry->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    public function test_records_new_payment_when_another_order_is_paid_with_another_key(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $otherOrder = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response = $this->postJson("/v1/orders/{$otherOrder->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::OTHER_IDEMPOTENCY_KEY]);

        $response->assertCreated();
        $this->assertDatabaseCount('payments', 2);
    }

    public function test_returns_key_reused_problem_when_same_key_is_sent_with_another_body(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'paypal'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response->assertUnprocessable()->assertExactJson([
            'type' => 'https://miamzy.example/problems/idempotency-key-reused',
            'title' => "Clé d'idempotence déjà utilisée",
            'status' => 422,
            'detail' => 'Cette clé a déjà servi pour une autre requête : générez une nouvelle clé.',
            'instance' => "/v1/orders/{$order->id}/payments",
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    public function test_returns_in_progress_problem_when_same_request_is_still_being_processed(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        IdempotencyKey::query()->update(['response_status' => null, 'response_content_type' => null, 'response_body' => null]);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response->assertConflict()->assertExactJson([
            'type' => 'https://miamzy.example/problems/request-in-progress',
            'title' => 'Requête en cours de traitement',
            'status' => 409,
            'detail' => 'La première requête envoyée avec cette clé est encore en cours : réessayez dans un instant.',
            'instance' => "/v1/orders/{$order->id}/payments",
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    public function test_returns_conflict_problem_when_order_is_already_paid(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'paid']);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response->assertConflict()->assertExactJson([
            'type' => 'https://miamzy.example/problems/conflict',
            'title' => 'Conflit',
            'status' => 409,
            'detail' => 'Cette commande est déjà payée.',
            'instance' => "/v1/orders/{$order->id}/payments",
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    public function test_accepts_retry_with_same_key_when_first_attempt_failed(): void
    {
        $owner = $this->signIn();
        Exceptions::fake();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        Payment::creating(fn () => throw new RuntimeException('Panne simulée du paiement'));
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        Payment::flushEventListeners();

        $retry = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $retry->assertCreated();
    }

    public function test_forgets_key_when_retention_period_is_over(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        $this->travel(config()->integer('miamzy.idempotency_ttl_hours'))->hours();

        Artisan::call('model:prune', ['--model' => [IdempotencyKey::class]]);

        $this->assertDatabaseCount('idempotency_keys', 0);
    }

    public function test_keeps_key_when_retention_period_is_not_over(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);
        $this->travel(config()->integer('miamzy.idempotency_ttl_hours') - 1)->hours();

        Artisan::call('model:prune', ['--model' => [IdempotencyKey::class]]);

        $this->assertDatabaseCount('idempotency_keys', 1);
    }
}
