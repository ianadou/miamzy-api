<?php

namespace App\Queries;

use App\Models\Order;
use Illuminate\Contracts\Pagination\CursorPaginator;

final class ListOrders
{
    /**
     * @return CursorPaginator<int, Order>
     */
    public function handle(int $perPage): CursorPaginator
    {
        return Order::query()->orderByDesc('id')->cursorPaginate($perPage)->withQueryString();
    }
}
