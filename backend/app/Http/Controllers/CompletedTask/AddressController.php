<?php

namespace App\Http\Controllers\CompletedTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressStoreRequest;
use App\Http\Requests\AddressUpdateRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AddressController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function index(Customer $customer): AnonymousResourceCollection
    {
        $this->authorize('view', $customer);

        return AddressResource::collection($this->customers->listAddresses($customer));
    }

    public function store(AddressStoreRequest $request, Customer $customer): AddressResource
    {
        $this->authorize('update', $customer);

        return new AddressResource($this->customers->addAddress($customer, $request->validated()));
    }

    public function update(AddressUpdateRequest $request, Customer $customer, Address $address): AddressResource
    {
        $this->authorize('update', $customer);

        return new AddressResource($this->customers->updateAddress($address, $request->validated()));
    }

    public function destroy(Customer $customer, Address $address): Response
    {
        $this->authorize('update', $customer);

        $this->customers->deleteAddress($customer, $address);

        return response()->noContent();
    }
}
