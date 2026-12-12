<?php

namespace App\Http\Requests;

use App\Support\Currencies;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomerUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $currency = $this->input('currency');

        if (is_string($currency)) {
            $this->merge([
                'currency' => strtoupper($currency),
            ]);
        }

        if ($this->input('email') === '') {
            $this->merge([
                'email' => null,
            ]);
        }

        if ($this->input('phone') === '') {
            $this->merge([
                'phone' => null,
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'hourly_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => Currencies::rule(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.in' => 'Select a currency.',
        ];
    }
}
