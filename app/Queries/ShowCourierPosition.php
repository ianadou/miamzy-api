<?php

namespace App\Queries;

use App\Couriers\CourierPosition;
use App\Couriers\CourierPositions;
use App\Http\Problems\ProblemException;
use App\Http\Problems\ProblemType;
use App\Models\Courier;

final class ShowCourierPosition
{
    public function __construct(private readonly CourierPositions $positions) {}

    public function handle(int $courierId): CourierPosition
    {
        $position = $this->positions->find($courierId);

        if ($position !== null) {
            return $position;
        }

        Courier::query()->findOrFail($courierId, ['id']);

        throw new ProblemException(ProblemType::NotFound, "Ce livreur n'a pas envoyé de position récente.");
    }
}
