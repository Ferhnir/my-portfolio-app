<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerAddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_customer_with_multiple_addresses(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload([
                'addresses' => [
                    [
                        'label' => 'Billing',
                        'is_primary' => true,
                        'line1' => '10 Market Street',
                        'city' => 'London',
                        'postcode' => 'EC1A 1BB',
                        'country_code' => 'GB',
                    ],
                    [
                        'label' => 'Office',
                        'is_primary' => false,
                        'line1' => '221B Baker Street',
                        'city' => 'London',
                        'postcode' => 'NW1 6XE',
                        'country_code' => 'GB',
                    ],
                ],
            ]))
            ->assertCreated()
            ->assertJsonCount(2, 'data.addresses')
            ->assertJsonPath('data.addresses.0.label', 'Billing')
            ->assertJsonPath('data.addresses.0.is_primary', true)
            ->assertJsonPath('data.addresses.1.label', 'Office')
            ->assertJsonPath('data.addresses.1.is_primary', false);
    }

    public function test_owner_can_manage_multiple_addresses_for_a_customer(): void
    {
        $user = User::factory()->create();

        $customer = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->assertCreated()
            ->assertJsonCount(1, 'data.addresses');

        $customerId = $customer->json('data.id');
        $firstId = $customer->json('data.addresses.0.id');

        $secondId = $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/addresses", [
                'label' => 'Office',
                'is_primary' => true,
                'line1' => '221B Baker Street',
                'city' => 'London',
                'postcode' => 'NW1 6XE',
                'country_code' => 'GB',
            ])
            ->assertCreated()
            ->assertJsonPath('data.label', 'Office')
            ->assertJsonPath('data.is_primary', true)
            ->assertJsonPath('data.line1', '221B Baker Street')
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/customers/{$customerId}/addresses")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $secondId)
            ->assertJsonPath('data.0.is_primary', true)
            ->assertJsonPath('data.1.id', $firstId)
            ->assertJsonPath('data.1.is_primary', false);

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/customers/{$customerId}/addresses/{$secondId}", [
                'label' => 'HQ',
                'is_primary' => true,
                'line1' => '221B Baker Street',
                'city' => 'London',
                'postcode' => 'NW1 6XE',
                'country_code' => 'gb',
            ])
            ->assertOk()
            ->assertJsonPath('data.label', 'HQ')
            ->assertJsonPath('data.country_code', 'GB');

        $this->actingAs($user, 'sanctum')
            ->deleteJson("/api/customers/{$customerId}/addresses/{$secondId}")
            ->assertNoContent();

        $this->actingAs($user, 'sanctum')
            ->getJson("/api/customers/{$customerId}/addresses")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstId)
            ->assertJsonPath('data.0.is_primary', true);
    }

    public function test_guest_cannot_manage_addresses(): void
    {
        $user = User::factory()->create();

        $customerId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->json('data.id');

        $this->app['auth']->forgetGuards();

        $this->getJson("/api/customers/{$customerId}/addresses")->assertUnauthorized();
        $this->postJson("/api/customers/{$customerId}/addresses", [
            'line1' => '1 Test Road',
            'city' => 'London',
            'postcode' => 'E1 1AA',
            'country_code' => 'GB',
        ])->assertUnauthorized();
    }
}
