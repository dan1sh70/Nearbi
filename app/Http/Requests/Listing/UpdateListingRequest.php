<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['sometimes', 'numeric', 'min:0.01'],
            'discount_type' => ['sometimes', 'string', Rule::in(['none', 'percent', 'flat'])],
            'discount_value' => ['sometimes', 'numeric', 'min:0'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'stock_status' => ['sometimes', 'string', Rule::in(['in_stock', 'out_of_stock', 'limited'])],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
