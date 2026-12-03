<?php

namespace App\Providers;

use Illuminate\Support\Facades\Vite;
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
        if ($this->app->runningInConsole()) {
            return;
        }

        $request = $this->app->make('request');
        $isLoopback = in_array($request->server('REMOTE_ADDR'), ['127.0.0.1', '::1'], true);
        $isMobile = $request->header('Sec-CH-UA-Mobile') === '?1'
            || preg_match('/Android|iPhone|iPad|iPod/i', $request->userAgent() ?? '') === 1;

        if (! $this->app->isLocal() || ! $isLoopback || $isMobile) {
            // Vite's loopback dev server is only reachable by the laptop browser.
            Vite::useHotFile(storage_path('framework/vite-build-only.hot'));
        }
    }
}
