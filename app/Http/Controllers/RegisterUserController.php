<?php

namespace App\Http\Controllers;

use App\Actions\RegisterUser;
use App\Http\Attributes\PublicEndpoint;
use App\Http\Requests\RegisterUserRequest;
use App\Http\Resources\UserProfileResource;
use Illuminate\Http\JsonResponse;

#[PublicEndpoint]
final class RegisterUserController
{
    public function __invoke(RegisterUserRequest $request, RegisterUser $registerUser): JsonResponse
    {
        $user = $registerUser->handle($request->string('name')->toString(), $request->string('email')->toString(), $request->string('password')->toString());

        return (new UserProfileResource($user))
            ->response()
            ->header('Location', route('users.show', ['userId' => $user->id]));
    }
}
