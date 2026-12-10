<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderResource;
use App\Queries\ShowOrder;

final class ShowOrderController
{
    public function __invoke(int $orderId, ShowOrder $showOrder): OrderResource
    {
        return new OrderResource($showOrder->handle($orderId));
    }
}
