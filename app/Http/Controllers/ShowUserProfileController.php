<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserProfileResource;
use App\Models\User;
use App\Queries\ShowUserProfile;
use Illuminate\Container\Attributes\CurrentUser;

final class ShowUserProfileController
{
    public function __invoke(#[CurrentUser] User $user, int $userId, ShowUserProfile $showUserProfile): UserProfileResource
    {
        return new UserProfileResource($showUserProfile->handle($userId, $user));
    }
}
