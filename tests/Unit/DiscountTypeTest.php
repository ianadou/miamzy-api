<?php

namespace Tests\Unit;

use App\Enums\DiscountType;
use PHPUnit\Framework\TestCase;

final class DiscountTypeTest extends TestCase
{
    public function test_rounds_percent_discount_down_when_it_falls_between_two_cents(): void
    {
        $discountCents = DiscountType::Percent->discountCents(subtotalCents: 999, value: 10);

        $this->assertSame(99, $discountCents);
    }

    public function test_caps_fixed_discount_at_subtotal_when_it_exceeds_subtotal(): void
    {
        $discountCents = DiscountType::Fixed->discountCents(subtotalCents: 300, value: 500);

        $this->assertSame(300, $discountCents);
    }
}
