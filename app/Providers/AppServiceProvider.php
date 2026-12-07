<?php

namespace App\Providers;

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
        // Built CSS/JS always come from the current origin, whether local, ngrok or the final domain.
        \Illuminate\Support\Facades\Vite::createAssetPathsUsing(fn (string $path, ?bool $secure = null) => '/'.ltrim($path, '/'));
        \Illuminate\Support\Facades\RateLimiter::for('portal-login', function (\Illuminate\Http\Request $request) {
            $username = $request->input('username');
            $key = hash('sha256', \Illuminate\Support\Str::lower(is_string($username) ? $username : '').'|'.$request->ip());
            return [\Illuminate\Cache\RateLimiting\Limit::perMinute(5)->by($key), \Illuminate\Cache\RateLimiting\Limit::perMinute(25)->by($request->ip())];
        });
    }
}
