<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class SaveShopRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:20'],
            'address' => ['required', 'string'],
            'city' => ['required', 'string', 'max:100'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'opening_time' => ['nullable', 'string'],
            'closing_time' => ['nullable', 'string'],
            'supports_ordering' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => __('messages.validation.shop_name_required'),
            'phone.required' => __('messages.validation.shop_phone_required'),
            'address.required' => __('messages.validation.shop_address_required'),
            'city.required' => __('messages.validation.shop_city_required'),
            'latitude.required' => __('messages.validation.shop_coords_valid'),
            'latitude.between' => __('messages.validation.shop_coords_valid'),
            'longitude.required' => __('messages.validation.shop_coords_valid'),
            'longitude.between' => __('messages.validation.shop_coords_valid'),
        ];
    }
}
