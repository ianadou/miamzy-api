<?php

namespace App\Http\Resources;

use App\Couriers\CourierPosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class CourierPositionResource extends JsonResource
{
    public function __construct(private readonly CourierPosition $position)
    {
        parent::__construct($position);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'courierId' => $this->position->courierId,
            'latitude' => $this->position->latitude,
            'longitude' => $this->position->longitude,
            'updatedAt' => $this->position->updatedAt->toIso8601ZuluString(),
        ];
    }
}
