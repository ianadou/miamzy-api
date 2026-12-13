<?php

namespace App\Queries;

use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Pagination\Cursor;

final class ListOrders
{
    public const string SORT_KEY = 'id';

    /**
     * @return CursorPaginator<int, Order>
     */
    public function handle(User $owner, int $perPage, ?Cursor $cursor): CursorPaginator
    {
        return Order::query()->ownedBy($owner)->orderByDesc(self::SORT_KEY)->cursorPaginate($perPage, cursor: $cursor)->withQueryString();
    }
}
