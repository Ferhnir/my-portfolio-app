<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function customerPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'name' => 'Northwind',
            'email' => 'buyer@example.com',
            'hourly_rate' => 150,
            'currency' => 'EUR',
            'addresses' => [
                [
                    'label' => 'Billing',
                    'is_primary' => true,
                    'line1' => '10 Market Street',
                    'line2' => null,
                    'line3' => null,
                    'city' => 'London',
                    'region' => null,
                    'postcode' => 'EC1A 1BB',
                    'country_code' => 'GB',
                ],
            ],
        ], $overrides);
    }
}
