<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\ListOrdersRequest;
use App\Http\Resources\OrderPageResource;
use App\Models\User;
use App\Queries\ListOrders;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Client)]
final class ListOrdersController
{
    public function __invoke(#[CurrentUser] User $user, ListOrdersRequest $request, ListOrders $listOrders): OrderPageResource
    {
        return new OrderPageResource($listOrders->mine($user, $request->perPage(), $request->cursor()));
    }
}
