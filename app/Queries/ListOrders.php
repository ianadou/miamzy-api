<?php

namespace App\Queries;

use App\Exceptions\RestaurantNotCoveredException;
use App\Models\Order;
use App\Models\PartnerToken;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\Cursor;

final class ListOrders
{
    public const string SORT_KEY = 'id';

    /**
     * @return CursorPaginator<int, Order>
     */
    public function mine(User $owner, int $perPage, ?Cursor $cursor): CursorPaginator
    {
        return $this->page(Order::query()->ownedBy($owner), $perPage, $cursor);
    }

    /**
     * @return CursorPaginator<int, Order>
     */
    public function all(int $perPage, ?Cursor $cursor): CursorPaginator
    {
        return $this->page(Order::query(), $perPage, $cursor);
    }

    /**
     * @return CursorPaginator<int, Order>
     */
    public function ofRestaurant(PartnerToken $partner, int $restaurantId, int $perPage, ?Cursor $cursor): CursorPaginator
    {
        if ($partner->restaurant_id !== $restaurantId) {
            throw new RestaurantNotCoveredException;
        }

        return $this->page(Order::query()->where('restaurant_id', $restaurantId), $perPage, $cursor);
    }

    /**
     * @param  Builder<Order>  $orders
     * @return CursorPaginator<int, Order>
     */
    private function page(Builder $orders, int $perPage, ?Cursor $cursor): CursorPaginator
    {
        return $orders->orderByDesc(self::SORT_KEY)->cursorPaginate($perPage, cursor: $cursor)->withQueryString();
    }
}
