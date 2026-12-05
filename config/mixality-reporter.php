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
    | Connection timeout and total timeout in seconds (max 10).
    */
    'timeout' => 10,

    /*
    | Locale of the package texts (lang/sk). Independent of the locale of the site.
    */
    'locale' => 'sk',

    /*
    | Enables the "My reports" page (GET <prefix>/moje).
    */
    'my_reports' => false,

];
