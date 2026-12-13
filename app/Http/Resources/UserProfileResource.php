<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

final class UserProfileResource extends JsonResource
{
    public function __construct(private readonly User $user)
    {
        parent::__construct($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->user->id,
            'displayName' => $this->displayName(),
            'role' => $this->user->role,
            'memberSince' => $this->user->created_at?->toIso8601ZuluString(),
        ];
    }

    private function displayName(): string
    {
        $lastNameInitial = mb_substr(Str::afterLast($this->user->name, ' '), 0, 1);

        return Str::before($this->user->name, ' ').' '.$lastNameInitial.'.';
    }
}
