<?php

namespace App\Rules;

use App\Models\PromoCode;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class RedeemablePromoCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! PromoCode::query()->redeemable()->where('code', $value)->exists()) {
            $fail("Ce code promo n'existe pas ou a expiré.");
        }
    }
}
