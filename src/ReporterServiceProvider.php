<?php

namespace Mixality\Reporter;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Mixality\Reporter\Context\ContextBuilder;
use Mixality\Reporter\Context\ErrorLog;
use Mixality\Reporter\Http\Controllers\ReportController;
use Mixality\Reporter\Http\Controllers\WindowController;
use Mixality\Reporter\Support\Client;
use Mixality\Reporter\Support\ErrorReporter;
use Mixality\Reporter\Support\MyReports;
use Throwable;

class ReporterServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/mixality-reporter.php', 'mixality-reporter');
        $this->app->singleton(Client::class);
        $this->app->singleton(MyReports::class);
        $this->app->singleton(ContextBuilder::class);
        $this->app->singleton(ErrorReporter::class);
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
        $this->registerErrorLog();
    }

    /**
     * Remembers the last exceptions of the logged-in user (class, file, line, time) for the report context.
     * The callback returns nothing, so the normal logging of the site goes on.
     */
    private function registerErrorLog(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function ($handler) {
            if (method_exists($handler, 'reportable')) {
                $handler->reportable(function (Throwable $e) {
                    ErrorLog::record($e);
                    // errors of the site also go to the Mixality app (config "errors")
                    app(ErrorReporter::class)->capture($e);
                });
            }
        });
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

                Route::controller(WindowController::class)->group(function () {
                    Route::get('/okno', 'home')->name('mixality-reporter.home');
                    Route::get('/rozhovor', 'chat')->name('mixality-reporter.chat');
                    Route::post('/rozhovor', 'say')->name('mixality-reporter.say');
                    Route::post('/zavolat', 'callback')->name('mixality-reporter.callback');
                    Route::post('/poradie', 'order')->name('mixality-reporter.order');
                    Route::get('/zmluva', 'agreement')->name('mixality-reporter.agreement');
                    Route::get('/novinka/{id}', 'newsImage')->where('id', '[0-9]{1,18}')->name('mixality-reporter.news-image');
                    Route::get('/subor/{name}', 'file')->where('name', '[a-z0-9.-]{1,40}')->name('mixality-reporter.file');
                });

                if (config('mixality-reporter.my_reports')) {
                    Route::get('/moje', [ReportController::class, 'index'])->name('mixality-reporter.index');
                    Route::get('/moje/data', [ReportController::class, 'data'])->name('mixality-reporter.data');
                    Route::post('/moje/seen', [ReportController::class, 'seen'])->name('mixality-reporter.seen');
                    Route::get('/moje/{ref}', [ReportController::class, 'detail'])->where('ref', '[0-9a-f]{32}')->name('mixality-reporter.detail');
                    Route::post('/akcia/{ref}', [ReportController::class, 'action'])->where('ref', '[0-9a-f]{32}')->name('mixality-reporter.action');
                    Route::get('/obrazok/{ref}/{id}', [ReportController::class, 'image'])
                        ->where(['ref' => '[0-9a-f]{32}', 'id' => '[A-Za-z0-9_-]{1,40}'])->name('mixality-reporter.image');
                }
            });
    }
}
