<?php

namespace App\Services;

use App\Mail\CustomerAccessLink;
use App\Models\CompletedTask;
use App\Models\Customer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    /**
     * @param  array{name: string, email: string, hourly_rate: numeric-string|int|float, currency: string}  $attributes
     */
    public function create(array $attributes): Customer
    {
        $customer = new Customer([
            'name' => $attributes['name'],
            'email' => $attributes['email'],
            'hourly_rate' => $attributes['hourly_rate'],
            'currency' => $attributes['currency'],
        ]);
        $this->issueToken($customer);
        $customer->save();

        return $customer->load('completedTasks');
    }

    /**
     * @param  array{name: string, email: string|null, hourly_rate: numeric-string|int|float, currency: string}  $attributes
     */
    public function update(Customer $customer, array $attributes): Customer
    {
        $customer->fill($attributes)->save();

        return $this->present($customer);
    }

    public function rotateAccess(Customer $customer): Customer
    {
        $this->issueToken($customer);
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

        $url = rtrim((string) config('app.frontend_url'), '/').'/completed-tasks/'.$customer->access_token;

        Mail::to($customer->email)->send(new CustomerAccessLink($customer->name, $url));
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

    private function issueToken(Customer $customer): void
    {
        $token = Str::random(40);

        $customer->forceFill([
            'access_token' => $token,
            'access_token_hash' => hash('sha256', $token),
        ]);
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
