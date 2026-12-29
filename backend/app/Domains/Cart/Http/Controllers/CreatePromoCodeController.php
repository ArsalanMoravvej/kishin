<?php

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Actions\CreatePromoCodeAction;
use App\Domains\Cart\Data\PromoCodeData;
use App\Domains\Cart\Http\Requests\CreatePromoCodeRequest;
use App\Domains\Cart\Http\Resources\AdminPromoCodeResource;
use App\Domains\Ship\Http\Controllers\ParentController;
use Illuminate\Http\JsonResponse;

final class CreatePromoCodeController extends ParentController
{
    public function __invoke(CreatePromoCodeRequest $request, CreatePromoCodeAction $action): JsonResponse
    {
        return (new AdminPromoCodeResource($action->handle(PromoCodeData::from($request->validated()))))
            ->response()
            ->setStatusCode(201);
    }
}
