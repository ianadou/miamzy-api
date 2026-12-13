<?php

namespace Tests\Feature;

use App\Auth\UserTokens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use RuntimeException;
use Tests\TestCase;

final class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'correct-horse-battery';

    public function test_returns_signed_token_valid_fifteen_minutes_when_credentials_are_valid(): void
    {
        $user = User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);
        $this->freezeTime();

        $response = $this->postJson('/v1/tokens', ['email' => 'camille@example.com', 'password' => self::PASSWORD]);

        $response->assertOk()
            ->assertJsonPath('tokenType', 'Bearer')
            ->assertJsonPath('expiresIn', 900);
        [$header, $claims] = $this->decodeUnverified($response->json('accessToken'));
        $this->assertSame(['typ' => 'JWT', 'alg' => 'HS256'], $header);
        $this->assertSame((string) $user->id, $claims['sub']);
        $this->assertSame('client', $claims['role']);
        $this->assertSame(now()->getTimestamp() + 900, $claims['exp']);
        $this->assertMatchesContract($response->baseResponse, 'post', '/tokens');
    }

    #[Group('attaque')]
    public function test_puts_no_personal_data_in_token_when_credentials_are_valid(): void
    {
        $user = User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $response = $this->postJson('/v1/tokens', ['email' => 'camille@example.com', 'password' => self::PASSWORD]);

        [, $claims] = $this->decodeUnverified($response->json('accessToken'));
        $this->assertSame(['iss', 'aud', 'iat', 'sub', 'role', 'exp'], array_keys($claims));
        $this->assertNotContains($user->email, $claims);
        $this->assertNotContains($user->name, $claims);
    }

    #[Group('attaque')]
    public function test_caps_token_lifetime_at_fifteen_minutes_when_configured_longer(): void
    {
        config(['miamzy.jwt.ttl_seconds' => 86400]);
        User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $response = $this->postJson('/v1/tokens', ['email' => 'camille@example.com', 'password' => self::PASSWORD]);

        $response->assertOk()->assertJsonPath('expiresIn', 900);
    }

    public function test_accepts_email_in_any_case_when_credentials_are_valid(): void
    {
        User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $response = $this->postJson('/v1/tokens', ['email' => 'Camille@Example.com', 'password' => self::PASSWORD]);

        $response->assertOk();
    }

    public function test_returns_invalid_credentials_problem_when_password_is_wrong(): void
    {
        User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $response = $this->postJson('/v1/tokens', ['email' => 'camille@example.com', 'password' => 'mauvais-mot-de-passe']);

        $response->assertUnauthorized()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/invalid-credentials',
                'title' => 'Identifiants invalides',
                'status' => 401,
                'detail' => 'E-mail ou mot de passe incorrect.',
                'instance' => '/v1/tokens',
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/tokens');
    }

    #[Group('attaque')]
    public function test_returns_same_response_when_account_is_unknown_or_password_is_wrong(): void
    {
        User::factory()->create(['email' => 'camille@example.com', 'password' => Hash::make(self::PASSWORD)]);

        $wrongPassword = $this->postJson('/v1/tokens', ['email' => 'camille@example.com', 'password' => 'mauvais-mot-de-passe']);
        $unknownAccount = $this->postJson('/v1/tokens', ['email' => 'inconnu@example.com', 'password' => 'mauvais-mot-de-passe']);

        $this->assertSame($wrongPassword->status(), $unknownAccount->status());
        $this->assertSame($wrongPassword->getContent(), $unknownAccount->getContent());
        $this->assertSame($wrongPassword->headers->get('WWW-Authenticate'), $unknownAccount->headers->get('WWW-Authenticate'));
    }

    public function test_returns_validation_problem_when_credentials_are_missing(): void
    {
        $response = $this->postJson('/v1/tokens', []);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'email', 'detail' => "L'adresse e-mail est obligatoire."],
            ['field' => 'password', 'detail' => 'Le mot de passe est obligatoire.'],
        ]);
    }

    public function test_serves_request_when_token_is_valid(): void
    {
        $this->signIn();

        $response = $this->getJson('/v1/orders');

        $response->assertOk();
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function protectedRoutes(): iterable
    {
        yield 'lister les commandes' => ['GET', '/v1/orders', '/orders'];
        yield 'créer une commande' => ['POST', '/v1/orders', '/orders'];
        yield 'voir une commande' => ['GET', '/v1/orders/1', '/orders/{orderId}'];
        yield 'payer une commande' => ['POST', '/v1/orders/1/payments', '/orders/{orderId}/payments'];
        yield 'voir un profil' => ['GET', '/v1/users/1', '/users/{userId}'];
        yield 'envoyer une position' => ['PUT', '/v1/couriers/1/position', '/couriers/{courierId}/position'];
        yield 'voir une position' => ['GET', '/v1/couriers/1/position', '/couriers/{courierId}/position'];
    }

    #[Group('attaque')]
    #[DataProvider('protectedRoutes')]
    public function test_returns_unauthenticated_problem_when_token_is_missing(string $method, string $uri, string $contractPath): void
    {
        $response = $this->json($method, $uri);

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer')
            ->assertExactJson([
                'type' => 'https://miamzy.example/problems/unauthenticated',
                'title' => 'Authentification requise',
                'status' => 401,
                'detail' => "Jeton d'accès absent : connectez-vous avec POST /v1/tokens.",
                'instance' => $uri,
            ]);
        $this->assertMatchesContract($response->baseResponse, strtolower($method), $contractPath);
    }

    #[Group('attaque')]
    public function test_returns_invalid_token_problem_when_token_is_expired(): void
    {
        $this->signIn();
        $this->travel(15)->minutes();
        $this->travel(1)->seconds();

        $response = $this->getJson('/v1/orders');

        $response->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"')
            ->assertJsonPath('type', 'https://miamzy.example/problems/unauthenticated')
            ->assertJsonPath('detail', "Jeton d'accès invalide ou expiré : reconnectez-vous avec POST /v1/tokens.");
    }

    public function test_serves_request_until_last_second_when_token_is_about_to_expire(): void
    {
        $this->signIn();
        $this->travel(15)->minutes();
        $this->travel(-1)->seconds();

        $response = $this->getJson('/v1/orders');

        $response->assertOk();
    }

    #[Group('attaque')]
    public function test_returns_invalid_token_problem_when_account_no_longer_exists(): void
    {
        $user = $this->signIn();
        $user->delete();

        $response = $this->getJson('/v1/orders');

        $response->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"');
    }

    #[Group('attaque')]
    public function test_returns_invalid_token_problem_when_authorization_is_not_a_jwt(): void
    {
        $response = $this->getJson('/v1/orders', ['Authorization' => 'Bearer pas-un-jeton']);

        $response->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Bearer error="invalid_token"');
    }

    #[Group('attaque')]
    public function test_identifies_each_request_by_its_own_token_when_tokens_change(): void
    {
        $camille = User::factory()->create();
        $dominique = User::factory()->create();
        $this->signIn($camille);
        $this->getJson('/v1/orders')->assertOk();
        $dominique->delete();
        $this->signIn($dominique);

        $response = $this->getJson('/v1/orders');

        $response->assertUnauthorized();
    }

    #[Group('attaque')]
    public function test_refuses_to_sign_token_when_secret_is_shorter_than_thirty_two_characters(): void
    {
        config(['miamzy.jwt.secret' => 'trop-court']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('JWT_SECRET doit contenir au moins 32 caractères.');

        app(UserTokens::class)->issue(User::factory()->create());
    }

    /**
     * @return array{array<mixed>, array<mixed>}
     */
    private function decodeUnverified(mixed $token): array
    {
        $this->assertIsString($token);
        [$header, $claims] = array_map(
            fn (string $part) => json_decode(base64_decode(strtr($part, '-_', '+/')), true),
            array_slice(explode('.', $token), 0, 2),
        );
        $this->assertIsArray($header);
        $this->assertIsArray($claims);

        return [$header, $claims];
    }
}
