<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class PaymentResource extends JsonResource
{
    public function __construct(private readonly Payment $payment)
    {
        parent::__construct($payment);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->payment->id,
            'orderId' => $this->payment->order_id,
            'amountCents' => $this->payment->amount_cents,
            'currency' => $this->payment->currency,
            'method' => $this->payment->method,
            'status' => $this->payment->status,
            'createdAt' => $this->payment->created_at?->toIso8601ZuluString(),
        ];
    }
}
