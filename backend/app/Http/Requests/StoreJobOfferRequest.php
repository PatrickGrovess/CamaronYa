<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreJobOfferRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return ['category_id' => ['required', 'exists:categories,id'], 'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'min:25', 'max:5000'], 'province' => ['required', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:120'], 'budget' => ['required', 'numeric', 'min:1', 'max:999999.99'],
            'scheduled_date' => ['required', 'date', 'after_or_equal:today'], 'requirements' => ['nullable', 'string', 'max:3000']];
    }
}
