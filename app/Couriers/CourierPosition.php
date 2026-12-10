<?php

namespace App\Couriers;

use Carbon\CarbonImmutable;

final readonly class CourierPosition
{
    public function __construct(
        public int $courierId,
        public float $latitude,
        public float $longitude,
        public CarbonImmutable $updatedAt,
    ) {}
}
