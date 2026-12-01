<?php

namespace App\Http\Resources;

use App\Models\CompletedTask;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerAccessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'tasks' => $this->completedTasks->map(fn (CompletedTask $task) => [
                'title' => $task->title,
                'notes' => $task->notes,
                'minutes' => $task->minutes,
                'completed_on' => $task->completed_on?->toDateString(),
            ])->values(),
        ];
    }
}
