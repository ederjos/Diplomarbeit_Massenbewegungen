<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SyncMeasurementsRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'measurement_datetime' => ['required', 'date_format:Y-m-d\TH:i'],
            'values' => ['sometimes', 'array'],
            'deleted_value_ids' => ['sometimes', 'array'],
            'deleted_value_ids.*' => ['integer'],
            'values.*.id' => ['nullable', 'integer'],
            'values.*.point_id' => ['nullable', 'integer'],
            'values.*.point_name' => ['nullable', 'string', 'max:255'],
            'values.*.x' => ['required', 'numeric'],
            'values.*.y' => ['required', 'numeric'],
            'values.*.z' => ['required', 'numeric'],
        ];
    }
}
