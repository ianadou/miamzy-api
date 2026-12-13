<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class SearchRestaurantsRequest extends FormRequest
{
    private const int MAX_TERM_LENGTH = 100;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:'.self::MAX_TERM_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.string' => 'La recherche doit être une chaîne de caractères.',
            'q.max' => 'La recherche ne peut pas dépasser :max caractères.',
        ];
    }

    public function term(): ?string
    {
        return $this->filled('q') ? $this->string('q')->toString() : null;
    }
}
