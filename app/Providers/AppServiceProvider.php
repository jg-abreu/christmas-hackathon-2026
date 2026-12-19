<?php

namespace App\Providers;

use App\Support\Checklist;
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
    }
}
