<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class CreateOrderRequest extends FormRequest
{
    private const int MAX_QUANTITY = 50;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'userId' => ['required', 'integer'],
            'restaurantId' => ['required', 'integer'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.dishId' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Le panier doit contenir au moins un plat.',
        ];
    }

    /**
     * @return list<array{dishId: int, quantity: int}>
     */
    public function orderedItems(): array
    {
        return array_map(fn (int|string $index) => [
            'dishId' => $this->integer("items.{$index}.dishId"),
            'quantity' => $this->integer("items.{$index}.quantity"),
        ], array_keys($this->array('items')));
    }
}
