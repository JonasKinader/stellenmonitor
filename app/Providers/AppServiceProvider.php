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
        $this->app->tag([
            \App\JobSources\ArbeitsagenturSource::class,
            \App\JobSources\ArbeitnowSource::class,
        ], 'job-sources');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Database\Eloquent\Model::preventSilentlyDiscardingAttributes(! app()->isProduction());
    }
}
