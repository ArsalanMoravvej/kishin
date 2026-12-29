<?php

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Actions\ListPromoCodesAction;
use App\Domains\Cart\Http\Resources\AdminPromoCodeResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class ListPromoCodesController extends ParentController
{
    public function __invoke(Request $request, ListPromoCodesAction $action): JsonResponse
    {
        abort_if($request->user() === null, 401, __('auth.unauthenticated'));
        Gate::authorize('manage-menu');

        return AdminPromoCodeResource::collection($action->handle())
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
