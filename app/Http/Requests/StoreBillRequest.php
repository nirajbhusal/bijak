<?php

namespace App\Http\Requests;

use App\Enums\TaxCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBillRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->business_id !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'buyer_name' => ['nullable', 'string', 'max:255'],
            'buyer_pan' => ['nullable', 'digits:9'],
            'buyer_address' => ['nullable', 'string', 'max:255'],
            'abbreviated' => ['nullable', 'boolean'],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payer_id' => ['nullable', 'string', 'max:100'],
            'payment_mode' => ['required', Rule::in(['cash', 'card', 'wallet', 'bank', 'credit'])],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'regex:/^\d{1,8}(\.\d{1,3})?$/', 'not_in:0,0.0,0.00,0.000'],
            'lines.*.rate' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'lines.*.discount' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'lines.*.tax_category' => ['required', Rule::enum(TaxCategory::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one item to the bill.',
            'lines.*.description.required' => 'Each item needs a name.',
            'lines.*.quantity.regex' => 'Quantity must be a number with at most 3 decimals.',
            'lines.*.quantity.not_in' => 'Quantity must be more than zero.',
            'lines.*.rate.regex' => 'Rate must be an amount with at most 2 decimals.',
            'lines.*.discount.regex' => 'Discount must be an amount with at most 2 decimals.',
            'buyer_pan.digits' => 'Buyer PAN must be exactly 9 digits.',
        ];
    }
}
