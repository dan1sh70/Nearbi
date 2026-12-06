<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class BarcodeSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barcode_pricing_mode' => ['required', 'in:immediate,later'],
        ];
    }

    public function messages(): array
    {
        return [
            'barcode_pricing_mode.required' => __('messages.validation.barcode_mode'),
            'barcode_pricing_mode.in' => __('messages.validation.barcode_mode'),
        ];
    }
}
