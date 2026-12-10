<?php

namespace App\Providers;

use App\Exceptions\ApiException;
use App\Models\CaseStudy;
use App\Models\CaseStudySection;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'user' => User::class,
            'customer' => Customer::class,
            'case_study' => CaseStudy::class,
            'case_study_section' => CaseStudySection::class,
        ]);

        RateLimiter::for('contact-messages', function (Request $request) {
            $minutes = (int) config('contact.per_minutes');
            $limits = [
                $this->contactLimit($minutes)->by('ip:'.$request->ip()),
            ];

            $email = Str::lower(trim((string) $request->input('email')));

            if ($email !== '') {
                $limits[] = $this->contactLimit($minutes)->by('email:'.$email);
            }

            return $limits;
        });

        RateLimiter::for('customer-access-request', function (Request $request) {
            $email = Str::lower(trim((string) $request->input('email')));

            return [
                Limit::perMinute(5)->by('ip:'.$request->ip()),
                Limit::perMinute(3)->by('email:'.($email !== '' ? $email : $request->ip())),
            ];
        });

        RateLimiter::for('customer-access-redeem', function (Request $request) {
            return Limit::perMinute(20)->by('ip:'.$request->ip());
        });

        RateLimiter::for('customer-portal', function (Request $request) {
            return Limit::perMinute(180)->by('token:'.($request->user()?->id ?? $request->ip()));
        });
    }

    private function contactLimit(int $minutes): Limit
    {
        return Limit::perMinutes($minutes, 1)->response(function () {
            return ApiException::response(
                message: 'Too many messages. Try again in a few minutes.',
                status: Response::HTTP_TOO_MANY_REQUESTS,
            );
        });
    }
}
