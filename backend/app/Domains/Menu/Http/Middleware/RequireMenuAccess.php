<?php

namespace App\Domains\Menu\Http\Middleware;

use App\Domains\Auth\Services\StaffMenuSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

final class RequireMenuAccess
{
    public function __construct(private readonly StaffMenuSession $staffSession) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (config('kishin.catalog_only')) {
            abort_unless($this->staffSession->authenticated($request->session()), 401, __('auth.unauthenticated'));
        } else {
            abort_if($request->user() === null, 401, __('auth.unauthenticated'));
            Gate::authorize('manage-menu');
        }

        return $next($request);
    }
}
