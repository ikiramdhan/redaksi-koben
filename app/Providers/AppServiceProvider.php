<?php

namespace App\Providers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Carbon::setLocale('id');
        \Carbon\CarbonImmutable::setLocale('id');
        if ($this->app->environment('production')) URL::forceScheme('https');
    }
}
