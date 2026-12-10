<?php

namespace App\Http\Controllers;

use App\Actions\PayOrder;
use App\Http\Requests\PayOrderRequest;
use App\Http\Resources\PaymentResource;

final class PayOrderController
{
    public function __invoke(int $orderId, PayOrderRequest $request, PayOrder $payOrder): PaymentResource
    {
        return new PaymentResource($payOrder->handle($orderId, $request->paymentMethod()));
    }
}
