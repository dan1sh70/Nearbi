<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class PublishListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'price' => ['required', 'numeric', 'min:0.01'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'price.required' => __('messages.validation.price_gt_zero'),
            'price.numeric' => __('messages.validation.price_numeric'),
            'price.min' => __('messages.validation.price_gt_zero'),
            'stock_quantity.integer' => __('messages.validation.stock_integer'),
            'stock_quantity.min' => __('messages.validation.stock_min'),
        ];
    }
}
