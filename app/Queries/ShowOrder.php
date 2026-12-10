<?php

namespace App\Queries;

use App\Models\Order;

final class ShowOrder
{
    public function handle(int $orderId): Order
    {
        return Order::query()->with('items')->findOrFail($orderId);
    }
}
