<?php

namespace App\Actions;

use App\Couriers\CourierPosition;
use App\Couriers\CourierPositions;
use App\Models\Courier;

final class UpdateCourierPosition
{
    public function __construct(private readonly CourierPositions $positions) {}

    public function handle(int $courierId, float $latitude, float $longitude): CourierPosition
    {
        Courier::query()->findOrFail($courierId, ['id']);
        $position = new CourierPosition($courierId, $latitude, $longitude, now()->toImmutable());
        $this->positions->save($position);

        return $position;
    }
}
