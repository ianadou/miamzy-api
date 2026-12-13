<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

final class RegisterUserRequest extends FormRequest
{
    private const int MAX_NAME_LENGTH = 100;

    private const int MAX_EMAIL_LENGTH = 255;

    private const int MIN_PASSWORD_LENGTH = 12;

    private const int BCRYPT_MAX_BYTES = 72;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower($this->input('email'))]);
        }
    }

    /**
     * @return array<string, list<string|Unique|Closure>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.self::MAX_NAME_LENGTH],
            'email' => ['bail', 'required', 'string', 'email', 'max:'.self::MAX_EMAIL_LENGTH, Rule::unique(User::class, 'email')],
            'password' => ['bail', 'required', 'string', 'min:'.self::MIN_PASSWORD_LENGTH, $this->fitsInBcrypt(...)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Le nom est obligatoire.',
            'name.string' => 'Le nom doit être une chaîne de caractères.',
            'name.max' => 'Le nom ne peut pas dépasser :max caractères.',
            'email.required' => "L'adresse e-mail est obligatoire.",
            'email.string' => "L'adresse e-mail doit être une chaîne de caractères.",
            'email.email' => "L'adresse e-mail n'est pas valide.",
            'email.max' => "L'adresse e-mail ne peut pas dépasser :max caractères.",
            'email.unique' => 'Cette adresse e-mail est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.string' => 'Le mot de passe doit être une chaîne de caractères.',
            'password.min' => 'Le mot de passe doit contenir au moins :min caractères.',
        ];
    }

    private function fitsInBcrypt(string $attribute, string $value, Closure $fail): void
    {
        if (strlen($value) > self::BCRYPT_MAX_BYTES) {
            $fail('Le mot de passe ne peut pas dépasser '.self::BCRYPT_MAX_BYTES.' octets.');
        }
    }
}
