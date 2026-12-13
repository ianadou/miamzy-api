<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'key', 'fingerprint', 'response_status', 'response_content_type', 'response_body'])]
final class IdempotencyKey extends Model
{
    use MassPrunable;

    /**
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<=', now()->subHours(config()->integer('miamzy.idempotency_ttl_hours')));
    }
}
