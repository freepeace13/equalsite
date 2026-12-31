<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(
            fn (): ?Password => app()->isProduction()
                ? Password::min(12)
                    ->mixedCase()
                    ->letters()
                    ->numbers()
                    ->symbols()
                    ->uncompromised()
                : null,
        );
    }

    /**
     * Configure rate limiting.
     *
     * This throttles raw submission volume on POST /audit — independent of,
     * and in addition to, the same-site re-scan business rule enforced in
     * CreateAudit::assertRescanAllowed(). It knows nothing about
     * domains, only a rolling per-minute window keyed by user id.
     *
     * The "1 in-flight audit per account" policy check
     * (AuditPolicy::create()) already gates real infrastructure load, so this
     * limiter's only job is to stop someone hammering the submit button/form
     * endpoint.
     *
     * ->after() defers the hit until the response is known instead of
     * charging it up front. AuditCreateRequest's validation/authorization
     * runs during controller dispatch, after this middleware would normally
     * already have consumed an attempt — so without ->after(), a mistyped
     * URL or a denied domain (e.g. the "1 in-flight audit" cap) burns quota
     * before CreateAudit ever runs. Laravel's route-level pipeline renders
     * the resulting ValidationException/AuthorizationException into a
     * response (a redirect with flashed `errors`, or a 403) rather than
     * letting it propagate as a thrown exception, so we can't detect those
     * cases by catching an exception here — only by inspecting the
     * response: anything other than a clean, error-free redirect is treated
     * as never having reached CreateAudit and doesn't count.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('audit-submission', function (Request $request) {
            return Limit::perMinute(5)
                ->by($request->user()->id)
                ->after(fn ($response) => $response->getStatusCode() < 400 && blank(session('errors')));
        });

        RateLimiter::for('contact-form', function (Request $request) {
            return Limit::perMinute(3)->by($request->user()?->id ?: $request->ip());
        });
    }
}
