<?php

namespace App\Services;

use App\Models\CompletedTask;
use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    /**
     * The next payer, such as the client paying directly, calls this same method.
     *
     * @param  array{amount: numeric-string|int|float, currency: string, paid_on: string, completed_task_ids: array<int, int>}  $attributes
     */
    public function record(Customer $customer, array $attributes): Payment
    {
        return DB::transaction(function () use ($customer, $attributes) {
            $tasks = $this->tasksFor($customer, $attributes['currency'], $attributes['completed_task_ids']);
            $remaining = $this->money($attributes['amount']);

            $payment = $customer->payments()->create([
                'amount' => $remaining,
                'currency' => $attributes['currency'],
                'paid_on' => $attributes['paid_on'],
            ]);

            foreach ($tasks as $task) {
                if (bccomp($remaining, '0.00', 2) !== 1) {
                    break;
                }

                $balance = bcsub((string) $task->value(), $task->paidAmount(), 2);

                if (bccomp($balance, '0.00', 2) !== 1) {
                    continue;
                }

                $applied = bccomp($remaining, $balance, 2) === 1 ? $balance : $remaining;

                $payment->allocations()->create([
                    'completed_task_id' => $task->id,
                    'amount' => $applied,
                ]);

                $remaining = bcsub($remaining, $applied, 2);
            }

            if (bccomp($remaining, $this->money($attributes['amount']), 2) === 0) {
                throw ValidationException::withMessages([
                    'completed_task_ids' => 'Choose a task that still has an amount to pay.',
                ]);
            }

            return $payment->load('allocations');
        });
    }

    /**
     * @param  array<int, int>  $taskIds
     * @return Collection<int, CompletedTask>
     */
    private function tasksFor(Customer $customer, string $currency, array $taskIds): Collection
    {
        $tasks = $customer->completedTasks()
            ->with('paymentAllocations')
            ->whereIn('id', $taskIds)
            ->get();

        if ($tasks->count() !== count(array_unique($taskIds))) {
            throw ValidationException::withMessages([
                'completed_task_ids' => 'Choose tasks for this client.',
            ]);
        }

        $mismatched = $tasks->first(fn (CompletedTask $task) => $task->currency !== $currency || $task->value() === null);

        if ($mismatched !== null) {
            throw ValidationException::withMessages([
                'currency' => 'Choose tasks priced in the payment currency.',
            ]);
        }

        return $tasks
            ->sortBy(fn (CompletedTask $task) => sprintf(
                '%s-%010d',
                $task->completed_on?->format('Y-m-d') ?? '9999-12-31',
                $task->id,
            ))
            ->values();
    }

    private function money(mixed $amount): string
    {
        return bcadd((string) $amount, '0', 2);
    }
}
