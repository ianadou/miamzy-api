<?php

namespace App\Couriers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

final class CourierPositions
{
    public function save(CourierPosition $position): void
    {
        Cache::put($this->key($position->courierId), [
            'latitude' => $position->latitude,
            'longitude' => $position->longitude,
            'updated_at' => $position->updatedAt->toIso8601ZuluString(),
        ], config()->integer('miamzy.courier_position_ttl_seconds'));
    }

    public function find(int $courierId): ?CourierPosition
    {
        /** @var array{latitude: float, longitude: float, updated_at: string}|null $stored */
        $stored = Cache::get($this->key($courierId));

        if ($stored === null) {
            return null;
        }

        return new CourierPosition($courierId, $stored['latitude'], $stored['longitude'], CarbonImmutable::parse($stored['updated_at']));
    }

    private function key(int $courierId): string
    {
        return "courier-positions.{$courierId}";
    }
}
