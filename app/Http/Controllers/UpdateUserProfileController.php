<?php

namespace App\Http\Controllers;

use App\Actions\UpdateUserProfile;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\UpdateUserProfileRequest;
use App\Http\Resources\UserProfileResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Client, Role::Courier, Role::Admin)]
final class UpdateUserProfileController
{
    public function __invoke(#[CurrentUser] User $user, int $userId, UpdateUserProfileRequest $request, UpdateUserProfile $updateUserProfile): UserProfileResource
    {
        return new UserProfileResource($updateUserProfile->handle($userId, $user, $request->string('name')->toString()));
    }
}
