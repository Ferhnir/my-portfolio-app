<?php

namespace App\Http\Controllers\CompletedTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\PaymentStoreRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\PaymentService;

class PaymentController extends Controller
{
    public function __construct(private readonly PaymentService $payments) {}

    public function store(PaymentStoreRequest $request, Customer $customer): PaymentResource
    {
        $this->authorize('create', Payment::class);

        return new PaymentResource($this->payments->record($customer, $request->validated()));
    }
}
