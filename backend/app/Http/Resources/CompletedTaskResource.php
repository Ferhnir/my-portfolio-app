<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompletedTaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'notes' => $this->notes,
            'minutes' => $this->minutes,
            'hourly_rate' => $this->hourly_rate,
            'currency' => $this->currency,
            'is_complete' => $this->is_complete,
            'value' => $this->value(),
            'paid' => $this->paidAmount(),
            'status' => $this->paymentStatus(),
            'completed_on' => $this->completed_on?->toDateString(),
        ];
    }
}
