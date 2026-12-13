<?php

namespace App\Auth;

use App\Exceptions\AccountLockedException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Log;

final class LoginAttempts
{
    public function __construct(private readonly RateLimiter $limiter) {}

    public function reserve(string $email, string $ip): int
    {
        if ($this->limiter->tooManyAttempts($this->lockKey($email), 1)) {
            $this->refuse($email, $ip);
        }

        $attempt = $this->limiter->hit($this->attemptsKey($email), $this->lockoutSeconds());

        if ($attempt > $this->maxFailures()) {
            $this->lock($email);
            $this->refuse($email, $ip);
        }

        return $attempt;
    }

    public function recordFailure(string $email, string $ip, int $attempt): void
    {
        Log::warning('Échec de connexion.', ['account' => $this->account($email), 'ip' => $ip, 'failures' => $attempt]);

        if ($attempt >= $this->maxFailures()) {
            $this->lock($email);
        }
    }

    public function clear(string $email): void
    {
        $this->limiter->clear($this->attemptsKey($email));
    }

    private function refuse(string $email, string $ip): never
    {
        Log::warning('Connexion refusée : compte bloqué après trop d\'échecs.', ['account' => $this->account($email), 'ip' => $ip]);

        throw new AccountLockedException($this->limiter->availableIn($this->lockKey($email)));
    }

    private function lock(string $email): void
    {
        if (! $this->limiter->tooManyAttempts($this->lockKey($email), 1)) {
            $this->limiter->hit($this->lockKey($email), $this->lockoutSeconds());
        }
    }

    private function attemptsKey(string $email): string
    {
        return 'login-attempts:'.$this->account($email);
    }

    private function lockKey(string $email): string
    {
        return 'login-lock:'.$this->account($email);
    }

    private function account(string $email): string
    {
        return hash('sha256', mb_strtolower($email));
    }

    private function maxFailures(): int
    {
        return config()->integer('miamzy.login.max_failures');
    }

    private function lockoutSeconds(): int
    {
        return config()->integer('miamzy.login.lockout_seconds');
    }
}
