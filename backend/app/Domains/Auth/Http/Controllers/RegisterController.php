<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\RegisterAction;
use App\Domains\Auth\Data\RegisterData;
use App\Domains\Auth\Http\Requests\RegisterRequest;
use App\Domains\Auth\Http\Resources\RegisterResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class RegisterController extends ParentController
{
    public function __invoke(RegisterRequest $request, RegisterAction $action): JsonResponse
    {
        $data = RegisterData::from($request->validated());
        $action->handle($data);

        return (new RegisterResource($data))->response()->setStatusCode(202);
    }
}
