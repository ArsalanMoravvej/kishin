<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\VerifyAction;
use App\Domains\Auth\Data\VerifyData;
use App\Domains\Auth\Http\Requests\VerifyRequest;
use App\Domains\Auth\Http\Resources\VerifyResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

final class VerifyController extends ParentController
{
    public function __invoke(VerifyRequest $request, VerifyAction $action): JsonResponse
    {
        abort_if(Auth::check(), 409, __('auth.already_signed_in'));

        $data = VerifyData::from($request->validated());

        $user = $action->handle($data);
        Auth::login($user);

        return (new VerifyResource($user))->response()->setStatusCode(200)->header('Cache-Control', 'no-store');
    }
}
