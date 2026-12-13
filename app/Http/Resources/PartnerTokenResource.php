<?php

namespace App\Http\Resources;

use App\Auth\IssuedPartnerToken;
use App\Models\PartnerToken;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PartnerTokenResource extends JsonResource
{
    public function __construct(private readonly IssuedPartnerToken $issued)
    {
        parent::__construct($issued);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->issued->partnerToken->id,
            'name' => $this->issued->partnerToken->name,
            'restaurantId' => $this->issued->partnerToken->restaurant_id,
            'scope' => PartnerToken::SCOPE,
            'token' => $this->issued->token,
            'createdAt' => $this->issued->partnerToken->created_at?->toIso8601ZuluString(),
        ];
    }
}
