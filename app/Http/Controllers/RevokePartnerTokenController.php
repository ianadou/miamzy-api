<?php

namespace App\Http\Controllers;

use App\Auth\PartnerTokens;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use Illuminate\Http\Response;

#[AllowRoles(Role::Admin)]
final class RevokePartnerTokenController
{
    public function __invoke(int $partnerTokenId, PartnerTokens $partnerTokens): Response
    {
        $partnerTokens->revoke($partnerTokenId);

        return response()->noContent();
    }
}
