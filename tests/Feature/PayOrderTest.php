<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PayOrderTest extends TestCase
{
    use RefreshDatabase;

    private const string IDEMPOTENCY_KEY = '3f1c9a52-8d0e-4b7a-9c61-2a4b1e0f7d33';

    public function test_records_payment_of_order_total_when_order_is_pending(): void
    {
        $owner = User::factory()->create();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending', 'total_cents' => 3150, 'currency' => 'EUR']);
        $this->travelTo('2026-12-10 09:31:00');
        $this->signIn($owner);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'card'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response->assertCreated()->assertExactJson([
            'id' => Payment::query()->sole()->id,
            'orderId' => $order->id,
            'amountCents' => 3150,
            'currency' => 'EUR',
            'method' => 'card',
            'status' => 'succeeded',
            'createdAt' => '2026-12-10T09:31:00Z',
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }

    public function test_marks_order_as_paid_when_payment_succeeds(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);
        $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'paypal'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response = $this->getJson("/v1/orders/{$order->id}");

        $response->assertJsonPath('status', 'paid');
    }

    public function test_returns_validation_problem_when_payment_method_is_unknown(): void
    {
        $owner = $this->signIn();
        $order = Order::factory()->recycle($owner)->create(['status' => 'pending']);

        $response = $this->postJson("/v1/orders/{$order->id}/payments", ['method' => 'cash'], ['Idempotency-Key' => self::IDEMPOTENCY_KEY]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'method', 'detail' => 'Le moyen de paiement doit être card ou paypal.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders/{orderId}/payments');
    }
}
