<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesAddressFields;
use App\Support\Currencies;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CustomerStoreRequest extends FormRequest
{
    use ValidatesAddressFields;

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

        if ($this->input('phone') === '') {
            $this->merge([
                'phone' => null,
            ]);
        }

        $addresses = $this->input('addresses');

        if (! is_array($addresses)) {
            return;
        }

        $this->merge([
            'addresses' => array_map(
                fn (mixed $address) => is_array($address) ? $this->normalizeAddress($address) : $address,
                $addresses,
            ),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:64'],
            'hourly_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => Currencies::rule(),
            'addresses' => ['required', 'array', 'min:1'],
            ...$this->addressFieldRules('addresses.*'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currency.in' => 'Select a currency.',
            'addresses.required' => 'Add at least one address.',
            'addresses.min' => 'Add at least one address.',
            'addresses.*.country_code.in' => 'Select a country.',
        ];
    }
}
