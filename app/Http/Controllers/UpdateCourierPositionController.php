<?php

namespace App\Http\Controllers;

use App\Actions\UpdateCourierPosition;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\UpdateCourierPositionRequest;
use App\Http\Resources\CourierPositionResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Courier)]
final class UpdateCourierPositionController
{
    public function __invoke(#[CurrentUser] User $user, int $courierId, UpdateCourierPositionRequest $request, UpdateCourierPosition $updateCourierPosition): CourierPositionResource
    {
        return new CourierPositionResource($updateCourierPosition->handle($courierId, $user, $request->float('latitude'), $request->float('longitude')));
    }
}
