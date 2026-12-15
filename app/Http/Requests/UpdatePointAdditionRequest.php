<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePointAdditionRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'addition_id' => ['nullable', 'integer', 'exists:additions,id'],
            'dx' => ['required', 'numeric'],
            'dy' => ['required', 'numeric'],
            'dz' => ['required', 'numeric'],
            'apply_to_later' => ['sometimes', 'boolean'],
        ];
    }
}
