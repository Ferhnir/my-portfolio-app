<?php

namespace App\Http\Controllers\CompletedTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerStoreRequest;
use App\Http\Requests\CustomerUpdateRequest;
use App\Http\Resources\CustomerAccessResource;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Customer::class);

        return CustomerResource::collection($this->customers->list());
    }

    public function store(CustomerStoreRequest $request): CustomerResource
    {
        $this->authorize('create', Customer::class);

        return new CustomerResource($this->customers->create($request->validated()));
    }

    public function update(CustomerUpdateRequest $request, Customer $customer): CustomerResource
    {
        $this->authorize('update', $customer);

        return new CustomerResource($this->customers->update($customer, $request->validated()));
    }

    public function destroy(Customer $customer): Response
    {
        $this->authorize('delete', $customer);

        $this->customers->delete($customer);

        return response()->noContent();
    }

    public function rotate(Customer $customer): CustomerResource
    {
        $this->authorize('update', $customer);

        return new CustomerResource($this->customers->rotateAccess($customer));
    }

    public function send(Customer $customer): JsonResponse
    {
        $this->authorize('update', $customer);

        $this->customers->sendAccess($customer);

        return $this->success(message: 'The link was sent.');
    }

    public function access(string $token): CustomerAccessResource
    {
        $customer = $this->customers->findByToken($token);

        abort_if($customer === null, 404);

        return new CustomerAccessResource($customer);
    }
}
