<?php

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Actions\ValidateCartAction;
use App\Domains\Cart\Data\CartData;
use App\Domains\Cart\Http\Requests\ValidateCartRequest;
use App\Domains\Cart\Http\Resources\CartResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class ValidateCartController extends ParentController
{
    public function __invoke(ValidateCartRequest $request, ValidateCartAction $action): JsonResponse
    {
        return (new CartResource($action->handle(CartData::from($request->validated()), $request->user())))
            ->response()
            ->header('Cache-Control', 'private, no-store');
    }
}
