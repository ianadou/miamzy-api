<?php

namespace App\Http\Controllers;

use App\Actions\CreateOrder;
use App\Http\Requests\CreateOrderRequest;
use App\Http\Resources\OrderResource;
use Illuminate\Http\JsonResponse;

final class CreateOrderController
{
    public function __invoke(CreateOrderRequest $request, CreateOrder $createOrder): JsonResponse
    {
        $order = $createOrder->handle($request->integer('userId'), $request->integer('restaurantId'), $request->orderedItems(), $request->promoCode());

        return (new OrderResource($order))
            ->response()
            ->header('Location', route('orders.show', ['orderId' => $order->id]));
    }
}
