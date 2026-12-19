<?php

namespace App\Providers;

use App\Support\Checklist;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Checklist::class, fn () => Checklist::fromConfig(config('checklist')));
    }

    public function boot(): void
    {
        //
    }
}
