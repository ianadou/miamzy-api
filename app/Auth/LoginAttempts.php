<?php

namespace App\Auth;

use App\Exceptions\AccountLockedException;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Facades\Log;

final class LoginAttempts
{
    public function __construct(private readonly RateLimiter $limiter) {}

    public function ensureNotLocked(string $email, string $ip): void
    {
        $lockKey = $this->lockKey($email);

        if ($this->limiter->tooManyAttempts($lockKey, 1)) {
            Log::warning('Connexion refusée : compte bloqué après trop d\'échecs.', ['email' => $email, 'ip' => $ip]);

            throw new AccountLockedException($this->limiter->availableIn($lockKey));
        }
    }

    public function recordFailure(string $email, string $ip): void
    {
        $failures = $this->limiter->hit($this->failuresKey($email), $this->lockoutSeconds());
        Log::warning('Échec de connexion.', ['email' => $email, 'ip' => $ip, 'failures' => $failures]);

        if ($failures >= config()->integer('miamzy.login.max_failures')) {
            $this->limiter->clear($this->failuresKey($email));
            $this->limiter->hit($this->lockKey($email), $this->lockoutSeconds());
        }
    }

    public function clear(string $email): void
    {
        $this->limiter->clear($this->failuresKey($email));
    }

    private function failuresKey(string $email): string
    {
        return 'login-failures:'.$this->account($email);
    }

    private function lockKey(string $email): string
    {
        return 'login-lock:'.$this->account($email);
    }

    private function account(string $email): string
    {
        return hash('sha256', mb_strtolower($email));
    }

    private function lockoutSeconds(): int
    {
        return config()->integer('miamzy.login.lockout_seconds');
    }
}
