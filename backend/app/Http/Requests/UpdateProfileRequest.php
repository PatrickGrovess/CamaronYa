<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['category_id' => ['nullable', 'exists:categories,id'], 'biography' => ['nullable', 'string', 'max:3000'],
            'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'], 'province' => ['nullable', 'string', 'max:80'],
            'location' => ['nullable', 'string', 'max:120'], 'hourly_rate' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
            'availability' => ['sometimes', 'boolean'], 'name' => ['sometimes', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30']];
    }
}
