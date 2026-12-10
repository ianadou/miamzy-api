<?php

namespace App\Http\Resources;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class OrderResource extends JsonResource
{
    public function __construct(private readonly Order $order)
    {
        parent::__construct($order);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->order->id,
            'userId' => $this->order->user_id,
            'restaurantId' => $this->order->restaurant_id,
            'status' => $this->order->status,
            'subtotalCents' => $this->order->total_cents + $this->order->discount_cents,
            'discountCents' => $this->order->discount_cents,
            'totalCents' => $this->order->total_cents,
            'promoCode' => $this->order->promo_code,
            'currency' => $this->order->currency,
            'createdAt' => $this->order->created_at?->toIso8601ZuluString(),
            'items' => $this->whenLoaded('items', fn () => $this->order->items->map(fn (OrderItem $item) => [
                'dishId' => $item->dish_id,
                'name' => $item->name,
                'quantity' => $item->quantity,
                'unitPriceCents' => $item->unit_price_cents,
                'lineTotalCents' => $item->unit_price_cents * $item->quantity,
            ])),
        ];
    }
}
