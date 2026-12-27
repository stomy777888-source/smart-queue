<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Guessing a password: five tries a minute. The email is part of the key,
        // because everyone in the hospital can share one internet address.
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)
            ->by($request->input('email').'|'.$request->ip()));
    }
}
