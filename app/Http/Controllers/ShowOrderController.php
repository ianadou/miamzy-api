<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Resources\OrderResource;
use App\Models\User;
use App\Queries\ShowOrder;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Client, Role::Courier, Role::Admin)]
final class ShowOrderController
{
    public function __invoke(#[CurrentUser] User $user, int $orderId, ShowOrder $showOrder): OrderResource
    {
        return new OrderResource($showOrder->handle($orderId, $user));
    }
}
