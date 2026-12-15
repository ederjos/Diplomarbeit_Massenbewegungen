<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePointRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('points', 'name')
                    ->where(fn ($query) => $query->where('project_id', $this->route('project')->id))
                    ->ignore($this->route('point')->id),
            ],
            'projection_id' => ['present', 'nullable', 'integer', 'exists:projections,id'],
            'is_visible' => ['required', 'boolean'],
        ];
    }
}
