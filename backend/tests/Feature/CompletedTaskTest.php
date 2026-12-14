<?php

namespace Tests\Feature;

use App\Mail\CustomerAccessLink;
use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CompletedTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_customers(): void
    {
        $this->getJson('/api/customers')->assertUnauthorized();
    }

    public function test_owner_keeps_a_customer_and_a_task_the_customer_can_open(): void
    {
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Northwind')
            ->assertJsonPath('data.currency', 'EUR')
            ->assertJsonPath('data.addresses.0.line1', '10 Market Street')
            ->assertJsonPath('data.addresses.0.city', 'London')
            ->assertJsonPath('data.addresses.0.postcode', 'EC1A 1BB')
            ->assertJsonPath('data.addresses.0.country_code', 'GB')
            ->assertJsonPath('data.addresses.0.is_primary', true);

        $customerId = $created->json('data.id');
        $token = $created->json('data.access_token');

        $stored = DB::table('customers')->where('id', $customerId)->first();
        $this->assertNotNull($stored);
        $this->assertNotSame('Northwind', $stored->name);
        $this->assertStringNotContainsString('Northwind', $stored->name);
        $this->assertSame(hash('sha256', $token), $stored->access_token_hash);
        $this->assertStringNotContainsString('buyer@example.com', (string) $stored->email);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/completed-tasks", [
                'title' => 'Shipped the catalog',
                'description' => 'Live for the buyer.',
                'notes' => 'Portal-ready.',
                'minutes' => 90,
                'hourly_rate' => 150,
                'currency' => 'EUR',
                'completed_on' => '2026-11-01',
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Shipped the catalog');

        $task = DB::table('completed_tasks')->first();
        $this->assertNotNull($task);
        $this->assertStringNotContainsString('Shipped the catalog', $task->title);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/customers')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Northwind')
            ->assertJsonPath('data.0.tasks.0.title', 'Shipped the catalog');

        $this->getJson('/api/customer-access/'.$token)
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind')
            ->assertJsonPath('data.tasks.0.title', 'Shipped the catalog')
            ->assertJsonPath('data.tasks.0.description', 'Live for the buyer.')
            ->assertJsonPath('data.tasks.0.notes', 'Portal-ready.')
            ->assertJsonPath('data.tasks.0.minutes', 90)
            ->assertJsonPath('data.tasks.0.completed_on', '2026-11-01')
            ->assertJsonPath('data.tasks.0.status', 'unpaid')
            ->assertJsonPath('data.balances.0.currency', 'EUR')
            ->assertJsonPath('data.balances.0.open', '225.00')
            ->assertJsonMissingPath('data.access_token')
            ->assertJsonMissingPath('data.email')
            ->assertJsonMissingPath('data.hourly_rate')
            ->assertJsonMissingPath('data.currency')
            ->assertJsonMissingPath('data.id')
            ->assertJsonMissingPath('data.tasks.0.id')
            ->assertJsonMissingPath('data.tasks.0.hourly_rate')
            ->assertJsonMissingPath('data.tasks.0.value')
            ->assertJsonMissingPath('data.payments');
    }

    public function test_a_customer_link_does_not_show_another_customer(): void
    {
        $user = User::factory()->create();

        $first = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->assertCreated();

        $second = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload(['name' => 'Contoso', 'email' => 'contoso@example.com', 'hourly_rate' => 120, 'currency' => 'USD']))
            ->assertCreated();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers/'.$second->json('data.id').'/completed-tasks', [
                'title' => 'Private work',
                'description' => null,
                'notes' => null,
                'minutes' => 60,
                'hourly_rate' => 120,
                'currency' => 'USD',
                'completed_on' => null,
            ])
            ->assertCreated();

        $this->getJson('/api/customer-access/'.$first->json('data.access_token'))
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind')
            ->assertJsonCount(0, 'data.tasks');
    }

    public function test_replacing_the_link_closes_the_old_one(): void
    {
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->assertCreated();

        $old = $created->json('data.access_token');

        $rotated = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers/'.$created->json('data.id').'/access-token')
            ->assertOk()
            ->json('data.access_token');

        $this->assertNotSame($old, $rotated);
        $this->getJson('/api/customer-access/'.$old)->assertNotFound();
        $this->getJson('/api/customer-access/'.$rotated)
            ->assertOk()
            ->assertJsonPath('data.name', 'Northwind');
    }

    public function test_the_link_can_be_sent_to_the_customer(): void
    {
        Mail::fake();
        $user = User::factory()->create();

        $created = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->assertCreated();

        $uuid = $created->json('data.uuid');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers/'.$created->json('data.id').'/access-link')
            ->assertOk();

        Mail::assertSent(CustomerAccessLink::class, function (CustomerAccessLink $mail) use ($uuid) {
            return $mail->hasTo('buyer@example.com')
                && str_contains($mail->url, '/completed-tasks/access/'.$uuid.'/');
        });
    }

    public function test_an_unknown_currency_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload(['currency' => 'ZZZ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('currency');
    }

    public function test_a_payment_fills_the_oldest_tasks_and_leaves_the_last_partly_paid(): void
    {
        $user = User::factory()->create();

        $customerId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload(['hourly_rate' => 100, 'currency' => 'GBP']))
            ->json('data.id');

        $first = $this->task($user, $customerId, 100, '2026-11-01');
        $second = $this->task($user, $customerId, 200, '2026-11-02');
        $third = $this->task($user, $customerId, 360, '2026-11-03');

        $payment = $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/payments", [
                'amount' => 500,
                'currency' => 'GBP',
                'paid_on' => '2026-11-10',
                'completed_task_ids' => [$third, $first, $second],
            ])
            ->assertCreated()
            ->assertJsonPath('data.amount', '500.00')
            ->assertJsonPath('data.paid_on', '2026-11-10');

        $this->assertSame([
            [$first, '100.00'],
            [$second, '200.00'],
            [$third, '200.00'],
        ], collect($payment->json('data.allocations'))->map(fn (array $allocation) => [
            $allocation['completed_task_id'],
            $allocation['amount'],
        ])->all());

        $tasks = $this->actingAs($user, 'sanctum')
            ->getJson('/api/customers')
            ->json('data.0.tasks');

        $byId = collect($tasks)->keyBy('id');

        $this->assertSame('paid', $byId[$first]['status']);
        $this->assertSame('100.00', $byId[$first]['value']);
        $this->assertSame('paid', $byId[$second]['status']);
        $this->assertSame('partial', $byId[$third]['status']);
        $this->assertSame('200.00', $byId[$third]['paid']);
        $this->assertSame('360.00', $byId[$third]['value']);

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/payments", [
                'amount' => 160,
                'currency' => 'GBP',
                'paid_on' => '2026-11-11',
                'completed_task_ids' => [$third],
            ])
            ->assertCreated();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/customers')
            ->assertJsonPath('data.0.tasks.0.status', 'paid')
            ->assertJsonPath('data.0.tasks.0.paid', '360.00');
    }

    public function test_an_unknown_link_is_rejected(): void
    {
        $this->getJson('/api/customer-access/'.str_repeat('a', 40))->assertNotFound();
    }

    public function test_a_task_cannot_be_changed_through_another_customer(): void
    {
        $user = User::factory()->create();

        $first = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->json('data.id');

        $second = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload(['name' => 'Contoso', 'email' => 'contoso@example.com', 'hourly_rate' => 120, 'currency' => 'USD']))
            ->json('data.id');

        $taskId = $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$first}/completed-tasks", [
                'title' => 'Shipped the catalog',
                'description' => null,
                'notes' => null,
                'minutes' => 60,
                'hourly_rate' => 120,
                'currency' => 'USD',
                'completed_on' => null,
            ])
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/customers/{$second}/completed-tasks/{$taskId}", [
                'title' => 'Taken',
                'description' => null,
                'notes' => null,
                'minutes' => 60,
                'hourly_rate' => 120,
                'currency' => 'USD',
                'completed_on' => null,
            ])
            ->assertNotFound();
    }

    public function test_the_owner_can_rename_a_customer_and_clear_the_email(): void
    {
        $user = User::factory()->create();

        $customerId = $this->actingAs($user, 'sanctum')
            ->postJson('/api/customers', $this->customerPayload())
            ->json('data.id');

        $this->actingAs($user, 'sanctum')
            ->patchJson("/api/customers/{$customerId}", [
                'name' => 'Contoso',
                'email' => '',
                'hourly_rate' => 90,
                'currency' => 'gbp',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Contoso')
            ->assertJsonPath('data.email', null)
            ->assertJsonPath('data.hourly_rate', '90.00')
            ->assertJsonPath('data.currency', 'GBP')
            ->assertJsonPath('data.addresses.0.line1', '10 Market Street');
    }

    private function task(Authenticatable $user, int $customerId, int $rate, string $date): int
    {
        return $this->actingAs($user, 'sanctum')
            ->postJson("/api/customers/{$customerId}/completed-tasks", [
                'title' => 'Work',
                'description' => null,
                'notes' => null,
                'minutes' => 60,
                'hourly_rate' => $rate,
                'currency' => 'GBP',
                'completed_on' => $date,
            ])
            ->json('data.id');
    }
}
