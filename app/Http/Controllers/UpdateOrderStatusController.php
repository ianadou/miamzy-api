<?php

namespace App\Http\Controllers;

use App\Actions\DeliverOrder;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

#[AllowRoles(Role::Courier)]
final class UpdateOrderStatusController
{
    public function __invoke(#[CurrentUser] User $user, int $orderId, UpdateOrderStatusRequest $request, DeliverOrder $deliverOrder): OrderResource
    {
        return new OrderResource($deliverOrder->handle($orderId, $user));
    }
}
