<?php

namespace App\Auth;

use App\Models\PartnerToken;

final class PartnerTokens
{
    private const string PREFIX = 'mzp_';

    private const int RANDOM_BYTES = 32;

    public function issue(string $name, int $restaurantId): IssuedPartnerToken
    {
        $token = self::PREFIX.bin2hex(random_bytes(self::RANDOM_BYTES));
        $partnerToken = PartnerToken::query()->create([
            'name' => $name,
            'restaurant_id' => $restaurantId,
            'token_hash' => $this->hash($token),
        ]);

        return new IssuedPartnerToken($partnerToken, $token);
    }

    public function find(string $token): ?PartnerToken
    {
        if (! str_starts_with($token, self::PREFIX)) {
            return null;
        }

        return PartnerToken::query()->where('token_hash', $this->hash($token))->whereNull('revoked_at')->first();
    }

    public function revoke(int $partnerTokenId): void
    {
        $partnerToken = PartnerToken::query()->findOrFail($partnerTokenId);
        $partnerToken->revoked_at ??= now();
        $partnerToken->save();
    }

    private function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
