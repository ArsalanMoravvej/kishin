<?php

namespace App\Domains\Cart\Http\Controllers;

use App\Domains\Cart\Actions\UpdatePromoCodeAction;
use App\Domains\Cart\Data\PromoCodeData;
use App\Domains\Cart\Http\Requests\UpdatePromoCodeRequest;
use App\Domains\Cart\Http\Resources\AdminPromoCodeResource;
use App\Domains\Ship\Http\Controllers\ParentController;

final class UpdatePromoCodeController extends ParentController
{
    public function __invoke(UpdatePromoCodeRequest $request, UpdatePromoCodeAction $action, int $promoCode): AdminPromoCodeResource
    {
        return new AdminPromoCodeResource($action->handle($promoCode, PromoCodeData::from($request->validated())));
    }
}
