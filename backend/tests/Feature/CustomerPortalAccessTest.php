<?php

namespace Tests\Feature;

use App\Mail\CustomerAccessLink;
use App\Models\Customer;
use App\Models\CustomerMagicLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class CustomerPortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_requesting_a_link_emails_a_magic_link_without_revealing_membership(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Northwind',
                'email' => 'buyer@example.com',
                'hourly_rate' => 150,
                'currency' => 'EUR',
            ])
            ->assertCreated();

        $this->postJson('/api/customer-access/request', ['email' => 'buyer@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'If that email is on file, a sign-in link is on the way.');

        $this->postJson('/api/customer-access/request', ['email' => 'missing@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'If that email is on file, a sign-in link is on the way.');

        Mail::assertSent(CustomerAccessLink::class, function (CustomerAccessLink $mail) {
            return $mail->hasTo('buyer@example.com')
                && str_contains($mail->url, '/completed-tasks/access/');
        });

        Mail::assertSent(CustomerAccessLink::class, 1);
        $this->assertDatabaseCount('customer_magic_links', 1);
    }

    public function test_redeeming_a_magic_link_issues_a_sanctum_session_once(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $customerId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Northwind',
                'email' => 'buyer@example.com',
                'hourly_rate' => 150,
                'currency' => 'EUR',
            ])
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/completed-tasks", [
                'title' => 'Shipped the catalog',
                'notes' => 'Live for the buyer.',
                'minutes' => 90,
                'hourly_rate' => 150,
                'currency' => 'EUR',
                'completed_on' => '2026-11-01',
            ])
            ->assertCreated();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/access-link")
            ->assertOk();

        $url = null;
        Mail::assertSent(CustomerAccessLink::class, function (CustomerAccessLink $mail) use (&$url) {
            $url = $mail->url;

            return true;
        });

        $this->assertNotNull($url);
        $this->assertMatchesRegularExpression('#/completed-tasks/access/([^/]+)/([^/]+)$#', $url);
        preg_match('#/completed-tasks/access/([^/]+)/([^/]+)$#', $url, $parts);

        $redeem = $this->postJson('/api/customer-access/redeem', [
            'uuid' => $parts[1],
            'token' => $parts[2],
        ])
            ->assertOk()
            ->assertJsonPath('data.customer.name', 'Northwind');

        $sanctum = $redeem->json('data.sanctum_token');
        $this->assertNotEmpty($sanctum);

        $this->asGuest()->withToken($sanctum)
            ->getJson('/api/customer/portal')
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind')
            ->assertJsonPath('data.tasks.0.title', 'Shipped the catalog')
            ->assertJsonPath('data.tasks.0.status', 'unpaid')
            ->assertJsonPath('data.balances.0.currency', 'EUR')
            ->assertJsonPath('data.balances.0.open', '225.00')
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.hourly_rate');

        $this->asGuest()->postJson('/api/customer-access/redeem', [
            'uuid' => $parts[1],
            'token' => $parts[2],
        ])->assertNotFound();
    }

    public function test_customer_portal_token_cannot_list_admin_customers(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $customerId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Northwind',
                'email' => 'buyer@example.com',
                'hourly_rate' => 150,
                'currency' => 'EUR',
            ])
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/access-link")
            ->assertOk();

        $url = Mail::sent(CustomerAccessLink::class)->first()->url;
        preg_match('#/completed-tasks/access/([^/]+)/([^/]+)$#', $url, $parts);

        $sanctum = $this->asGuest()->postJson('/api/customer-access/redeem', [
            'uuid' => $parts[1],
            'token' => $parts[2],
        ])->json('data.sanctum_token');

        $this->asGuest()->withToken($sanctum)
            ->getJson('/api/customers')
            ->assertForbidden();
    }

    public function test_rotating_access_revokes_portal_sessions_and_unused_magic_links(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', [
                'name' => 'Northwind',
                'email' => 'buyer@example.com',
                'hourly_rate' => 150,
                'currency' => 'EUR',
            ])
            ->assertCreated();

        $customerId = $created->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/access-link")
            ->assertOk();

        $url = Mail::sent(CustomerAccessLink::class)->first()->url;
        preg_match('#/completed-tasks/access/([^/]+)/([^/]+)$#', $url, $parts);

        $sanctum = $this->asGuest()->postJson('/api/customer-access/redeem', [
            'uuid' => $parts[1],
            'token' => $parts[2],
        ])->json('data.sanctum_token');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/access-token")
            ->assertOk();

        $this->asGuest()->withToken($sanctum)
            ->getJson('/api/customer/portal')
            ->assertUnauthorized();

        $this->assertTrue(
            CustomerMagicLink::query()->where('customer_id', $customerId)->whereNotNull('used_at')->exists()
        );
        $this->assertSame(0, PersonalAccessToken::query()->where('tokenable_type', 'customer')->count());
    }

    public function test_portal_token_slides_when_near_expiry(): void
    {
        $customer = new Customer([
            'uuid' => '11111111-1111-1111-1111-111111111111',
            'name' => 'Northwind',
            'email' => 'buyer@example.com',
            'email_hash' => hash('sha256', 'buyer@example.com'),
            'hourly_rate' => 100,
            'currency' => 'EUR',
        ]);
        $customer->forceFill([
            'access_token' => 'legacy-token-value-abcdefghijklmnopqrstuvwxyz',
            'access_token_hash' => hash('sha256', 'legacy'),
        ])->save();

        $access = $customer->createToken(
            'customer-portal',
            ['customer'],
            now()->addHours(3),
        );

        $token = PersonalAccessToken::query()->findOrFail($access->accessToken->id);
        $this->assertTrue($token->expires_at->lessThan(now()->addHours(4)));

        $this->asGuest()->withToken($access->plainTextToken)
            ->getJson('/api/customer/portal')
            ->assertOk();

        $token->refresh();
        $this->assertTrue($token->expires_at->greaterThan(now()->addHours(20)));
    }

    private function asGuest(): self
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }
}
