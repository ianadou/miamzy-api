<?php

namespace App\Http\Requests;

use App\Models\Restaurant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

final class CreatePartnerTokenRequest extends FormRequest
{
    private const int MAX_NAME_LENGTH = 100;

    /**
     * @return array<string, list<string|Exists>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::MAX_NAME_LENGTH],
            'restaurantId' => ['required', 'integer', Rule::exists(Restaurant::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du partenaire est obligatoire.',
            'name.string' => 'Le nom du partenaire doit être une chaîne de caractères.',
            'name.max' => 'Le nom du partenaire ne peut pas dépasser :max caractères.',
            'restaurantId.required' => 'Le restaurant est obligatoire.',
            'restaurantId.integer' => 'Le restaurant doit être un identifiant entier.',
            'restaurantId.exists' => "Ce restaurant n'existe pas.",
        ];
    }
}
