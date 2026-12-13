<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ShowUserProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_public_profile_when_user_exists(): void
    {
        $this->signIn();
        $user = User::factory()->create(['name' => 'Camille Dupont', 'created_at' => '2025-03-01 08:30:00']);

        $response = $this->getJson("/v1/users/{$user->id}");

        $response->assertOk()->assertExactJson([
            'id' => $user->id,
            'displayName' => 'Camille D.',
            'role' => 'client',
            'memberSince' => '2025-03-01T08:30:00Z',
        ]);
        $this->assertMatchesContract($response->baseResponse, 'get', '/users/{userId}');
    }
}
