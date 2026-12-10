<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Dish;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class CreateOrder
{
    /**
     * @param  list<array{dishId: int, quantity: int}>  $orderedItems
     */
    public function handle(int $userId, int $restaurantId, array $orderedItems): Order
    {
        $menu = Dish::query()->where('restaurant_id', $restaurantId)->findOrFail(array_column($orderedItems, 'dishId'))->keyBy('id');
        $lines = collect($orderedItems)->map(fn (array $orderedItem) => [
            'dish_id' => $orderedItem['dishId'],
            'name' => $menu[$orderedItem['dishId']]->name,
            'unit_price_cents' => $menu[$orderedItem['dishId']]->price_cents,
            'quantity' => $orderedItem['quantity'],
        ]);

        return DB::transaction(function () use ($userId, $restaurantId, $lines) {
            $order = Order::query()->create([
                'user_id' => $userId,
                'restaurant_id' => $restaurantId,
                'status' => OrderStatus::Pending,
                'total_cents' => $lines->sum(fn (array $line) => $line['unit_price_cents'] * $line['quantity']),
                'currency' => config()->string('miamzy.currency'),
            ]);
            $order->items()->createMany($lines->all());

            return $order->load('items');
        });
    }
}
