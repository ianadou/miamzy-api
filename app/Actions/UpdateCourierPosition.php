<?php

namespace App\Actions;

use App\Couriers\CourierPosition;
use App\Couriers\CourierPositions;
use App\Exceptions\NotOwnCourierException;
use App\Models\Courier;
use App\Models\User;

final class UpdateCourierPosition
{
    public function __construct(private readonly CourierPositions $positions) {}

    public function handle(int $courierId, User $sender, float $latitude, float $longitude): CourierPosition
    {
        $courier = Courier::query()->findOrFail($courierId, ['id', 'user_id']);

        if ($courier->user_id !== $sender->id) {
            throw new NotOwnCourierException;
        }

        $position = new CourierPosition($courierId, $latitude, $longitude, now()->toImmutable());
        $this->positions->save($position);

        return $position;
    }
}
