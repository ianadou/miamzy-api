<?php

namespace App\Models;

use App\Enums\DiscountType;
use Database\Factories\PromoCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'discount_type', 'discount_value', 'expires_at'])]
final class PromoCode extends Model
{
    /** @use HasFactory<PromoCodeFactory> */
    use HasFactory;

    protected $casts = [
        'discount_type' => DiscountType::class,
        'expires_at' => 'datetime',
    ];

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function redeemable(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhereFuture('expires_at'));
    }

    public function discountCents(int $subtotalCents): int
    {
        return $this->discount_type->discountCents($subtotalCents, $this->discount_value);
    }
}
