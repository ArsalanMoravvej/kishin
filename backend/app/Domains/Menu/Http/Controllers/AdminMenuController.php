<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\GetAdminMenuAction;
use App\Domains\Menu\Http\Resources\AdminMenuCategoryResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AdminMenuController extends ParentController
{
    public function __invoke(Request $request, GetAdminMenuAction $action): JsonResponse
    {
        abort_if($request->user() === null, 401, __('auth.unauthenticated'));
        Gate::authorize('manage-menu');

        return AdminMenuCategoryResource::collection($action->handle())
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
