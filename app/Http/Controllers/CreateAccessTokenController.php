<?php

namespace App\Http\Controllers;

use App\Actions\LogIn;
use App\Http\Attributes\PublicEndpoint;
use App\Http\Requests\LogInRequest;
use Illuminate\Http\JsonResponse;

#[PublicEndpoint]
final class CreateAccessTokenController
{
    public function __invoke(LogInRequest $request, LogIn $logIn): JsonResponse
    {
        $issuedToken = $logIn->handle($request->string('email')->toString(), $request->string('password')->toString(), (string) $request->ip());

        return new JsonResponse([
            'accessToken' => $issuedToken->token,
            'tokenType' => 'Bearer',
            'expiresIn' => $issuedToken->expiresIn,
        ]);
    }
}
