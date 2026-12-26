<?php

namespace App\Http\Requests;

use App\Support\Currencies;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompletedTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('description') === '') {
            $this->merge(['description' => null]);
        }

        if ($this->input('notes') === '') {
            $this->merge(['notes' => null]);
        }

        if ($this->input('completed_on') === '') {
            $this->merge(['completed_on' => null]);
        }

        $currency = $this->input('currency');

        if (is_string($currency)) {
            $this->merge([
                'currency' => strtoupper($currency),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'minutes' => ['required', 'integer', 'between:30,720', 'multiple_of:30'],
            'hourly_rate' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'currency' => Currencies::rule(),
            'is_complete' => ['sometimes', 'boolean'],
            'completed_on' => ['nullable', 'date'],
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
