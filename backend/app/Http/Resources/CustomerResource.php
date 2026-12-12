<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'hourly_rate' => $this->hourly_rate,
            'currency' => $this->currency,
            'addresses' => $this->whenLoaded(
                'addresses',
                fn () => AddressResource::collection($this->addresses)->resolve(),
                []
            ),
            'access_token' => $this->access_token,
            'tasks' => $this->whenLoaded(
                'completedTasks',
                fn () => CompletedTaskResource::collection($this->completedTasks)->resolve(),
                []
            ),
            'payments' => PaymentResource::collection(
                $this->relationLoaded('payments') ? $this->payments : collect()
            )->resolve(),
        ];
    }
}
