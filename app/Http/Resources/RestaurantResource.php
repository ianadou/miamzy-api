<?php

namespace App\Http\Resources;

use App\Models\Restaurant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class RestaurantResource extends JsonResource
{
    public function __construct(private readonly Restaurant $restaurant)
    {
        parent::__construct($restaurant);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->restaurant->id,
            'name' => $this->restaurant->name,
        ];
    }
}
