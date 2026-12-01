<?php

namespace App\Http\Resources;

use App\Models\PaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'paid_on' => $this->paid_on?->toDateString(),
            'allocations' => $this->allocations->map(fn (PaymentAllocation $allocation) => [
                'completed_task_id' => $allocation->completed_task_id,
                'amount' => $allocation->amount,
            ])->values(),
        ];
    }
}
