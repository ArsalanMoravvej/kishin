<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\GetStaffSessionAction;
use App\Domains\Auth\Http\Resources\StaffSessionResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class GetStaffSessionController extends ParentController
{
    public function __invoke(Request $request, GetStaffSessionAction $action): JsonResponse
    {
        return (new StaffSessionResource($action->handle($request->session())))
            ->response()->header('Cache-Control', 'private, no-store');
    }
}
