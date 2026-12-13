<?php

namespace App\Http\Controllers;

use App\Actions\PayOrder;
use App\Http\Requests\PayOrderRequest;
use App\Http\Resources\PaymentResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

final class PayOrderController
{
    public function __invoke(#[CurrentUser] User $user, int $orderId, PayOrderRequest $request, PayOrder $payOrder): PaymentResource
    {
        return new PaymentResource($payOrder->handle($orderId, $user, $request->paymentMethod()));
    }
}
