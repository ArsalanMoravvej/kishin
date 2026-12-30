<?php

namespace App\Domains\Menu\Http\Controllers;

use App\Domains\Menu\Actions\GetAdminMenuAction;
use App\Domains\Menu\Http\Resources\AdminMenuCategoryResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class AdminMenuController extends ParentController
{
    public function __invoke(GetAdminMenuAction $action): JsonResponse
    {
        return AdminMenuCategoryResource::collection($action->handle())
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
