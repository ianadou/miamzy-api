<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderPageResource;
use App\Queries\ListOrders;

#[AllowRoles(Role::Admin)]
final class ListAllOrdersController
{
    public function __invoke(ListOrdersRequest $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->all($request->perPage(), $request->cursor()));
    }
}
