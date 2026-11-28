<?php

namespace JohwiStudio\ArtisanUi;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\IpUtils;

class ArtisanUi
{
    /**
     * Custom authorization callback that overrides the configured access rules.
     */
    protected static ?Closure $authUsing = null;

    /**
     * Register a callback that decides who may use Artisan UI.
     *
     * Example (in AppServiceProvider::boot):
     *   ArtisanUi::auth(fn (Request $request) => $request->user()?->is_admin);
     */
    public static function auth(?Closure $callback): void
    {
        static::$authUsing = $callback;
    }

    /**
     * Determine whether the given request may access Artisan UI.
     */
    public static function check(Request $request): bool
    {
        if (static::$authUsing) {
            return (bool) call_user_func(static::$authUsing, $request);
        }

        $access = config('artisan-ui.access', []);

        $environments = (array) ($access['environments'] ?? []);
        if ($environments !== [] && ! app()->environment($environments)) {
            return false;
        }

        $ips = (array) ($access['ips'] ?? []);
        if ($ips !== [] && ! IpUtils::checkIp((string) $request->ip(), $ips)) {
            return false;
        }

        $gate = $access['gate'] ?? null;
        if ($gate && Gate::has($gate)) {
            return Gate::forUser($request->user())->allows($gate);
        }

        // No gate defined: only allow on local machines.
        return app()->environment('local');
    }
}
