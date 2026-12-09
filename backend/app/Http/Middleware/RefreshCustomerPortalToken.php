<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class RefreshCustomerPortalToken
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken && $token->expires_at !== null) {
            $slideHours = (int) config('customer_access.sanctum_slide_hours');
            $ttlHours = (int) config('customer_access.sanctum_ttl_hours');
            $hardMaxDays = (int) config('customer_access.sanctum_hard_max_days');
            $hardMax = $token->created_at->copy()->addDays($hardMaxDays);

            if ($token->expires_at->lessThanOrEqualTo(now()->addHours($slideHours))) {
                $newExpiry = now()->addHours($ttlHours);

                if ($newExpiry->greaterThan($hardMax)) {
                    $newExpiry = $hardMax->copy();
                }

                if ($newExpiry->isFuture() && $newExpiry->greaterThan($token->expires_at)) {
                    $token->forceFill(['expires_at' => $newExpiry])->save();
                }
            }
        }

        return $next($request);
    }
}
