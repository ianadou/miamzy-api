<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class ListOrdersRequest extends FormRequest
{
    private const int DEFAULT_PER_PAGE = 20;

    private const int MAX_PER_PAGE = 100;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'perPage' => ['bail', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'perPage.integer' => 'Le nombre de commandes par page doit être un entier.',
            'perPage.min' => 'Le nombre de commandes par page doit valoir au moins :min.',
        ];
    }

    public function perPage(): int
    {
        return min($this->integer('perPage', self::DEFAULT_PER_PAGE), self::MAX_PER_PAGE);
    }
}
