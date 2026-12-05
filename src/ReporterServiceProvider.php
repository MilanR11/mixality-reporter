<?php

namespace Mixality\Reporter;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Mixality\Reporter\Http\Controllers\ReportController;
use Mixality\Reporter\Support\Client;

class ReporterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mixality-reporter.php', 'mixality-reporter');
        $this->app->singleton(Client::class);
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'mixality-reporter');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'mixality-reporter');
        Blade::componentNamespace('Mixality\\Reporter\\View\\Components', 'mixality-reporter');

        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/mixality-reporter.php' => config_path('mixality-reporter.php')], 'mixality-reporter-config');
            $this->publishes([__DIR__.'/../lang' => $this->app->langPath('vendor/mixality-reporter')], 'mixality-reporter-lang');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/mixality-reporter')], 'mixality-reporter-views');
        }

        $this->registerRoutes();
    }

    private function registerRoutes(): void
    {
        if ($this->app->routesAreCached()) {
            return;
        }

        $gate = (string) config('mixality-reporter.gate', 'mixality-report');

        // "can:<gate>" is always appended, so the site cannot drop it through the config.
        Route::middleware([...(array) config('mixality-reporter.middleware', ['web', 'auth']), 'can:'.$gate])
            ->prefix((string) config('mixality-reporter.prefix', 'mixality-reporter'))
            ->group(function () {
                Route::post('/', [ReportController::class, 'store'])->name('mixality-reporter.store');

                if (config('mixality-reporter.my_reports')) {
                    Route::get('/moje', [ReportController::class, 'index'])->name('mixality-reporter.index');
                }
            });
    }
}
