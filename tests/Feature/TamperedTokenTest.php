<?php

namespace Tests\Feature;

use App\Auth\UserTokens;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

#[Group('attaque')]
final class TamperedTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_invalid_token_problem_when_role_is_changed_by_hand(): void
    {
        $token = app(UserTokens::class)->issue(User::factory()->create())->token;
        [$header, $claims, $signature] = explode('.', $token);
        $forgedClaims = $this->base64UrlEncode((string) json_encode([...$this->decodeSegment($claims), 'role' => 'admin']));

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$header}.{$forgedClaims}.{$signature}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_user_is_changed_by_hand(): void
    {
        $victim = User::factory()->create();
        $token = app(UserTokens::class)->issue(User::factory()->create())->token;
        [$header, $claims, $signature] = explode('.', $token);
        $forgedClaims = $this->base64UrlEncode((string) json_encode([...$this->decodeSegment($claims), 'sub' => (string) $victim->id]));

        $response = $this->getJson("/v1/users/{$victim->id}", ['Authorization' => "Bearer {$header}.{$forgedClaims}.{$signature}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_token_has_no_signature(): void
    {
        $user = User::factory()->create();
        $header = $this->base64UrlEncode((string) json_encode(['alg' => 'none', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode((string) json_encode($this->validClaims($user)));

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$header}.{$claims}."]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_token_is_signed_with_another_key(): void
    {
        $forged = JWT::encode($this->validClaims(User::factory()->create()), Str::random(64), 'HS256');

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$forged}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_token_uses_another_algorithm_with_our_key(): void
    {
        $forged = JWT::encode($this->validClaims(User::factory()->create()), config()->string('miamzy.jwt.secret'), 'HS512');

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$forged}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_signed_token_has_no_expiration(): void
    {
        $claims = $this->validClaims(User::factory()->create());
        unset($claims['exp']);
        $forged = JWT::encode($claims, config()->string('miamzy.jwt.secret'), 'HS256');

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$forged}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_returns_invalid_token_problem_when_signed_token_targets_another_audience(): void
    {
        $forged = JWT::encode([...$this->validClaims(User::factory()->create()), 'aud' => 'autre-api'], config()->string('miamzy.jwt.secret'), 'HS256');

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$forged}"]);

        $this->assertRejectedAsInvalidToken($response->baseResponse);
    }

    public function test_serves_request_when_claims_are_signed_with_our_key(): void
    {
        $token = JWT::encode($this->validClaims(User::factory()->create()), config()->string('miamzy.jwt.secret'), 'HS256');

        $response = $this->getJson('/v1/orders', ['Authorization' => "Bearer {$token}"]);

        $response->assertOk();
    }

    /**
     * @return array<string, mixed>
     */
    private function validClaims(User $user): array
    {
        return [
            'iss' => 'miamzy-auth',
            'aud' => 'miamzy-api',
            'iat' => now()->getTimestamp(),
            'sub' => (string) $user->id,
            'role' => 'admin',
            'exp' => now()->addMinutes(15)->getTimestamp(),
        ];
    }

    private function assertRejectedAsInvalidToken(Response $response): void
    {
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('Bearer error="invalid_token"', $response->headers->get('WWW-Authenticate'));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeSegment(string $segment): array
    {
        $decoded = json_decode(base64_decode(strtr($segment, '-_', '+/')), true);
        $this->assertIsArray($decoded);

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
