<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderPageResource;
use App\Queries\ListOrders;

final class ListOrdersController
{
    public function __invoke(ListOrdersRequest $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->handle($request->perPage(), $request->cursor()));
    }
}
