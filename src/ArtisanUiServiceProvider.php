<?php

namespace JohwiStudio\ArtisanUi;

use JohwiStudio\ArtisanUi\Http\Middleware\Authorize;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ArtisanUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/artisan-ui.php', 'artisan-ui');

        $this->app->singleton(CommandRegistry::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'artisan-ui');

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/artisan-ui.php' => config_path('artisan-ui.php'),
            ], 'artisan-ui-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/artisan-ui'),
            ], 'artisan-ui-views');
        }

        $this->registerRoutes();
    }

    protected function registerRoutes(): void
    {
        if (! config('artisan-ui.enabled')) {
            return;
        }

        if ($this->app instanceof \Illuminate\Foundation\Application && $this->app->routesAreCached()) {
            return;
        }

        Route::group([
            'domain' => config('artisan-ui.domain'),
            'prefix' => trim((string) config('artisan-ui.path', 'artisan-ui'), '/'),
            'middleware' => array_merge((array) config('artisan-ui.middleware', ['web']), [Authorize::class]),
        ], function () {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        });
    }
}
