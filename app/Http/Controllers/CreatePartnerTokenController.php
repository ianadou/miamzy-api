<?php

namespace App\Http\Controllers;

use App\Auth\PartnerTokens;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\CreatePartnerTokenRequest;
use App\Http\Resources\PartnerTokenResource;
use Illuminate\Http\JsonResponse;

#[AllowRoles(Role::Admin)]
final class CreatePartnerTokenController
{
    public function __invoke(CreatePartnerTokenRequest $request, PartnerTokens $partnerTokens): JsonResponse
    {
        $issued = $partnerTokens->issue($request->string('name')->toString(), $request->integer('restaurantId'));

        return (new PartnerTokenResource($issued))->response()->setStatusCode(201)->header('Cache-Control', 'no-store');
    }
}
