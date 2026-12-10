<?php

namespace App\Http\Controllers\CompletedTask;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerAccessRedeemRequest;
use App\Http\Requests\CustomerAccessRequestRequest;
use App\Http\Resources\CustomerAccessResource;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CustomerPortalController extends Controller
{
    public function __construct(private readonly CustomerService $customers) {}

    public function requestLink(CustomerAccessRequestRequest $request): JsonResponse
    {
        $this->customers->requestAccessByEmail($request->validated('email'));

        return $this->success(
            message: 'If that email is on file, a sign-in link is on the way.',
        );
    }

    public function redeem(CustomerAccessRedeemRequest $request): JsonResponse
    {
        $payload = $this->customers->redeemMagicLink(
            $request->validated('uuid'),
            $request->validated('token'),
        );

        return response()->json([
            'data' => $payload,
        ]);
    }

    public function show(Request $request): CustomerAccessResource
    {
        /** @var Customer $customer */
        $customer = $request->user();

        return new CustomerAccessResource($this->customers->portalPayload($customer));
    }

    public function logout(Request $request): Response
    {
        /** @var Customer $customer */
        $customer = $request->user();

        $this->customers->logoutPortal($customer);

        return response()->noContent();
    }
}
