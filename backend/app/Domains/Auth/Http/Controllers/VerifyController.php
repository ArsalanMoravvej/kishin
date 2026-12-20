<?php

namespace App\Domains\Auth\Http\Controllers;

use App\Domains\Auth\Actions\VerifyAction;
use App\Domains\Auth\Data\VerifyData;
use App\Domains\Auth\Http\Requests\VerifyRequest;
use App\Domains\Auth\Http\Resources\VerifyResource;
use App\Domains\Ship\Http\Controllers\ParentController;

final class VerifyController extends ParentController
{
    public function __invoke(VerifyRequest $request, VerifyAction $action): VerifyResource
    {
        $data = VerifyData::from($request->validated());

        return new VerifyResource($action->handle($data));
    }
}
