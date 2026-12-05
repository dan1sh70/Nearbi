<?php

namespace App\Http\Requests\Search;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $maxRadius = config('nearbi.discovery.max_radius_km', 25);

        return [
            'q' => ['required', 'string', 'min:1', 'max:200'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'radius' => ['sometimes', 'numeric', 'min:0.1', "max:{$maxRadius}"],
            'in_stock' => ['sometimes', 'boolean'],
            'open_now' => ['sometimes', 'boolean'],
            'sort' => ['sometimes', 'string', Rule::in(['distance', 'price', 'relevance'])],
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'brand_id' => ['sometimes', 'integer', 'exists:brands,id'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
