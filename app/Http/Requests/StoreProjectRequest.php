<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
            'comment' => ['nullable', 'string'],
            'last_file_number' => ['required', 'integer'],
            'measurement_interval' => ['nullable', 'string', 'max:255'],
            'movement_magnitude' => ['nullable', 'string', 'max:255'],
            'client' => ['required', 'string', 'max:255'],
            'clerk' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:255'],
            'municipality' => ['required', 'string', 'max:255'],
        ];
    }
}
