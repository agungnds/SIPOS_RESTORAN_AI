<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperUser();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'auto_print' => $this->boolean('auto_print'),
        ]);
    }

    public function rules(): array
    {
        return [
            'restaurant_name' => ['required', 'string', 'max:100'],
            'auto_print' => ['required', 'boolean'],
            'receipt_header' => ['nullable', 'string', 'max:500'],
            'receipt_footer' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'restaurant_name.required' => 'Nama restoran wajib diisi.',
        ];
    }
}
