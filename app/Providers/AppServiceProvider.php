<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Foundation\DevCommands;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        $this->configureRateLimiting();
        $this->configureGates();
        $this->configureHttps();
        $this->configureNavigation();

        DevCommands::withoutVendorCommands();
        DevCommands::withoutDefaultCommands();

        DevCommands::artisan('serve', 'server');

        // Mail is queued, so without a worker running beside the server a
        // confirmation would sit in the jobs table and never be sent.
        DevCommands::artisan('queue:listen --tries=1 --timeout=0', 'queue');
        DevCommands::node('dev', 'vite');
    }

    /**
     * Behind a hosting proxy, trust its forwarded headers so HTTPS is
     * detected; and generate https:// links (emails included) when forced.
     */
    // private function configureHttps(): void
    // {
    //     if ($proxies = config('lekobosi.security.trusted_proxies')) {
    //         TrustProxies::at($proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
    //     }

    //     if (config('lekobosi.security.force_https')) {
    //         URL::forceScheme('https');
    //     }
    // }

    private function configureHttps(): void
{
    if (app()->environment('production')) {
        URL::forceScheme('https');
    }

    TrustProxies::at('*');
}

    /**
     * Give the back-office navigation the count of new booking requests for
     * the badge beside "Bookings". Customers never trigger the query.
     */
    private function configureNavigation(): void
    {
        View::composer('layouts.navigation', function (ViewContract $view): void {
            $user = Auth::user();

            $view->with('newBookingRequests', $user instanceof User && $user->isBackOffice() ? Booking::query()->newRequests()->count() : 0);
        });
    }

    /**
     * Abilities that aren't about a single model (spec §6.5).
     */
    private function configureGates(): void
    {
        Gate::define('view-reports', fn (User $user) => $user->isBackOffice());
        Gate::define('export-reports', fn (User $user) => $user->hasRole(UserRole::Admin));
    }

    /**
     * Named limiters give each public endpoint its own bucket. Plain
     * `throttle:N,M` keys only on the visitor, so every throttled route would
     * otherwise share one counter.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('bookings', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('availability', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));

        RateLimiter::for('registrations', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        RateLimiter::for('password-links', fn (Request $request) => Limit::perMinute(6)->by((string) $request->user()?->id));

        // Only lookups count, so opening the empty track page is never blocked.
        // Ten per minute makes guessing references impractical.
        RateLimiter::for('tracking', fn (Request $request) => $request->filled('reference')
            ? Limit::perMinute(10)->by($request->ip())
            : Limit::none());
    }
}
