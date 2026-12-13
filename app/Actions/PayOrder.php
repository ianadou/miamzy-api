<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\OrderAlreadyPaidException;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class PayOrder
{
    public function handle(int $orderId, User $payer, PaymentMethod $method): Payment
    {
        return DB::transaction(function () use ($orderId, $payer, $method) {
            $order = Order::query()->ownedBy($payer)->lockForUpdate()->findOrFail($orderId);

            if ($order->status === OrderStatus::Paid) {
                throw new OrderAlreadyPaidException;
            }

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'amount_cents' => $order->total_cents,
                'currency' => $order->currency,
                'method' => $method,
                'status' => PaymentStatus::Succeeded,
            ]);
            $order->update(['status' => OrderStatus::Paid]);

            return $payment;
        });
    }
}
