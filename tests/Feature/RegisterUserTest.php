<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class RegisterUserTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'correct-horse-battery';

    public function test_creates_client_account_when_registration_is_valid(): void
    {
        $this->travelTo('2026-12-13 10:00:00');

        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => self::PASSWORD]);

        $user = User::query()->sole();
        $response->assertCreated()
            ->assertHeader('Location', url("/v1/users/{$user->id}"))
            ->assertExactJson([
                'id' => $user->id,
                'displayName' => 'Camille D.',
                'role' => 'client',
                'memberSince' => '2026-12-13T10:00:00Z',
            ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/users');
    }

    public function test_creates_client_account_when_registration_asks_for_admin_role(): void
    {
        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => self::PASSWORD, 'role' => 'admin']);

        $response->assertCreated()->assertJsonPath('role', 'client');
        $this->assertSame(Role::Client, User::query()->sole()->role);
    }

    public function test_stores_only_a_bcrypt_hash_when_account_is_created(): void
    {
        $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => self::PASSWORD]);

        $storedPassword = User::query()->sole()->password;
        $this->assertStringStartsWith('$2y$', $storedPassword);
        $this->assertStringNotContainsString(self::PASSWORD, $storedPassword);
        $this->assertTrue(Hash::check(self::PASSWORD, $storedPassword));
    }

    public function test_hides_password_and_its_hash_when_account_is_created(): void
    {
        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => self::PASSWORD]);

        $values = $response->collect()->dot();
        $this->assertNotContains(self::PASSWORD, $values);
        $this->assertNotContains(User::query()->sole()->password, $values);
        $this->assertNotContains('camille@example.com', $values);
    }

    public function test_stores_email_in_lowercase_when_account_is_created(): void
    {
        $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'Camille@Example.COM', 'password' => self::PASSWORD]);

        $this->assertSame('camille@example.com', User::query()->sole()->email);
    }

    public function test_returns_validation_problem_when_email_is_already_used(): void
    {
        User::factory()->create(['email' => 'camille@example.com']);

        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'CAMILLE@example.com', 'password' => self::PASSWORD]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'email', 'detail' => 'Cette adresse e-mail est déjà utilisée.'],
        ]);
        $this->assertMatchesContract($response->baseResponse, 'post', '/users');
    }

    public function test_returns_validation_problem_when_password_is_too_short(): void
    {
        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => 'azerty']);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'password', 'detail' => 'Le mot de passe doit contenir au moins 12 caractères.'],
        ]);
        $this->assertDatabaseEmpty('users');
    }

    public function test_returns_validation_problem_when_password_exceeds_bcrypt_limit(): void
    {
        $response = $this->postJson('/v1/users', ['name' => 'Camille Dupont', 'email' => 'camille@example.com', 'password' => str_repeat('é', 37)]);

        $response->assertUnprocessable()->assertJsonPath('errors', [
            ['field' => 'password', 'detail' => 'Le mot de passe ne peut pas dépasser 72 octets.'],
        ]);
    }
}
