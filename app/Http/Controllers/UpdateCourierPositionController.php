<?php

namespace App\Http\Controllers;

use App\Actions\UpdateCourierPosition;
use App\Http\Requests\UpdateCourierPositionRequest;
use App\Http\Resources\CourierPositionResource;

final class UpdateCourierPositionController
{
    public function __invoke(int $courierId, UpdateCourierPositionRequest $request, UpdateCourierPosition $updateCourierPosition): CourierPositionResource
    {
        return new CourierPositionResource($updateCourierPosition->handle($courierId, $request->float('latitude'), $request->float('longitude')));
    }
}
