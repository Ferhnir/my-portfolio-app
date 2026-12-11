<?php

namespace App\Http\Requests\Concerns;

use App\Support\Countries;
use Illuminate\Contracts\Validation\ValidationRule;

trait ValidatesAddressFields
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function addressFieldRules(string $prefix = ''): array
    {
        $key = $prefix === '' ? '' : rtrim($prefix, '.').'.';

        return [
            $key.'label' => ['nullable', 'string', 'max:255'],
            $key.'is_primary' => ['sometimes', 'boolean'],
            $key.'line1' => ['required', 'string', 'max:255'],
            $key.'line2' => ['nullable', 'string', 'max:255'],
            $key.'line3' => ['nullable', 'string', 'max:255'],
            $key.'city' => ['required', 'string', 'max:255'],
            $key.'region' => ['nullable', 'string', 'max:255'],
            $key.'postcode' => ['required', 'string', 'max:32'],
            $key.'country_code' => Countries::rule(),
        ];
    }

    /**
     * @param  array<string, mixed>  $address
     * @return array<string, mixed>
     */
    protected function normalizeAddress(array $address): array
    {
        $country = $address['country_code'] ?? null;

        if (is_string($country)) {
            $address['country_code'] = strtoupper($country);
        }

        foreach (['label', 'line2', 'line3', 'region'] as $field) {
            if (($address[$field] ?? null) === '') {
                $address[$field] = null;
            }
        }

        return $address;
    }
}
