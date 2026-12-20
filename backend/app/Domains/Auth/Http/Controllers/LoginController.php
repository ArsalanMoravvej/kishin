<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\LoginAction;
use App\Domains\Auth\Data\LoginData;
use App\Domains\Auth\Http\Requests\LoginRequest;
use App\Domains\Auth\Http\Resources\LoginResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

final class LoginController extends ParentController
{
    public function __invoke(LoginRequest $request, LoginAction $action): JsonResponse
    {
        abort_if(Auth::check(), 409, __('auth.already_signed_in'));

        $data = LoginData::from($request->validated());
        $user = $action->handle($data);

        if ($user !== null) {
            Auth::login($user);
        }

        return (new LoginResource($data->phone, $user !== null))
            ->response()
            ->setStatusCode($user === null ? 202 : 200)
            ->header('Cache-Control', 'no-store');
    }
}
