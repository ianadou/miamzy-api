<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

final class ProblemDetailsTest extends TestCase
{
    use RefreshDatabase;

    #[Group('filet')]
    public function test_returns_not_found_problem_when_order_does_not_exist(): void
    {
        $this->signIn();
        $response = $this->getJson('/v1/orders/999999');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/not-found',
                'title' => 'Ressource introuvable',
                'status' => 404,
                'instance' => '/v1/orders/999999',
            ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/orders/{orderId}');
    }

    public function test_returns_invalid_json_problem_when_body_is_malformed(): void
    {
        $this->signIn();
        $response = $this->call('POST', '/v1/orders', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', ...$this->authorizationServerVariables()], content: '{"userId": 1,');

        $response->assertBadRequest()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/invalid-json',
                'title' => 'JSON illisible',
                'status' => 400,
                'instance' => '/v1/orders',
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/orders');
    }

    public function test_accepts_request_without_body_when_content_type_is_json(): void
    {
        $this->signIn();
        $response = $this->call('GET', '/v1/orders', server: ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json', ...$this->authorizationServerVariables()]);

        $response->assertOk();
    }

    public function test_returns_problem_when_client_does_not_ask_for_json(): void
    {
        $this->signIn();
        $response = $this->get('/v1/orders/999999');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('type', 'https://miamzy.example/problems/not-found');
    }

    public function test_hides_technical_details_when_unexpected_error_occurs(): void
    {
        $this->signIn();
        Exceptions::fake();
        Route::get('v1/panne', fn () => throw new RuntimeException('SQLSTATE[23503] orders_user_id_foreign'));

        $response = $this->getJson('/v1/panne');

        $response->assertInternalServerError()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/internal-error',
                'title' => 'Erreur interne',
                'status' => 500,
                'instance' => '/v1/panne',
            ]);
    }

    public function test_reports_technical_details_when_unexpected_error_occurs(): void
    {
        $this->signIn();
        Exceptions::fake();
        Route::get('v1/panne', fn () => throw new RuntimeException('SQLSTATE[23503] orders_user_id_foreign'));

        $this->getJson('/v1/panne');

        Exceptions::assertReported(fn (RuntimeException $exception) => $exception->getMessage() === 'SQLSTATE[23503] orders_user_id_foreign');
    }

    public function test_returns_generic_problem_when_method_is_not_allowed(): void
    {
        $this->signIn();
        $response = $this->deleteJson('/v1/orders');

        $response->assertMethodNotAllowed()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertHeader('Allow', 'GET, HEAD, POST')
            ->assertExactJson([
                'type' => 'about:blank',
                'title' => 'Method Not Allowed',
                'status' => 405,
                'instance' => '/v1/orders',
            ]);
    }
}
