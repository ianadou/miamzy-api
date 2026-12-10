<?php

namespace App\Enums;

enum DiscountType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';

    public function discountCents(int $subtotalCents, int $value): int
    {
        $discountCents = match ($this) {
            self::Percent => intdiv($subtotalCents * $value, 100),
            self::Fixed => $value,
        };

        return min($discountCents, $subtotalCents);
    }
}
