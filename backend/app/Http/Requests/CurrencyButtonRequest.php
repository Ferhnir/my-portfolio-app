<?php

namespace App\Http\Requests;

use App\Support\Currencies;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CurrencyButtonRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $currencies = $this->input('currencies');

        if (! is_array($currencies)) {
            return;
        }

        $this->merge([
            'currencies' => array_map(
                fn (mixed $code) => is_string($code) ? strtoupper($code) : $code,
                $currencies,
            ),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'currencies' => ['required', 'array', 'min:1'],
            'currencies.*' => ['string', 'size:3', Rule::in(Currencies::codes())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'currencies.*.in' => 'Select a currency.',
        ];
    }
}
