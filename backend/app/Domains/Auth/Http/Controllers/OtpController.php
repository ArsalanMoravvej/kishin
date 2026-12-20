<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\OtpAction;
use App\Domains\Auth\Data\OtpData;
use App\Domains\Auth\Http\Requests\OtpRequest;
use App\Domains\Auth\Http\Resources\OtpResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

final class OtpController extends ParentController
{
    public function __invoke(OtpRequest $request, OtpAction $action): JsonResponse
    {
        abort_if(Auth::check(), 409, __('auth.already_signed_in'));

        $data = OtpData::from($request->validated());
        $action->handle($data);

        return (new OtpResource($data))->response()->setStatusCode(202)->header('Cache-Control', 'no-store');
    }
}
