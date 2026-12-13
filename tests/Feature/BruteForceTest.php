<?php

namespace Tests\Feature;

use App\Auth\LoginAttempts;
use App\Exceptions\AccountLockedException;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

#[Group('attaque')]
final class BruteForceTest extends TestCase
{
    use RefreshDatabase;

    private const string PASSWORD = 'mot-de-passe-correct';

    public function test_returns_too_many_requests_problem_with_retry_after_when_five_attempts_failed(): void
    {
        $user = $this->account();
        $this->failTimes(5, $user->email);

        $response = $this->logIn($user->email, 'encore-un-essai');

        $response->assertTooManyRequests()
            ->assertJsonPath('type', 'https://miamzy.example/problems/too-many-requests')
            ->assertHeader('Retry-After', '900');
        $this->assertMatchesContract($response->baseResponse, 'post', '/tokens');
    }

    public function test_answers_unauthorized_while_attempts_remain(): void
    {
        $user = $this->account();
        $this->failTimes(4, $user->email);

        $response = $this->logIn($user->email, 'cinquieme-essai');

        $response->assertUnauthorized();
    }

    public function test_refuses_correct_password_when_account_is_locked(): void
    {
        $user = $this->account();
        $this->failTimes(5, $user->email);

        $response = $this->logIn($user->email, self::PASSWORD);

        $response->assertTooManyRequests()->assertJsonMissingPath('accessToken');
    }

    public function test_accepts_correct_password_when_lockout_has_expired(): void
    {
        $user = $this->account();
        $this->failTimes(5, $user->email);
        $this->travel(901)->seconds();

        $response = $this->logIn($user->email, self::PASSWORD);

        $response->assertOk();
    }

    public function test_locks_unknown_account_like_existing_account(): void
    {
        $this->failTimes(5, 'personne@miamzy.example');

        $response = $this->logIn('personne@miamzy.example', 'encore-un-essai');

        $response->assertTooManyRequests()->assertHeader('Retry-After', '900');
    }

    public function test_counts_failures_whatever_the_email_case(): void
    {
        $user = $this->account();
        $this->failTimes(5, mb_strtoupper($user->email));

        $response = $this->logIn($user->email, self::PASSWORD);

        $response->assertTooManyRequests();
    }

    public function test_keeps_other_account_open_when_one_account_is_locked(): void
    {
        $locked = $this->account();
        $other = $this->account();
        $this->failTimes(5, $locked->email);

        $response = $this->logIn($other->email, self::PASSWORD);

        $response->assertOk();
    }

    public function test_resets_failure_count_when_login_succeeds(): void
    {
        $user = $this->account();
        $this->failTimes(4, $user->email);
        $this->logIn($user->email, self::PASSWORD)->assertOk();
        $this->failTimes(4, $user->email);

        $response = $this->logIn($user->email, 'cinquieme-essai');

        $response->assertUnauthorized();
    }

    public function test_logs_failure_without_attempted_password(): void
    {
        $user = $this->account();
        $log = Log::spy();

        $this->logIn($user->email, 'secret-tente-par-attaquant');

        $log->shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => $context['account'] === hash('sha256', $user->email)
            && $context['ip'] === '127.0.0.1'
            && ! str_contains($message.json_encode($context), 'secret-tente-par-attaquant')
            && ! str_contains($message.json_encode($context), $user->email))->once();
    }

    public function test_logs_lockout_when_account_is_locked(): void
    {
        $user = $this->account();
        $this->failTimes(5, $user->email);
        $log = Log::spy();

        $this->logIn($user->email, self::PASSWORD);

        $log->shouldHaveReceived('warning')->withArgs(fn (string $message, array $context) => str_contains($message, 'bloqué') && $context['account'] === hash('sha256', $user->email))->once();
    }

    public function test_refuses_sixth_attempt_when_five_attempts_are_still_being_checked(): void
    {
        $attempts = app(LoginAttempts::class);
        foreach (range(1, 5) as $attempt) {
            $attempts->reserve('cible@miamzy.example', '203.0.113.7');
        }

        $this->expectException(AccountLockedException::class);

        $attempts->reserve('CIBLE@miamzy.example', '203.0.113.8');
    }

    public function test_keeps_counting_attempts_already_past_lock_check_when_account_gets_locked(): void
    {
        $attempts = app(LoginAttempts::class);
        foreach (range(1, 6) as $attempt) {
            rescue(fn () => $attempts->reserve('cible@miamzy.example', '203.0.113.7'), report: false);
        }
        RateLimiter::clear('login-lock:'.hash('sha256', 'cible@miamzy.example'));

        $this->expectException(AccountLockedException::class);

        $attempts->reserve('cible@miamzy.example', '203.0.113.8');
    }

    private function account(): User
    {
        return User::factory()->create(['password' => Hash::make(self::PASSWORD)]);
    }

    private function failTimes(int $times, string $email): void
    {
        foreach (range(1, $times) as $attempt) {
            $this->logIn($email, "mauvais-mot-de-passe-{$attempt}")->assertUnauthorized();
        }
    }

    /**
     * @return TestResponse<Response>
     */
    private function logIn(string $email, string $password): TestResponse
    {
        return $this->postJson('/v1/tokens', ['email' => $email, 'password' => $password]);
    }
}
