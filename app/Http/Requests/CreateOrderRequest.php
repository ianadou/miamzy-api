<?php

namespace App\Http\Requests;

use App\Models\Dish;
use App\Models\Restaurant;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

final class CreateOrderRequest extends FormRequest
{
    private const int MAX_LINES = 20;

    private const int MAX_QUANTITY = 50;

    /**
     * @return array<string, list<string|Exists>>
     */
    public function rules(): array
    {
        return [
            'userId' => ['required', 'integer', Rule::exists(User::class, 'id')],
            'restaurantId' => ['required', 'integer', Rule::exists(Restaurant::class, 'id')],
            'items' => ['required', 'array', 'max:'.self::MAX_LINES],
            'items.*.dishId' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:'.self::MAX_QUANTITY],
        ];
    }

    /**
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['restaurantId', 'items', 'items.*'])) {
                return;
            }

            $orderedItems = $this->orderedItems();
            $menu = Dish::query()
                ->where('restaurant_id', $this->integer('restaurantId'))
                ->whereIn('id', array_column($orderedItems, 'dishId'))
                ->pluck('id');

            foreach ($orderedItems as $index => $orderedItem) {
                if (! $menu->contains($orderedItem['dishId'])) {
                    $validator->errors()->add("items.{$index}.dishId", "Ce plat n'est pas à la carte de ce restaurant.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'userId.required' => "L'utilisateur est obligatoire.",
            'userId.integer' => "L'utilisateur doit être un identifiant entier.",
            'userId.exists' => "Cet utilisateur n'existe pas.",
            'restaurantId.required' => 'Le restaurant est obligatoire.',
            'restaurantId.integer' => 'Le restaurant doit être un identifiant entier.',
            'restaurantId.exists' => "Ce restaurant n'existe pas.",
            'items.required' => 'Le panier doit contenir au moins un plat.',
            'items.array' => 'Le panier doit être une liste de lignes.',
            'items.max' => 'Le panier ne peut pas contenir plus de :max lignes.',
            'items.*.dishId.required' => 'Chaque ligne doit indiquer un plat.',
            'items.*.dishId.integer' => 'Le plat doit être un identifiant entier.',
            'items.*.quantity.required' => 'Chaque ligne doit indiquer une quantité.',
            'items.*.quantity.integer' => 'La quantité doit être un entier.',
            'items.*.quantity.min' => 'La quantité doit valoir au moins :min.',
            'items.*.quantity.max' => 'La quantité ne peut pas dépasser :max.',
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
