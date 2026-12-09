<?php

return [

    /*
    | Base URL of the Mixality app (without trailing slash and without /api/...).
    */
    'url' => env('MIXALITY_REPORTER_URL', 'https://app.mixality.sk'),

    /*
    | Public identifier of the site key (mxk_...). Sent in the X-Mixality-Key header.
    */
    'key' => env('MIXALITY_REPORTER_KEY'),

    /*
    | Secret of the site key (64 hex chars). Server side only, used just for signing.
    | Never put it into views, JS, logs or responses.
    */
    'secret' => env('MIXALITY_REPORTER_SECRET'),

    /*
    | Middleware of the package routes. The "can:<gate>" middleware is always added by the package.
    */
    'middleware' => ['web', 'auth'],

    /*
    | URL prefix of the package routes.
    */
    'prefix' => 'mixality-reporter',

    /*
    | Name of the gate that decides who may report. The site defines it itself
    | (Gate::define('mixality-report', ...)); without a definition nobody can report.
    */
    'gate' => 'mixality-report',

    /*
    | Gate of people who see ALL reports of the site (owner, admins) and may answer them. Without a definition
    | everybody sees only their own reports.
    */
    'gate_all' => 'mixality-report-all',

    /*
    | Connection timeout and total timeout in seconds (max 10).
    */
    'timeout' => 10,

    /*
    | Locale of the package texts (lang/sk). Independent of the locale of the site.
    */
    'locale' => 'sk',

    /*
    | Time zone of the dates in "My reports", e.g. 'Europe/Bratislava'. null = app.timezone of the site
    | (set it when the site runs in UTC and shows local time itself).
    */
    'timezone' => null,

    /*
    | Version of the site sent with a report. Without a value the short hash from .git/HEAD is used
    | (when the site has a .git folder), otherwise the version is left out.
    */
    'app_version' => env('APP_VERSION'),

    /*
    | Role of the reporter sent with a report: name of an invokable class with
    | __invoke(Illuminate\Contracts\Auth\Authenticatable $user): ?string. Not a closure (config:cache).
    | null = the role is not sent.
    */
    'role' => null,

    /*
    | Enables the "My reports" page (GET <prefix>/moje).
    */
    'my_reports' => false,

    /*
    | Errors of the site (exceptions with status 500) go to the Mixality app, at most once per 10 minutes per error,
    | after the response. Only class, shortened message, file:line and URL path; never form data.
    */
    'errors' => env('MIXALITY_REPORTER_ERRORS', true),

];
