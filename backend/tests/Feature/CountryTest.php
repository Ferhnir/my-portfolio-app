<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CountryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_countries(): void
    {
        $this->getJson('/api/countries')->assertUnauthorized();
    }

    public function test_owner_can_list_countries(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/countries')
            ->assertOk()
            ->assertJsonPath('data.0.code', 'AF')
            ->assertJsonPath('data.0.name', 'Afghanistan')
            ->assertJsonStructure([
                'data' => [
                    '*' => ['code', 'name'],
                ],
            ]);
    }
}
