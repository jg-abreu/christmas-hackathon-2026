<?php

namespace App\Providers;

use App\Support\Checklist;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Checklist::class, fn () => Checklist::fromConfig(config('checklist')));
    }

    public function boot(): void
    {
        // On HostGator the request reaches Apache over plain HTTP behind the
        // HTTPS edge, so Laravel would build http:// links. Production is
        // always served over HTTPS, so say so instead of trusting proxy headers.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        // Only the proxies listed in TRUSTED_PROXIES may tell us the visitor's IP.
        $proxies = config('app.trusted_proxies');
        if ($proxies !== []) {
            TrustProxies::at($proxies);
            TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR);
        }

        RateLimiter::for('audits', fn (Request $request) => Limit::perHour(config('app.limits.audits_per_hour'))
            ->by(self::visitor($request))
            ->response(fn () => response()->view('errors.429', [], 429)));
        RateLimiter::for('writes', fn (Request $request) => Limit::perMinute(config('app.limits.writes_per_minute'))
            ->by(self::visitor($request))
            ->response(fn () => response()->view('errors.429', [], 429)));
        RateLimiter::for('streets', fn (Request $request) => Limit::perMinute(config('app.limits.street_searches_per_minute'))
            ->by(self::visitor($request))
            ->response(fn () => response()->json(['streets' => []], 429)));
    }

    /** A keyed hash of the IP: the limiter can count it, but nobody can read the IP back. */
    private static function visitor(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }
}
