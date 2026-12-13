<?php

namespace App\Queries;

use App\Models\Order;
use App\Models\User;

final class ShowOrder
{
    public function handle(int $orderId, User $viewer): Order
    {
        return Order::query()->visibleTo($viewer)->with('items')->findOrFail($orderId);
    }
}
