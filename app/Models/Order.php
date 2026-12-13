<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\Role;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'restaurant_id', 'status', 'discount_cents', 'promo_code', 'total_cents', 'currency'])]
final class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $casts = [
        'status' => OrderStatus::class,
    ];

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ownedBy(Builder $query, User $owner): void
    {
        $query->where('user_id', $owner->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visibleTo(Builder $query, User $viewer): void
    {
        match ($viewer->role) {
            Role::Admin => $query,
            Role::Courier => $query->whereIn('status', [OrderStatus::Paid, OrderStatus::Delivered]),
            Role::Client => $query->where('user_id', $viewer->id),
        };
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
