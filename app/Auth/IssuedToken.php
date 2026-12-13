<?php

namespace App\Auth;

final readonly class IssuedToken
{
    public function __construct(public string $token, public int $expiresIn) {}
}
