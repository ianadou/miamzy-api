<?php

namespace App\Http\Controllers;

use App\Http\Resources\OrderPageResource;
use App\Queries\ListOrders;
use Illuminate\Http\Request;

final class ListOrdersController
{
    public function __invoke(Request $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->handle($request->integer('perPage', ListOrders::DEFAULT_PER_PAGE)));
    }
}
