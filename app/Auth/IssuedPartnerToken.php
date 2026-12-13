<?php

namespace App\Auth;

use App\Models\PartnerToken;

final readonly class IssuedPartnerToken
{
    public function __construct(public PartnerToken $partnerToken, public string $token) {}
}
