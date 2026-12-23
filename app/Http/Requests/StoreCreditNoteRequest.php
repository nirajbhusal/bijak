<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCreditNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->business_id !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:255'],
            'quantities' => ['required', 'array', 'max:100'],
            'quantities.*' => ['nullable', 'regex:/^\d{1,8}(\.\d{1,3})?$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'reason.required' => 'Say why the goods are being returned.',
            'quantities.*.regex' => 'Return quantity must be a number with at most 3 decimals.',
        ];
    }
}
