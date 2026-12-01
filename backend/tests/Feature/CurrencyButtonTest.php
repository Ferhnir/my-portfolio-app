<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_read_currency_buttons(): void
    {
        $this->getJson('/api/settings/currency-buttons')->assertUnauthorized();
    }

    public function test_the_currency_buttons_start_as_pound_dollar_and_euro(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/settings/currency-buttons')
            ->assertOk()
            ->assertJsonPath('data.currencies', ['GBP', 'USD', 'EUR']);
    }

    public function test_the_currency_buttons_are_saved_for_the_whole_site(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/settings/currency-buttons', [
                'currencies' => ['PLN', 'GBP'],
            ])
            ->assertOk()
            ->assertJsonPath('data.currencies', ['GBP', 'PLN']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/settings/currency-buttons')
            ->assertJsonPath('data.currencies', ['GBP', 'PLN']);
    }

    public function test_an_unknown_currency_button_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/settings/currency-buttons', [
                'currencies' => ['ZZZ'],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('currencies.0');
    }
}
