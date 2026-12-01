<?php

namespace App\Http\Controllers\CompletedTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompletedTaskRequest;
use App\Http\Resources\CompletedTaskResource;
use App\Models\CompletedTask;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Response;

class CompletedTaskController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function store(CompletedTaskRequest $request, Customer $customer): CompletedTaskResource
    {
        $this->authorize('create', CompletedTask::class);

        return new CompletedTaskResource($this->customers->addTask($customer, $request->validated()));
    }

    public function update(CompletedTaskRequest $request, Customer $customer, CompletedTask $completedTask): CompletedTaskResource
    {
        $this->authorize('update', $completedTask);

        return new CompletedTaskResource($this->customers->updateTask($completedTask, $request->validated()));
    }

    public function destroy(Customer $customer, CompletedTask $completedTask): Response
    {
        $this->authorize('delete', $completedTask);

        $this->customers->deleteTask($completedTask);

        return response()->noContent();
    }
}
