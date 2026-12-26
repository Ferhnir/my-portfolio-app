<?php

namespace App\Http\Resources;

use App\Models\CompletedTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

class CustomerAccessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'balances' => $this->openBalances(),
            'tasks' => $this->completedTasks->map(fn (CompletedTask $task) => [
                'title' => $task->title,
                'description' => $task->description,
                'minutes' => $task->minutes,
                'is_complete' => $task->is_complete,
                'status' => $task->paymentStatus(),
                'completed_on' => $task->completed_on?->toDateString(),
            ])->values(),
        ];
    }

    /**
     * @return list<array{currency: string, open: string}>
     */
    private function openBalances(): array
    {
        /** @var Collection<string, string> $totals */
        $totals = $this->completedTasks->reduce(
            function (Collection $carry, CompletedTask $task) {
                $value = $task->value();
                $currency = $task->currency;

                if ($value === null || $currency === null || $currency === '') {
                    return $carry;
                }

                $open = bcsub($value, $task->paidAmount(), 2);

                if (bccomp($open, '0.00', 2) !== 1) {
                    return $carry;
                }

                $carry[$currency] = bcadd($carry->get($currency, '0.00'), $open, 2);

                return $carry;
            },
            collect(),
        );

        return $totals
            ->map(fn (string $open, string $currency) => [
                'currency' => $currency,
                'open' => $open,
            ])
            ->values()
            ->all();
    }
}
