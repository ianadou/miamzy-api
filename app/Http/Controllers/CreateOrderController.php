<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Enums\Role;
use App\Http\Attributes\AllowRoles;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

#[AllowRoles(Role::Client)]
final class CreateOrderController
{
    public function __invoke(#[CurrentUser] User $user, CreateOrderRequest $request, CreateOrder $createOrder): JsonResponse
    {
        $order = $createOrder->handle($user->id, $request->integer('restaurantId'), $request->orderedItems(), $request->promoCode());

        return (new OrderResource($order))
            ->response()
            ->header('Location', route('orders.show', ['orderId' => $order->id]));
    }
}
