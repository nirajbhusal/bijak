<?php

namespace App\Http\Requests;

use App\Enums\BusinessCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'business_name' => ['required', 'string', 'max:255'],
            'pan' => ['required', 'digits:9'],
            'vat_registered' => ['required', 'boolean'],
            'address' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::enum(BusinessCategory::class)],
            'owner_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['pan.digits' => 'PAN must be exactly 9 digits.'];
    }
}
