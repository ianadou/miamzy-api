<?php

namespace App\Http\Controllers;

use App\Http\Attributes\AllowPartners;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderPageResource;
use App\Models\PartnerToken;
use App\Queries\ListOrders;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowPartners]
final class ListRestaurantOrdersController
{
    public function __invoke(#[CurrentUser] PartnerToken $partner, int $restaurantId, ListOrdersRequest $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->ofRestaurant($partner, $restaurantId, $request->perPage(), $request->cursor()));
    }
}
