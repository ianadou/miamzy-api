<?php

namespace App\Auth;

use App\Models\User;

final class UserTokens
{
    public const int MAX_TTL_SECONDS = 900;

    public function __construct(private readonly JsonWebTokens $jsonWebTokens) {}

    public function issue(User $user): IssuedToken
    {
        $ttlSeconds = min(config()->integer('miamzy.jwt.ttl_seconds'), self::MAX_TTL_SECONDS);

        return new IssuedToken($this->jsonWebTokens->sign(['sub' => (string) $user->id, 'role' => $user->role->value], $ttlSeconds), $ttlSeconds);
    }

    public function user(string $token): ?User
    {
        $userId = $this->jsonWebTokens->verify($token)['sub'] ?? null;

        if (! is_string($userId) || ! ctype_digit($userId)) {
            return null;
        }

        return User::query()->find((int) $userId);
    }
}
