<?php

namespace App\Http\Requests\Shopkeeper;

use Illuminate\Foundation\Http\FormRequest;

class UploadCsvRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx,xls', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.required' => __('messages.validation.upload_file_required'),
            'file.file' => __('messages.validation.upload_file_valid'),
            'file.mimes' => __('messages.validation.upload_file_valid'),
            'file.max' => __('messages.validation.upload_file_valid'),
        ];
    }
}
