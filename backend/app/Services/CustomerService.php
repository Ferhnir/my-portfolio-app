<?php

namespace App\Services;

use App\Mail\CustomerAccessLink;
use App\Models\Address;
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
     * @param  array{name: string, email: string, phone?: string|null, hourly_rate: numeric-string|int|float, currency: string, addresses: list<array{label?: string|null, is_primary?: bool, line1: string, line2?: string|null, line3?: string|null, city: string, region?: string|null, postcode: string, country_code: string}>}  $attributes
     */
    public function create(array $attributes): Customer
    {
        $customer = new Customer([
            'uuid' => (string) Str::uuid(),
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'email_hash' => $this->hashEmail($attributes['email']),
            'phone' => $attributes['phone'] ?? null,
            'hourly_rate' => $attributes['hourly_rate'],
            'currency' => $attributes['currency'],
        ]);
        $this->issueLegacyToken($customer);
        $customer->save();
        $this->createAddresses($customer, $attributes['addresses']);

        return $customer->load(['completedTasks', 'addresses']);
    }

    /**
     * @param  array{name: string, email: string|null, phone?: string|null, hourly_rate: numeric-string|int|float, currency: string}  $attributes
     */
    public function update(Customer $customer, array $attributes): Customer
    {
        $email = $attributes['email'] ?? null;
        $phone = $attributes['phone'] ?? null;

        $customer->fill([
            'name' => $attributes['name'],
            'email' => $email === '' ? null : $email,
            'email_hash' => ($email === null || $email === '') ? null : $this->hashEmail($email),
            'phone' => $phone === '' ? null : $phone,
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
            ->with(['completedTasks.paymentAllocations', 'payments.allocations', 'addresses'])
            ->orderBy('id')
            ->get()
            ->each(fn (Customer $customer) => $this->sortTasks($customer));
    }

    /**
     * @return Collection<int, Address>
     */
    public function listAddresses(Customer $customer): Collection
    {
        return $customer->addresses()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array{label?: string|null, is_primary?: bool, line1: string, line2?: string|null, line3?: string|null, city: string, region?: string|null, postcode: string, country_code: string}  $attributes
     */
    public function addAddress(Customer $customer, array $attributes): Address
    {
        return DB::transaction(function () use ($customer, $attributes) {
            $address = $customer->addresses()->create($this->addressAttributes($attributes, $customer->addresses()->doesntExist()));

            if ($address->is_primary) {
                $this->clearOtherPrimaryAddresses($customer, $address);
            }

            return $address;
        });
    }

    /**
     * @param  array{label?: string|null, is_primary?: bool, line1: string, line2?: string|null, line3?: string|null, city: string, region?: string|null, postcode: string, country_code: string}  $attributes
     */
    public function updateAddress(Address $address, array $attributes): Address
    {
        return DB::transaction(function () use ($address, $attributes) {
            $makePrimary = array_key_exists('is_primary', $attributes)
                ? (bool) $attributes['is_primary']
                : $address->is_primary;

            $address->fill($this->addressAttributes([
                ...$attributes,
                'is_primary' => $makePrimary,
            ]))->save();

            if ($address->is_primary) {
                $this->clearOtherPrimaryAddresses($address->customer, $address);
            } elseif ($address->customer->addresses()->where('is_primary', true)->doesntExist()) {
                $address->forceFill(['is_primary' => true])->save();
            }

            return $address->refresh();
        });
    }

    public function deleteAddress(Customer $customer, Address $address): void
    {
        DB::transaction(function () use ($customer, $address) {
            $wasPrimary = $address->is_primary;
            $address->delete();

            if ($wasPrimary) {
                $next = $customer->addresses()->orderBy('id')->first();

                if ($next !== null) {
                    $next->forceFill(['is_primary' => true])->save();
                }
            }
        });
    }

    /**
     * @param  array{title: string, description: string|null, notes: string|null, minutes: int, is_complete?: bool, completed_on: string|null}  $attributes
     */
    public function addTask(Customer $customer, array $attributes): CompletedTask
    {
        return $customer->completedTasks()->create($attributes);
    }

    /**
     * @param  array{title: string, description: string|null, notes: string|null, minutes: int, is_complete?: bool, completed_on: string|null}  $attributes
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

    /**
     * @param  list<array{label?: string|null, is_primary?: bool, line1: string, line2?: string|null, line3?: string|null, city: string, region?: string|null, postcode: string, country_code: string}>  $addresses
     */
    private function createAddresses(Customer $customer, array $addresses): void
    {
        $hasPrimary = collect($addresses)->contains(fn (array $address) => ($address['is_primary'] ?? false) === true);

        foreach (array_values($addresses) as $index => $attributes) {
            $customer->addresses()->create(
                $this->addressAttributes($attributes, ! $hasPrimary && $index === 0),
            );
        }

        $primaries = $customer->addresses()->where('is_primary', true)->orderBy('id')->get();

        if ($primaries->count() > 1) {
            $primaries->slice(1)->each(fn (Address $address) => $address->forceFill(['is_primary' => false])->save());
        }
    }

    /**
     * @param  array{label?: string|null, is_primary?: bool, line1: string, line2?: string|null, line3?: string|null, city: string, region?: string|null, postcode: string, country_code: string}  $attributes
     * @return array{label: string|null, is_primary: bool, line1: string, line2: string|null, line3: string|null, city: string, region: string|null, postcode: string, country_code: string}
     */
    private function addressAttributes(array $attributes, bool $forcePrimary = false): array
    {
        return [
            'label' => $attributes['label'] ?? null,
            'is_primary' => $forcePrimary || (($attributes['is_primary'] ?? false) === true),
            'line1' => $attributes['line1'],
            'line2' => $attributes['line2'] ?? null,
            'line3' => $attributes['line3'] ?? null,
            'city' => $attributes['city'],
            'region' => $attributes['region'] ?? null,
            'postcode' => $attributes['postcode'],
            'country_code' => $attributes['country_code'],
        ];
    }

    private function clearOtherPrimaryAddresses(Customer $customer, Address $address): void
    {
        $customer->addresses()
            ->whereKeyNot($address->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);
    }

    private function present(Customer $customer): Customer
    {
        $customer->loadMissing(['completedTasks.paymentAllocations', 'payments.allocations', 'addresses']);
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
