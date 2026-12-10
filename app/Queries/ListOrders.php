<?php

namespace App\Queries;

use App\Models\Order;
use Illuminate\Contracts\Pagination\CursorPaginator;

final class ListOrders
{
    public const int DEFAULT_PER_PAGE = 20;

    /**
     * @return CursorPaginator<int, Order>
     */
    public function handle(int $perPage): CursorPaginator
    {
        return Order::query()->orderByDesc('id')->cursorPaginate($perPage)->withQueryString();
    }
}
