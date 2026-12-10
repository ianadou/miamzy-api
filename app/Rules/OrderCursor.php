<?php

namespace App\Rules;

use App\Queries\ListOrders;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Pagination\Cursor;

final class OrderCursor implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $position = is_string($value) ? Cursor::fromEncoded($value)?->toArray()[ListOrders::SORT_KEY] ?? null : null;

        if (! is_int($position)) {
            $fail('Ce curseur est invalide.');
        }
    }
}
