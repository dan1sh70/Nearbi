<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class SaveListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'discount_type' => ['required', 'in:none,percent,flat'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => __('messages.validation.product_exists'),
            'product_id.exists' => __('messages.validation.product_exists'),
            'price.required' => __('messages.validation.price_gt_zero'),
            'price.numeric' => __('messages.validation.price_numeric'),
            'price.min' => __('messages.validation.price_gt_zero'),
            'stock_quantity.integer' => __('messages.validation.stock_integer'),
            'stock_quantity.min' => __('messages.validation.stock_min'),
        ];
    }
}
