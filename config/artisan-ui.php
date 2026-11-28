<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Enable Artisan UI
    |--------------------------------------------------------------------------
    |
    | When disabled, no routes are registered at all. By default the UI is only
    | enabled for the "local" environment. Set ARTISAN_UI_ENABLED=true to
    | turn it on elsewhere (and lock it down with the access rules below).
    |
    */

    'enabled' => env('ARTISAN_UI_ENABLED', env('APP_ENV', 'production') === 'local'),

    /*
    |--------------------------------------------------------------------------
    | Route Settings
    |--------------------------------------------------------------------------
    |
    | "path" is the URI the UI is served from, e.g. https://your-app.test/artisan-ui
    | "domain" lets you serve it from a sub-domain (null = any domain).
    | "middleware" is applied to every Artisan UI route. Keep "web" so sessions
    | and CSRF protection work; add "auth" (or your own) to require login.
    |
    */

    'path' => env('ARTISAN_UI_PATH', 'artisan-ui'),

    'domain' => env('ARTISAN_UI_DOMAIN'),

    'middleware' => ['web'],

    /*
    |--------------------------------------------------------------------------
    | Access Control
    |--------------------------------------------------------------------------
    |
    | Every request must pass ALL of these checks:
    |
    | - environments: the app environment must be one of these ([] = any).
    | - ips:          the client IP must match one of these IPs / CIDR ranges
    |                 ([] = any).
    | - gate:         if a gate with this name is defined (Gate::define), the
    |                 current user must pass it. If it is NOT defined, access is
    |                 only granted when the app runs in the "local" environment.
    |
    | You can replace all of this with your own logic:
    |   JohwiStudio\ArtisanUi\ArtisanUi::auth(fn ($request) => $request->user()?->isAdmin());
    |
    */

    'access' => [
        'environments' => ['local'],
        'ips' => [],
        'gate' => 'viewArtisanUi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Command Filtering
    |--------------------------------------------------------------------------
    |
    | Patterns support "*" wildcards (e.g. "make:*").
    |
    | - only:      if not empty, ONLY matching commands are shown and runnable.
    | - exclude:   matching commands are never shown nor runnable. The defaults
    |              are long-running or interactive commands that make no sense
    |              in a web request.
    | - dangerous: matching commands require an extra confirmation. The server
    |              rejects them unless the request confirms it too.
    |
    */

    'commands' => [
        'only' => [],

        'exclude' => [
            'tinker',
            'serve',
            'dev',
            'docs',
            'install:*',
            'db',
            'help',
            'completion',
            'queue:work',
            'queue:listen',
            'schedule:work',
            'schedule:test',
            'horizon',
            'horizon:work',
            'horizon:supervisor',
            'reverb:start',
            'octane:start',
            'octane:frankenphp',
            'octane:roadrunner',
            'octane:swoole',
            'pail',
            'artisan-ui:*',
        ],

        'dangerous' => [
            'migrate',
            'migrate:fresh',
            'migrate:refresh',
            'migrate:reset',
            'migrate:rollback',
            'db:wipe',
            'db:seed',
            'down',
            'key:generate',
            'queue:clear',
            'queue:flush',
            'storage:unlink',
            'env:encrypt',
            'env:decrypt',
            'config:cache',
            'vendor:publish',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Command Groups
    |--------------------------------------------------------------------------
    |
    | Commands are grouped by purpose. The first group with a matching pattern
    | wins. Commands that match no group fall back to their namespace
    | ("ide-helper:models" -> "Ide-helper") when "fallback_to_namespace" is
    | true, otherwise they are placed in the "fallback_group".
    |
    */

    'groups' => [
        'Application' => ['about', 'env', 'list', 'inspire', 'down', 'up', 'key:*', 'env:*'],
        'Cache & Optimization' => ['optimize', 'optimize:*', 'cache:*', 'config:*', 'route:*', 'view:*', 'event:*', 'clear-compiled', 'icons:*', 'filament:cache*', 'filament:optimize*'],
        'Database' => ['migrate', 'migrate:*', 'db:*', 'schema:*', 'model:*'],
        'Code Generation' => ['make:*', 'stub:*'],
        'Queue & Jobs' => ['queue:*', 'horizon:*', 'batch:*'],
        'Scheduling' => ['schedule:*'],
        'Storage & Assets' => ['storage:*', 'vendor:*', 'lang:*'],
        'Authentication' => ['auth:*', 'passport:*', 'sanctum:*'],
        'Broadcasting' => ['channel:*', 'reverb:*'],
        'Testing' => ['test', 'dusk', 'dusk:*'],
    ],

    'fallback_to_namespace' => true,

    'fallback_group' => 'Other',

    /*
    |--------------------------------------------------------------------------
    | Execution
    |--------------------------------------------------------------------------
    |
    | time_limit: max execution time (seconds) for a single command run.
    |             0 = no limit, null = keep PHP's current setting.
    | log:        write an audit log entry each time a command is executed.
    |             channel = null uses your default log channel.
    |             redact = option/argument name patterns whose values are
    |             replaced with "********" in the log.
    |
    */

    'time_limit' => 300,

    'log' => [
        'enabled' => true,
        'channel' => null,
        'redact' => ['*key*', '*password*', '*secret*', '*token*'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Appearance
    |--------------------------------------------------------------------------
    */

    'title' => 'Artisan UI',

];
