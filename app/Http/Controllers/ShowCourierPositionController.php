<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Resources\CourierPositionResource;
use App\Queries\ShowCourierPosition;

#[AllowRoles(Role::Client, Role::Courier, Role::Admin)]
final class ShowCourierPositionController
{
    public function __invoke(int $courierId, ShowCourierPosition $showCourierPosition): CourierPositionResource
    {
        return new CourierPositionResource($showCourierPosition->handle($courierId));
    }
}
