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
        $this->app->singleton(\App\Services\TemplateLibrary::class);
        $this->app->singleton(\App\Services\AiService::class);
        $this->app->singleton(\App\Services\MemeGenerator::class);
        $this->app->singleton(\App\Services\RateLimiter::class);
        $this->app->singleton(\App\Services\SessionManager::class);
        $this->app->singleton(\App\Services\AnalyticsLogger::class);
        $this->app->singleton(\App\Services\ShareService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
