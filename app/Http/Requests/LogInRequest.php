<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LogInRequest extends FormRequest
{
    private const int MAX_LENGTH = 255;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'max:'.self::MAX_LENGTH],
            'password' => ['required', 'string', 'max:'.self::MAX_LENGTH],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.string' => "L'adresse e-mail doit être une chaîne de caractères.",
            'email.max' => "L'adresse e-mail ne peut pas dépasser :max caractères.",
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.string' => 'Le mot de passe doit être une chaîne de caractères.',
            'password.max' => 'Le mot de passe ne peut pas dépasser :max caractères.',
        ];
    }
}
