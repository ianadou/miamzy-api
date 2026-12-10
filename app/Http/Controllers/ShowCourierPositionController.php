<?php

namespace App\Http\Controllers;

use App\Http\Resources\CourierPositionResource;
use App\Queries\ShowCourierPosition;

final class ShowCourierPositionController
{
    public function __invoke(int $courierId, ShowCourierPosition $showCourierPosition): CourierPositionResource
    {
        return new CourierPositionResource($showCourierPosition->handle($courierId));
    }
}
