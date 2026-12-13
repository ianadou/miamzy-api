<?php

namespace App\Auth;

use DomainException;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

final class JsonWebTokens
{
    private const string ALGORITHM = 'HS256';

    private const int MIN_SECRET_LENGTH = 32;

    private const string ISSUER = 'miamzy-auth';

    private const string AUDIENCE = 'miamzy-api';

    /**
     * @param  array<string, mixed>  $claims
     */
    public function sign(array $claims, int $ttlSeconds): string
    {
        $issuedAt = now()->getTimestamp();

        return JWT::encode([
            'iss' => self::ISSUER,
            'aud' => self::AUDIENCE,
            'iat' => $issuedAt,
            ...$claims,
            'exp' => $issuedAt + $ttlSeconds,
        ], $this->secret(), self::ALGORITHM);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function verify(string $token): ?array
    {
        JWT::$timestamp = now()->getTimestamp();

        try {
            $claims = (array) JWT::decode($token, new Key($this->secret(), self::ALGORITHM));
        } catch (UnexpectedValueException|DomainException|InvalidArgumentException) {
            return null;
        } finally {
            JWT::$timestamp = null;
        }

        $isOurs = ($claims['iss'] ?? null) === self::ISSUER && ($claims['aud'] ?? null) === self::AUDIENCE && isset($claims['exp']);

        return $isOurs ? $claims : null;
    }

    private function secret(): string
    {
        $secret = config()->string('miamzy.jwt.secret', '');

        if (strlen($secret) < self::MIN_SECRET_LENGTH) {
            throw new RuntimeException('JWT_SECRET doit contenir au moins '.self::MIN_SECRET_LENGTH.' caractères.');
        }

        return $secret;
    }
}
