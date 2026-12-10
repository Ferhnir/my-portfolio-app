<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureCustomerPortalToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();
        $ability = (string) config('customer_access.token_ability');

        abort_unless(
            $user instanceof Customer
            && $token !== null
            && $token->can($ability),
            401,
        );

        return $next($request);
    }
}
