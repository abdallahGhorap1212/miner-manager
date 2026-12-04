<?php

namespace App\Providers;

use App\Data\MinerData;
use App\Policies\MinerPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Gate::policy(MinerData::class, MinerPolicy::class);

        RateLimiter::for('pool-updates', function (Request $request): Limit {
            return Limit::perMinute(10)->by('pool-updates:'.($request->user()?->id ?? $request->ip()));
        });

        RateLimiter::for('avatar-uploads', function (Request $request): Limit {
            return Limit::perMinute(5)->by('avatar-uploads:'.($request->user()?->id ?? $request->ip()));
        });
    }
}
