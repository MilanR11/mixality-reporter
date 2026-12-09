<?php

namespace Mixality\Reporter\Tests;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;
use Mixality\Reporter\ReporterServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    public const SECRET = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

    public const KEY = 'mxk_testkey';

    protected function getPackageProviders($app): array
    {
        return [ReporterServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('mixality-reporter.url', 'https://app.test');
        $app['config']->set('mixality-reporter.key', self::KEY);
        $app['config']->set('mixality-reporter.secret', self::SECRET);
        // sending errors of the site has its own test (ErrorReporterTest); elsewhere it would add HTTP calls
        $app['config']->set('mixality-reporter.errors', false);
    }

    protected function reporterUser(string $email = 'jana@firma.sk', string $name = 'Jana Nováková'): Authenticatable
    {
        $user = new class extends User
        {
            protected $guarded = [];
        };
        $user->forceFill(['name' => $name, 'email' => $email]);

        return $user;
    }

    protected function allowReporting(): void
    {
        Gate::define('mixality-report', fn ($user = null) => $user !== null);
    }
}
