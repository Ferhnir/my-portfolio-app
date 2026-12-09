<?php

namespace App\Services;

use App\Mail\CustomerAccessLink;
use App\Models\CompletedTask;
use App\Models\Customer;
use App\Models\CustomerMagicLink;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;

class CustomerService
{
    /**
     * @param  array{name: string, email: string, hourly_rate: numeric-string|int|float, currency: string}  $attributes
     */
    public function create(array $attributes): Customer
    {
        $customer = new Customer([
            'uuid' => (string) Str::uuid(),
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'email_hash' => $this->hashEmail($attributes['email']),
            'hourly_rate' => $attributes['hourly_rate'],
            'currency' => $attributes['currency'],
        ]);
        $this->issueLegacyToken($customer);
        $customer->save();

        return $customer->load('completedTasks');
    }

    /**
     * @param  array{name: string, email: string|null, hourly_rate: numeric-string|int|float, currency: string}  $attributes
     */
    public function update(Customer $customer, array $attributes): Customer
    {
        $email = $attributes['email'] ?? null;

        $customer->fill([
            'name' => $attributes['name'],
            'email' => $email === '' ? null : $email,
            'email_hash' => ($email === null || $email === '') ? null : $this->hashEmail($email),
            'hourly_rate' => $attributes['hourly_rate'],
            'currency' => $attributes['currency'],
        ])->save();

        return $this->present($customer);
    }

    public function rotateAccess(Customer $customer): Customer
    {
        $this->revokePortalSessions($customer);
        $this->issueLegacyToken($customer);
        $customer->save();

        return $this->present($customer);
    }

    public function sendAccess(Customer $customer): void
    {
        if (! is_string($customer->email) || $customer->email === '') {
            throw ValidationException::withMessages([
                'email' => 'Add an email before sending the link.',
            ]);
        }

        $this->dispatchMagicLink($customer);
    }

    /**
     * Always returns the same generic outcome so callers cannot probe emails.
     */
    public function requestAccessByEmail(string $email): void
    {
        $customer = Customer::query()
            ->where('email_hash', $this->hashEmail($email))
            ->first();

        if ($customer === null || ! is_string($customer->email) || $customer->email === '') {
            return;
        }

        $this->dispatchMagicLink($customer);
    }

    /**
     * @return array{sanctum_token: string, expires_at: string, customer: array{name: string}}
     */
    public function redeemMagicLink(string $uuid, string $token): array
    {
        $customer = Customer::query()->where('uuid', $uuid)->first();

        abort_if($customer === null, 404);

        $link = CustomerMagicLink::query()
            ->where('customer_id', $customer->id)
            ->where('token_hash', hash('sha256', $token))
            ->first();

        abort_if($link === null || ! $link->isUsable(), 404);

        return DB::transaction(function () use ($customer, $link) {
            $link->forceFill(['used_at' => now()])->save();

            $access = $this->issueSanctumToken($customer);

            return [
                'sanctum_token' => $access->plainTextToken,
                'expires_at' => $access->accessToken->expires_at?->toIso8601String(),
                'customer' => [
                    'name' => $customer->name,
                ],
            ];
        });
    }

    public function portalPayload(Customer $customer): Customer
    {
        return $this->present($customer);
    }

    public function logoutPortal(Customer $customer): void
    {
        $customer->currentAccessToken()?->delete();
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function findByToken(string $token): ?Customer
    {
        $customer = Customer::query()
            ->where('access_token_hash', hash('sha256', $token))
            ->with('completedTasks')
            ->first();

        return $customer === null ? null : $this->present($customer);
    }

    /**
     * @return Collection<int, Customer>
     */
    public function list(): Collection
    {
        return Customer::query()
            ->with(['completedTasks.paymentAllocations', 'payments.allocations'])
            ->orderBy('id')
            ->get()
            ->each(fn (Customer $customer) => $this->sortTasks($customer));
    }

    /**
     * @param  array{title: string, notes: string|null, minutes: int, completed_on: string|null}  $attributes
     */
    public function addTask(Customer $customer, array $attributes): CompletedTask
    {
        return $customer->completedTasks()->create($attributes);
    }

    /**
     * @param  array{title: string, notes: string|null, minutes: int, completed_on: string|null}  $attributes
     */
    public function updateTask(CompletedTask $task, array $attributes): CompletedTask
    {
        $task->fill($attributes)->save();

        return $task;
    }

    public function deleteTask(CompletedTask $task): void
    {
        $task->delete();
    }

    private function dispatchMagicLink(Customer $customer): void
    {
        $plain = Str::random(64);
        $hours = (int) config('customer_access.magic_link_ttl_hours');

        $customer->magicLinks()->create([
            'token_hash' => hash('sha256', $plain),
            'expires_at' => now()->addHours($hours),
        ]);

        $url = rtrim((string) config('app.frontend_url'), '/')
            .'/completed-tasks/access/'.$customer->uuid.'/'.$plain;

        Mail::to($customer->email)->send(new CustomerAccessLink($customer->name, $url));
    }

    private function issueSanctumToken(Customer $customer): NewAccessToken
    {
        $ability = (string) config('customer_access.token_ability');
        $hours = (int) config('customer_access.sanctum_ttl_hours');

        return $customer->createToken(
            'customer-portal',
            [$ability],
            now()->addHours($hours),
        );
    }

    private function revokePortalSessions(Customer $customer): void
    {
        $customer->tokens()->delete();
        $customer->magicLinks()
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }

    private function issueLegacyToken(Customer $customer): void
    {
        $token = Str::random(40);

        $customer->forceFill([
            'access_token' => $token,
            'access_token_hash' => hash('sha256', $token),
        ]);
    }

    private function hashEmail(string $email): string
    {
        return hash('sha256', Str::lower(trim($email)));
    }

    private function present(Customer $customer): Customer
    {
        $customer->loadMissing(['completedTasks.paymentAllocations', 'payments.allocations']);
        $this->sortTasks($customer);

        return $customer;
    }

    private function sortTasks(Customer $customer): void
    {
        $customer->setRelation(
            'completedTasks',
            $customer->completedTasks
                ->sortByDesc(fn (CompletedTask $task) => $task->completed_on?->format('Y-m-d') ?? '')
                ->values(),
        );
    }
}
