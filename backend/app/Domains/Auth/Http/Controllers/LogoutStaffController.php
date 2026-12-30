<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\LogoutStaffAction;
use App\Domains\Auth\Http\Resources\StaffSessionResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class LogoutStaffController extends ParentController
{
    public function __invoke(Request $request, LogoutStaffAction $action): JsonResponse
    {
        $action->handle($request->session());

        return (new StaffSessionResource(false))->response()->header('Cache-Control', 'private, no-store');
    }
}
