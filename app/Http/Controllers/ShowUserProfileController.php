<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserProfileResource;
use App\Queries\ShowUserProfile;

final class ShowUserProfileController
{
    public function __invoke(int $userId, ShowUserProfile $showUserProfile): UserProfileResource
    {
        return new UserProfileResource($showUserProfile->handle($userId));
    }
}
