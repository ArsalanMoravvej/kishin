<?php

namespace App\Domains\Auth\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RestrictCatalogApi
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('kishin.catalog_only')) {
            abort_unless($request->routeIs('menu.*', 'admin.menu.*', 'admin.session.*'), 404);
        } else {
            abort_if($request->routeIs('admin.session.*'), 404);
        }

        return $next($request);
    }
}
