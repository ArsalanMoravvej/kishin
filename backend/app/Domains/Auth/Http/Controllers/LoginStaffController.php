<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\LoginStaffAction;
use App\Domains\Auth\Data\StaffLoginData;
use App\Domains\Auth\Http\Requests\StaffLoginRequest;
use App\Domains\Auth\Http\Resources\StaffSessionResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class LoginStaffController extends ParentController
{
    public function __invoke(StaffLoginRequest $request, LoginStaffAction $action): JsonResponse
    {
        $action->handle($request->session(), StaffLoginData::from($request->validated()));

        return (new StaffSessionResource(true))->response()->header('Cache-Control', 'private, no-store');
    }
}
