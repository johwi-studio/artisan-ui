<?php

namespace JohwiStudio\ArtisanUi\Http\Middleware;

use JohwiStudio\ArtisanUi\ArtisanUi;
use Closure;
use Illuminate\Http\Request;

class Authorize
{
    public function handle(Request $request, Closure $next)
    {
        if (! ArtisanUi::check($request)) {
            abort(403, 'You are not allowed to access Artisan UI.');
        }

        return $next($request);
    }
}
