<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'destination_type' => ['required', 'in:storefront,whatsapp,instagram,facebook,call,custom'],
            'destination_value' => ['nullable', 'string', 'max:255'],
            'whatsapp_message' => ['nullable', 'string', 'max:255'],
            'target_url' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', 'in:left,right'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'target_location' => ['nullable', 'string', 'max:120'],
            'target_age_group' => ['nullable', 'string', 'max:40'],
            'target_religion' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => __('messages.validation.ad_title_required'),
            'image.image' => __('messages.validation.image_valid'),
            'image.mimes' => __('messages.validation.image_valid'),
            'image.max' => __('messages.validation.image_valid'),
            'end_date.after_or_equal' => __('messages.validation.ad_end_date'),
        ];
    }
}
