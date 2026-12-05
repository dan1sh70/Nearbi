<?php

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;

class MapMarkersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxRadius = config('nearbi.discovery.max_radius_km', 25);

        return [
            'product_id' => ['required_without:q', 'integer', 'exists:products,id'],
            'q' => ['required_without:product_id', 'string', 'min:1', 'max:200'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['sometimes', 'numeric', 'min:0.1', "max:{$maxRadius}"],
            'in_stock' => ['sometimes', 'boolean'],
            'open_now' => ['sometimes', 'boolean'],
        ];
    }
}
