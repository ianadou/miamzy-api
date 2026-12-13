<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\OrderNotDeliverableException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeliverOrder
{
    public function handle(int $orderId, User $courier): Order
    {
        return DB::transaction(function () use ($orderId, $courier) {
            $order = Order::query()->visibleTo($courier)->lockForUpdate()->findOrFail($orderId);

            if ($order->status !== OrderStatus::Paid) {
                throw new OrderNotDeliverableException;
            }

            $order->update(['status' => OrderStatus::Delivered]);

            return $order->load('items');
        });
    }
}
