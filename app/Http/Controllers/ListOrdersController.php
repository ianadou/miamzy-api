<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderPageResource;
use App\Models\User;
use App\Queries\ListOrders;
use Illuminate\Container\Attributes\CurrentUser;

final class ListOrdersController
{
    public function __invoke(#[CurrentUser] User $user, ListOrdersRequest $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->handle($user, $request->perPage(), $request->cursor()));
    }
}
