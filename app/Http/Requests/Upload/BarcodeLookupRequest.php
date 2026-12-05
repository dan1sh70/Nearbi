<?php

namespace App\Http\Requests\Upload;

use App\Services\OpenFoodFactsService;
use Illuminate\Foundation\Http\FormRequest;

class BarcodeLookupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barcode' => [
                'required',
                'string',
                'max:100',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $cleaned = preg_replace('/\s+/', '', (string) $value) ?? '';
                    if (! preg_match('/^\d+$/', $cleaned) || ! in_array(strlen($cleaned), [8, 12, 13, 14], true)) {
                        $fail('The barcode must be 8, 12, 13, or 14 digits.');

                        return;
                    }
                    if (! OpenFoodFactsService::hasValidGs1CheckDigit($cleaned)) {
                        $fail('The barcode has an invalid GS1 check digit.');
                    }
                },
            ],
        ];
    }
}
