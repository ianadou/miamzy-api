<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Resources\UserProfileResource;
use App\Models\User;
use App\Queries\ShowUserProfile;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Client, Role::Courier, Role::Admin)]
final class ShowUserProfileController
{
    public function __invoke(#[CurrentUser] User $user, int $userId, ShowUserProfile $showUserProfile): UserProfileResource
    {
        return new UserProfileResource($showUserProfile->handle($userId, $user));
    }
}
